<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/email.php';

requireLogin();

$database = new Database();

// Initialize db automatically
$database->initializeDatabase();

$db = $database->getConnection();

$message = '';
$error = '';

// Handle application approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $solicitud_id = (int)$_POST['solicitud_id'];
    $action = $_POST['action'];
    
    try {
        if ($action === 'aprobar') {
            // Get application details with career name
            $stmt = $db->prepare("
                SELECT s.*, c.nombre as carrera_nombre 
                FROM solicitudes_egresados s 
                JOIN carreras c ON s.carrera_id = c.id 
                WHERE s.id = ? AND s.estado = 'pendiente'
            ");
            $stmt->execute([$solicitud_id]);
            $solicitud = $stmt->fetch();
            
            if ($solicitud) {
                // Update application status
                $stmt = $db->prepare("UPDATE solicitudes_egresados SET estado = 'aprobada', fecha_resolucion = NOW(), administrador_id = ? WHERE id = ?");
                $stmt->execute([$_SESSION['admin_id'], $solicitud_id]);
                
                // Add to graduates table
                $stmt = $db->prepare("INSERT INTO egresados (solicitud_id, nombre, apellido, carrera_id, numero_matricula, email, telefono) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $solicitud_id,
                    $solicitud['nombre'],
                    $solicitud['apellido'],
                    $solicitud['carrera_id'],
                    $solicitud['numero_matricula'],
                    $solicitud['email'],
                    $solicitud['telefono']
                ]);
                
                // Send approval email
                $email_sent = sendApprovalEmail(
                    $solicitud['email'],
                    $solicitud['nombre'],
                    $solicitud['apellido'],
                    $solicitud['carrera_nombre']
                );
                
                $message = "Solicitud aprobada exitosamente.";
                if ($email_sent) {
                    $message .= " Se ha enviado un email de confirmación al egresado.";
                } else {
                    $message .= " Nota: No se pudo enviar el email de confirmación.";
                }
            } else {
                $error = "Solicitud no encontrada o ya procesada";
            }
        } elseif ($action === 'rechazar') {
            // Get application details with career name for email
            $stmt = $db->prepare("
                SELECT s.*, c.nombre as carrera_nombre 
                FROM solicitudes_egresados s 
                JOIN carreras c ON s.carrera_id = c.id 
                WHERE s.id = ? AND s.estado = 'pendiente'
            ");
            $stmt->execute([$solicitud_id]);
            $solicitud = $stmt->fetch();
            
            if ($solicitud) {
                $stmt = $db->prepare("UPDATE solicitudes_egresados SET estado = 'rechazada', fecha_resolucion = NOW(), administrador_id = ? WHERE id = ? AND estado = 'pendiente'");
                $result = $stmt->execute([$_SESSION['admin_id'], $solicitud_id]);
                
                if ($result) {
                    // Send rejection email
                    $email_sent = sendRejectionEmail(
                        $solicitud['email'],
                        $solicitud['nombre'],
                        $solicitud['apellido'],
                        $solicitud['carrera_nombre']
                    );
                    
                    $message = "Solicitud rechazada exitosamente.";
                    if ($email_sent) {
                        $message .= " Se ha enviado un email informativo al solicitante.";
                    } else {
                        $message .= " Nota: No se pudo enviar el email informativo.";
                    }
                } else {
                    $error = "No se pudo rechazar la solicitud";
                }
            } else {
                $error = "Solicitud no encontrada o ya procesada";
            }
        }
    } catch(PDOException $e) {
        $error = "Error al procesar la solicitud: " . $e->getMessage();
    }
}

