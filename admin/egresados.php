<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$database = new Database();

// Inicializar base de datos automáticamente
$database->initializeDatabase();

$db = $database->getConnection();

$error = '';

// Get filter parameters
$carrera_id = $_GET['carrera_id'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if (!empty($carrera_id)) {
    $where_conditions[] = "e.carrera_id = ?";
    $params[] = $carrera_id;
}

if (!empty($search)) {
    $where_conditions[] = "(e.nombre LIKE ? OR e.apellido LIKE ? OR e.email LIKE ? OR e.numero_matricula LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get graduates
$egresados = [];
try {
    $sql = "
        SELECT e.*, c.nombre as carrera_nombre, s.fecha_solicitud
        FROM egresados e 
        JOIN carreras c ON e.carrera_id = c.id
        JOIN solicitudes_egresados s ON e.solicitud_id = s.id
        $where_clause
        ORDER BY e.fecha_aprobacion DESC
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $egresados = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error al cargar egresados: " . $e->getMessage();
}

// Get careers for filter
$carreras = [];
try {
    $stmt = $db->query("SELECT id, nombre FROM carreras WHERE activa = 1 ORDER BY nombre");
    $carreras = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error al cargar carreras: " . $e->getMessage();
}

// Export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=egresados_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    fputcsv($output, ['ID', 'Nombre', 'Apellido', 'Carrera', 'Matrícula', 'Email', 'Teléfono', 'Fecha Aprobación']);
    
    // Data
    foreach ($egresados as $egresado) {
        fputcsv($output, [
            $egresado['id'],
            $egresado['nombre'],
            $egresado['apellido'],
            $egresado['carrera_nombre'],
            $egresado['numero_matricula'],
            $egresado['email'],
            $egresado['telefono'],
            date('d/m/Y H:i', strtotime($egresado['fecha_aprobacion']))
        ]);
    }
    
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Egresados - Panel de Administración</title>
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
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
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
                        <a class="nav-link" href="solicitudes.php">
                            <i class="fas fa-file-alt me-2"></i>Solicitudes
                        </a>
                        <a class="nav-link active" href="egresados.php">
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
                        <h2><i class="fas fa-users me-2"></i>Listado de Egresados</h2>
                        <div>
                            <a href="?export=csv" class="btn btn-success me-2">
                                <i class="fas fa-download me-2"></i>Exportar CSV
                            </a>
                            <span class="badge bg-primary fs-6">Total: <?php echo count($egresados); ?></span>
                        </div>
                    </div>
                    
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
                                    <label for="search" class="form-label">Buscar</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           placeholder="Nombre, email, matrícula..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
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
                                        <i class="fas fa-search me-2"></i>Buscar
                                    </button>
                                    <a href="egresados.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-2"></i>Limpiar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Graduates Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-list me-2"></i>Egresados Registrados</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($egresados)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No hay egresados que coincidan con los filtros</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre Completo</th>
                                                <th>Carrera</th>
                                                <th>Matrícula</th>
                                                <th>Email</th>
                                                <th>Teléfono</th>
                                                <th>Fecha Aprobación</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($egresados as $egresado): ?>
                                                <tr>
                                                    <td><?php echo $egresado['id']; ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($egresado['nombre'] . ' ' . $egresado['apellido']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo htmlspecialchars($egresado['carrera_nombre']); ?></span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($egresado['numero_matricula']); ?></td>
                                                    <td>
                                                        <a href="mailto:<?php echo htmlspecialchars($egresado['email']); ?>" 
                                                           class="text-decoration-none">
                                                            <?php echo htmlspecialchars($egresado['email']); ?>
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <a href="tel:<?php echo htmlspecialchars($egresado['telefono']); ?>" 
                                                           class="text-decoration-none">
                                                            <?php echo htmlspecialchars($egresado['telefono']); ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($egresado['fecha_aprobacion'])); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button type="button" class="btn btn-sm btn-outline-info" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#viewModal<?php echo $egresado['id']; ?>">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <a href="mailto:<?php echo htmlspecialchars($egresado['email']); ?>" 
                                                               class="btn btn-sm btn-outline-primary">
                                                                <i class="fas fa-envelope"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                                
                                                <!-- View Modal -->
                                                <div class="modal fade" id="viewModal<?php echo $egresado['id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog modal-lg">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">
                                                                    <i class="fas fa-user-graduate me-2"></i>
                                                                    Detalles del Egresado
                                                                </h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <h6 class="text-muted">Información Personal</h6>
                                                                        <p><strong>ID:</strong> <?php echo $egresado['id']; ?></p>
                                                                        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($egresado['nombre'] . ' ' . $egresado['apellido']); ?></p>
                                                                        <p><strong>Matrícula:</strong> <?php echo htmlspecialchars($egresado['numero_matricula']); ?></p>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <h6 class="text-muted">Información Académica</h6>
                                                                        <p><strong>Carrera:</strong> 
                                                                            <span class="badge bg-info"><?php echo htmlspecialchars($egresado['carrera_nombre']); ?></span>
                                                                        </p>
                                                                        <p><strong>Fecha Aprobación:</strong> <?php echo date('d/m/Y H:i', strtotime($egresado['fecha_aprobacion'])); ?></p>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <h6 class="text-muted">Contacto</h6>
                                                                        <p><strong>Email:</strong> 
                                                                            <a href="mailto:<?php echo htmlspecialchars($egresado['email']); ?>">
                                                                                <?php echo htmlspecialchars($egresado['email']); ?>
                                                                            </a>
                                                                        </p>
                                                                        <p><strong>Teléfono:</strong> 
                                                                            <a href="tel:<?php echo htmlspecialchars($egresado['telefono']); ?>">
                                                                                <?php echo htmlspecialchars($egresado['telefono']); ?>
                                                                            </a>
                                                                        </p>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <h6 class="text-muted">Historial</h6>
                                                                        <p><strong>Fecha Solicitud:</strong> <?php echo date('d/m/Y H:i', strtotime($egresado['fecha_solicitud'])); ?></p>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                                                <a href="mailto:<?php echo htmlspecialchars($egresado['email']); ?>" 
                                                                   class="btn btn-primary">
                                                                    <i class="fas fa-envelope me-2"></i>Enviar Email
                                                                </a>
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
