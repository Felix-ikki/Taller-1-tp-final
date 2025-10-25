<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$database = new Database();

// Inicializar base de datos automáticamente
$database->initializeDatabase();

$db = $database->getConnection();

// Get statistics
$stats = [];

try {
    // Total applications
    $stmt = $db->query("SELECT COUNT(*) as total FROM solicitudes_egresados");
    $stats['total_solicitudes'] = $stmt->fetch()['total'];
    
    // Pending applications
    $stmt = $db->query("SELECT COUNT(*) as total FROM solicitudes_egresados WHERE estado = 'pendiente'");
    $stats['solicitudes_pendientes'] = $stmt->fetch()['total'];
    
    // Approved applications
    $stmt = $db->query("SELECT COUNT(*) as total FROM solicitudes_egresados WHERE estado = 'aprobada'");
    $stats['solicitudes_aprobadas'] = $stmt->fetch()['total'];
    
    // Total graduates
    $stmt = $db->query("SELECT COUNT(*) as total FROM egresados");
    $stats['total_egresados'] = $stmt->fetch()['total'];
    
    // Total careers
    $stmt = $db->query("SELECT COUNT(*) as total FROM carreras WHERE activa = 1");
    $stats['total_carreras'] = $stmt->fetch()['total'];
    
} catch(PDOException $e) {
    $error = "Error al cargar estadísticas: " . $e->getMessage();
}

// Get recent applications
$solicitudes_recientes = [];
try {
    $stmt = $db->prepare("
        SELECT s.*, c.nombre as carrera_nombre 
        FROM solicitudes_egresados s 
        JOIN carreras c ON s.carrera_id = c.id 
        ORDER BY s.fecha_solicitud DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $solicitudes_recientes = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error al cargar solicitudes recientes: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Universidad</title>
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
            transition: transform 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .stat-card .card-body {
            padding: 2rem;
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
        }
        .main-content {
            padding: 2rem;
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
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a class="nav-link" href="solicitudes.php">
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
                        <h2><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h2>
                        <a href="../index.php" class="btn btn-outline-primary">
                            <i class="fas fa-external-link-alt me-2"></i>Ver Sitio Público
                        </a>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-file-alt fa-2x mb-2"></i>
                                    <div class="stat-number"><?php echo $stats['total_solicitudes']; ?></div>
                                    <div>Total Solicitudes</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x mb-2"></i>
                                    <div class="stat-number"><?php echo $stats['solicitudes_pendientes']; ?></div>
                                    <div>Pendientes</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                                    <div class="stat-number"><?php echo $stats['solicitudes_aprobadas']; ?></div>
                                    <div>Aprobadas</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-users fa-2x mb-2"></i>
                                    <div class="stat-number"><?php echo $stats['total_egresados']; ?></div>
                                    <div>Egresados</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Applications -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-clock me-2"></i>Solicitudes Recientes</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($solicitudes_recientes)): ?>
                                        <p class="text-muted text-center">No hay solicitudes recientes</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Nombre</th>
                                                        <th>Carrera</th>
                                                        <th>Email</th>
                                                        <th>Fecha</th>
                                                        <th>Estado</th>
                                                        <th>Acciones</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($solicitudes_recientes as $solicitud): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($solicitud['nombre'] . ' ' . $solicitud['apellido']); ?></td>
                                                            <td><?php echo htmlspecialchars($solicitud['carrera_nombre']); ?></td>
                                                            <td><?php echo htmlspecialchars($solicitud['email']); ?></td>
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
                                                                <a href="solicitudes.php?id=<?php echo $solicitud['id']; ?>" 
                                                                   class="btn btn-sm btn-outline-primary">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                            </td>
                                                        </tr>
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
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
