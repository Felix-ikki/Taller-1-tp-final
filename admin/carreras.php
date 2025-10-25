<?php
require_once '../config/database.php';
require_once '../config/session.php';

requireLogin();

$database = new Database();

// Inicializar base de datos automáticamente
$database->initializeDatabase();

$db = $database->getConnection();

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $nombre = sanitizeInput($_POST['nombre'] ?? '');
        $descripcion = sanitizeInput($_POST['descripcion'] ?? '');
        
        if (empty($nombre)) {
            $error = "El nombre de la carrera es requerido";
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO carreras (nombre, descripcion) VALUES (?, ?)");
                $result = $stmt->execute([$nombre, $descripcion]);
                
                if ($result) {
                    $message = "Carrera creada exitosamente";
                } else {
                    $error = "Error al crear la carrera";
                }
            } catch(PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "Ya existe una carrera con ese nombre";
                } else {
                    $error = "Error al crear la carrera: " . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $nombre = sanitizeInput($_POST['nombre'] ?? '');
        $descripcion = sanitizeInput($_POST['descripcion'] ?? '');
        $activa = isset($_POST['activa']) ? 1 : 0;
        
        if (empty($nombre)) {
            $error = "El nombre de la carrera es requerido";
        } else {
            try {
                $stmt = $db->prepare("UPDATE carreras SET nombre = ?, descripcion = ?, activa = ? WHERE id = ?");
                $result = $stmt->execute([$nombre, $descripcion, $activa, $id]);
                
                if ($result) {
                    $message = "Carrera actualizada exitosamente";
                } else {
                    $error = "Error al actualizar la carrera";
                }
            } catch(PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "Ya existe una carrera con ese nombre";
                } else {
                    $error = "Error al actualizar la carrera: " . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        
        try {
            // Check if career has graduates
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM egresados WHERE carrera_id = ?");
            $stmt->execute([$id]);
            $count = $stmt->fetch()['count'];
            
            if ($count > 0) {
                $error = "No se puede eliminar la carrera porque tiene egresados asociados";
            } else {
                $stmt = $db->prepare("DELETE FROM carreras WHERE id = ?");
                $result = $stmt->execute([$id]);
                
                if ($result) {
                    $message = "Carrera eliminada exitosamente";
                } else {
                    $error = "Error al eliminar la carrera";
                }
            }
        } catch(PDOException $e) {
            $error = "Error al eliminar la carrera: " . $e->getMessage();
        }
    }
}

// Get careers
$carreras = [];
try {
    $stmt = $db->query("
        SELECT c.*, 
               COUNT(e.id) as total_egresados,
               COUNT(s.id) as total_solicitudes
        FROM carreras c 
        LEFT JOIN egresados e ON c.id = e.carrera_id
        LEFT JOIN solicitudes_egresados s ON c.id = s.carrera_id
        GROUP BY c.id
        ORDER BY c.nombre
    ");
    $carreras = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error al cargar carreras: " . $e->getMessage();
}

// Get career for editing
$carrera_edit = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $db->prepare("SELECT * FROM carreras WHERE id = ?");
        $stmt->execute([$edit_id]);
        $carrera_edit = $stmt->fetch();
    } catch(PDOException $e) {
        $error = "Error al cargar carrera para editar: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carreras - Panel de Administración</title>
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
                        <a class="nav-link" href="solicitudes.php">
                            <i class="fas fa-file-alt me-2"></i>Solicitudes
                        </a>
                        <a class="nav-link" href="egresados.php">
                            <i class="fas fa-users me-2"></i>Egresados
                        </a>
                        <a class="nav-link active" href="carreras.php">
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
                        <h2><i class="fas fa-book me-2"></i>Gestión de Carreras</h2>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
                            <i class="fas fa-plus me-2"></i>Nueva Carrera
                        </button>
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
                    
                    <!-- Careers Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-list me-2"></i>Listado de Carreras</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($carreras)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No hay carreras registradas</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre</th>
                                                <th>Descripción</th>
                                                <th>Estado</th>
                                                <th>Egresados</th>
                                                <th>Solicitudes</th>
                                                <th>Fecha Creación</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($carreras as $carrera): ?>
                                                <tr>
                                                    <td><?php echo $carrera['id']; ?></td>
                                                    <td><strong><?php echo htmlspecialchars($carrera['nombre']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars(substr($carrera['descripcion'], 0, 50)) . (strlen($carrera['descripcion']) > 50 ? '...' : ''); ?></td>
                                                    <td>
                                                        <?php if ($carrera['activa']): ?>
                                                            <span class="badge bg-success">Activa</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Inactiva</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo $carrera['total_egresados']; ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-warning"><?php echo $carrera['total_solicitudes']; ?></span>
                                                    </td>
                                                    <td><?php echo date('d/m/Y', strtotime($carrera['fecha_creacion'])); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                                    onclick="editCarrera(<?php echo htmlspecialchars(json_encode($carrera)); ?>)">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <?php if ($carrera['total_egresados'] == 0): ?>
                                                                <form method="POST" style="display: inline;" 
                                                                      onsubmit="return confirm('¿Está seguro de que desea eliminar esta carrera?')">
                                                                    <input type="hidden" name="action" value="delete">
                                                                    <input type="hidden" name="id" value="<?php echo $carrera['id']; ?>">
                                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>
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
    
    <!-- Create Modal -->
    <div class="modal fade" id="createModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Carrera</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear Carrera</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Carrera</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_nombre" class="form-label">Nombre *</label>
                            <input type="text" class="form-control" id="edit_nombre" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="edit_descripcion" name="descripcion" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="edit_activa" name="activa">
                                <label class="form-check-label" for="edit_activa">
                                    Carrera activa
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Actualizar Carrera</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editCarrera(carrera) {
            document.getElementById('edit_id').value = carrera.id;
            document.getElementById('edit_nombre').value = carrera.nombre;
            document.getElementById('edit_descripcion').value = carrera.descripcion || '';
            document.getElementById('edit_activa').checked = carrera.activa == 1;
            
            var editModal = new bootstrap.Modal(document.getElementById('editModal'));
            editModal.show();
        }
    </script>
</body>
</html>