// Get filter parameters
$estado = $_GET['estado'] ?? 'todos';
$carrera_id = $_GET['carrera_id'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if ($estado !== 'todos') {
    $where_conditions[] = "s.estado = ?";
    $params[] = $estado;
}

if (!empty($carrera_id)) {
    $where_conditions[] = "s.carrera_id = ?";
    $params[] = $carrera_id;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get applications
$solicitudes = [];
try {
    $sql = "
        SELECT s.*, c.nombre as carrera_nombre, a.usuario as admin_usuario
        FROM solicitudes_egresados s 
        JOIN carreras c ON s.carrera_id = c.id 
        LEFT JOIN administradores a ON s.administrador_id = a.id
        $where_clause
        ORDER BY s.fecha_solicitud DESC
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $solicitudes = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error al cargar solicitudes: " . $e->getMessage();
}

// Get careers for filter
$carreras = [];
try {
    $stmt = $db->query("SELECT id, nombre FROM carreras WHERE activa = 1 ORDER BY nombre");
    $carreras = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error al cargar carreras: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes - Panel de Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 2px 0;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .main-content {
            padding: 2rem;
        }
        .badge {
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar">
                    <div class="p-3">
                        <h4><i class="fas fa-graduation-cap me-2"></i>Admin Panel</h4>
                        <p class="text-light">Bienvenido, <?php echo htmlspecialchars($_SESSION['admin_usuario']); ?></p>
                    </div>
                    <nav class="nav flex-column px-3">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a class="nav-link active" href="solicitudes.php">
                            <i class="fas fa-file-alt me-2"></i>Solicitudes
                        </a>
                        <a class="nav-link" href="egresados.php">
                            <i class="fas fa-users me-2"></i>Egresados
                        </a>
                        <a class="nav-link" href="carreras.php">
                            <i class="fas fa-book me-2"></i>Carreras
                        </a>
                        <a class="nav-link" href="perfil.php">
                            <i class="fas fa-user-cog me-2"></i>Mi Perfil
                        </a>
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                        </a>
                    </nav>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-file-alt me-2"></i>Gestión de Solicitudes</h2>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label for="estado" class="form-label">Estado</label>
                                    <select class="form-select" id="estado" name="estado">
                                        <option value="todos" <?php echo $estado === 'todos' ? 'selected' : ''; ?>>Todos</option>
                                        <option value="pendiente" <?php echo $estado === 'pendiente' ? 'selected' : ''; ?>>Pendientes</option>
                                        <option value="aprobada" <?php echo $estado === 'aprobada' ? 'selected' : ''; ?>>Aprobadas</option>
                                        <option value="rechazada" <?php echo $estado === 'rechazada' ? 'selected' : ''; ?>>Rechazadas</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="carrera_id" class="form-label">Carrera</label>
                                    <select class="form-select" id="carrera_id" name="carrera_id">
                                        <option value="">Todas las carreras</option>
                                        <?php foreach ($carreras as $carrera): ?>
                                            <option value="<?php echo $carrera['id']; ?>" 
                                                    <?php echo $carrera_id == $carrera['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($carrera['nombre']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-filter me-2"></i>Filtrar
                                    </button>
                                    <a href="solicitudes.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-2"></i>Limpiar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Applications Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-list me-2"></i>Solicitudes de Egresados</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($solicitudes)): ?>
                                <p class="text-muted text-center">No hay solicitudes que coincidan con los filtros</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre</th>
                                                <th>Carrera</th>
                                                <th>Email</th>
                                                <th>Teléfono</th>
                                                <th>Fecha</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($solicitudes as $solicitud): ?>
                                                <tr>
                                                    <td><?php echo $solicitud['id']; ?></td>
                                                    <td><?php echo htmlspecialchars($solicitud['nombre'] . ' ' . $solicitud['apellido']); ?></td>
                                                    <td><?php echo htmlspecialchars($solicitud['carrera_nombre']); ?></td>
                                                    <td><?php echo htmlspecialchars($solicitud['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($solicitud['telefono']); ?></td>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_solicitud'])); ?></td>
                                                    <td>
                                                        <?php
                                                        $badge_class = '';
                                                        switch($solicitud['estado']) {
                                                            case 'pendiente': $badge_class = 'bg-warning'; break;
                                                            case 'aprobada': $badge_class = 'bg-success'; break;
                                                            case 'rechazada': $badge_class = 'bg-danger'; break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $badge_class; ?>">
                                                            <?php echo ucfirst($solicitud['estado']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button type="button" class="btn btn-sm btn-outline-info" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#viewModal<?php echo $solicitud['id']; ?>">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <?php if ($solicitud['estado'] === 'pendiente'): ?>
                                                                <form method="POST" style="display: inline;" 
                                                                      onsubmit="return confirm('¿Está seguro de que desea aprobar esta solicitud?')">
                                                                    <input type="hidden" name="solicitud_id" value="<?php echo $solicitud['id']; ?>">
                                                                    <input type="hidden" name="action" value="aprobar">
                                                                    <button type="submit" class="btn btn-sm btn-success">
                                                                        <i class="fas fa-check"></i>
                                                                    </button>
                                                                </form>
                                                                <form method="POST" style="display: inline;" 
                                                                      onsubmit="return confirm('¿Está seguro de que desea rechazar esta solicitud?')">
                                                                    <input type="hidden" name="solicitud_id" value="<?php echo $solicitud['id']; ?>">
                                                                    <input type="hidden" name="action" value="rechazar">
                                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                                        <i class="fas fa-times"></i>
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                                
                                                <!-- View Modal -->
                                                <div class="modal fade" id="viewModal<?php echo $solicitud['id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Detalles de la Solicitud</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="row">
                                                                    <div class="col-6"><strong>ID:</strong></div>
                                                                    <div class="col-6"><?php echo $solicitud['id']; ?></div>
                                                                    <div class="col-6"><strong>Nombre:</strong></div>
                                                                    <div class="col-6"><?php echo htmlspecialchars($solicitud['nombre'] . ' ' . $solicitud['apellido']); ?></div>
                                                                    <div class="col-6"><strong>Carrera:</strong></div>
                                                                    <div class="col-6"><?php echo htmlspecialchars($solicitud['carrera_nombre']); ?></div>
                                                                    <div class="col-6"><strong>Matrícula:</strong></div>
                                                                    <div class="col-6"><?php echo htmlspecialchars($solicitud['numero_matricula']); ?></div>
                                                                    <div class="col-6"><strong>Email:</strong></div>
                                                                    <div class="col-6"><?php echo htmlspecialchars($solicitud['email']); ?></div>
                                                                    <div class="col-6"><strong>Teléfono:</strong></div>
                                                                    <div class="col-6"><?php echo htmlspecialchars($solicitud['telefono']); ?></div>
                                                                    <div class="col-6"><strong>Fecha Solicitud:</strong></div>
                                                                    <div class="col-6"><?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_solicitud'])); ?></div>
                                                                    <div class="col-6"><strong>Estado:</strong></div>
                                                                    <div class="col-6">
                                                                        <span class="badge <?php echo $badge_class; ?>">
                                                                            <?php echo ucfirst($solicitud['estado']); ?>
                                                                        </span>
                                                                    </div>
                                                                    <?php if ($solicitud['fecha_resolucion']): ?>
                                                                        <div class="col-6"><strong>Fecha Resolución:</strong></div>
                                                                        <div class="col-6"><?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_resolucion'])); ?></div>
                                                                        <div class="col-6"><strong>Administrador:</strong></div>
                                                                        <div class="col-6"><?php echo htmlspecialchars($solicitud['admin_usuario'] ?? 'N/A'); ?></div>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
