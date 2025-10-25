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

// Get admin info
$admin = null;
try {
    $stmt = $db->prepare("SELECT * FROM administradores WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
} catch(PDOException $e) {
    $error = "Error al cargar información del administrador: " . $e->getMessage();
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "Todos los campos son requeridos";
    } elseif ($new_password !== $confirm_password) {
        $error = "Las contraseñas nuevas no coinciden";
    } elseif (strlen($new_password) < 6) {
        $error = "La nueva contraseña debe tener al menos 6 caracteres";
    } else {
        try {
            // Verify current password
            if (password_verify($current_password, $admin['contrasena'])) {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE administradores SET contrasena = ? WHERE id = ?");
                $result = $stmt->execute([$hashed_password, $_SESSION['admin_id']]);
                
                if ($result) {
                    $message = "Contraseña actualizada exitosamente";
                } else {
                    $error = "Error al actualizar la contraseña";
                }
            } else {
                $error = "La contraseña actual es incorrecta";
            }
        } catch(PDOException $e) {
            $error = "Error al actualizar la contraseña: " . $e->getMessage();
        }
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $email = sanitizeInput($_POST['email'] ?? '');
    
    if (empty($email) || !validateEmail($email)) {
        $error = "El email es requerido y debe ser válido";
    } else {
        try {
            $stmt = $db->prepare("UPDATE administradores SET email = ? WHERE id = ?");
            $result = $stmt->execute([$email, $_SESSION['admin_id']]);
            
            if ($result) {
                $_SESSION['admin_email'] = $email;
                $message = "Perfil actualizado exitosamente";
                // Refresh admin data
                $stmt = $db->prepare("SELECT * FROM administradores WHERE id = ?");
                $stmt->execute([$_SESSION['admin_id']]);
                $admin = $stmt->fetch();
            } else {
                $error = "Error al actualizar el perfil";
            }
        } catch(PDOException $e) {
            $error = "Error al actualizar el perfil: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Panel de Administración</title>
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
        .profile-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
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
                        <a class="nav-link" href="carreras.php">
                            <i class="fas fa-book me-2"></i>Carreras
                        </a>
                        <a class="nav-link active" href="perfil.php">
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
                        <h2><i class="fas fa-user-cog me-2"></i>Mi Perfil</h2>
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
                    
                    <div class="row">
                        <!-- Profile Info -->
                        <div class="col-md-4 mb-4">
                            <div class="card profile-card">
                                <div class="card-body text-center">
                                    <div class="mb-3">
                                        <i class="fas fa-user-shield fa-4x"></i>
                                    </div>
                                    <h4><?php echo htmlspecialchars($admin['usuario']); ?></h4>
                                    <p class="mb-0"><?php echo htmlspecialchars($admin['email']); ?></p>
                                    <small class="text-light">Administrador</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Profile Settings -->
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-user-edit me-2"></i>Información del Perfil</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update_profile">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="usuario" class="form-label">Usuario</label>
                                                <input type="text" class="form-control" id="usuario" 
                                                       value="<?php echo htmlspecialchars($admin['usuario']); ?>" disabled>
                                                <div class="form-text">El nombre de usuario no se puede cambiar</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="email" class="form-label">Email *</label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Fecha de Registro</label>
                                            <input type="text" class="form-control" 
                                                   value="<?php echo date('d/m/Y H:i', strtotime($admin['fecha_creacion'])); ?>" disabled>
                                        </div>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Actualizar Perfil
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Change Password -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-lock me-2"></i>Cambiar Contraseña</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="change_password">
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label for="current_password" class="form-label">Contraseña Actual *</label>
                                                <input type="password" class="form-control" id="current_password" 
                                                       name="current_password" required>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label for="new_password" class="form-label">Nueva Contraseña *</label>
                                                <input type="password" class="form-control" id="new_password" 
                                                       name="new_password" required minlength="6">
                                                <div class="form-text">Mínimo 6 caracteres</div>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label for="confirm_password" class="form-label">Confirmar Nueva Contraseña *</label>
                                                <input type="password" class="form-control" id="confirm_password" 
                                                       name="confirm_password" required minlength="6">
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-warning">
                                            <i class="fas fa-key me-2"></i>Cambiar Contraseña
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Security Info -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-shield-alt me-2"></i>Información de Seguridad</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Recomendaciones de Seguridad:</h6>
                                            <ul class="list-unstyled">
                                                <li><i class="fas fa-check text-success me-2"></i>Use una contraseña fuerte</li>
                                                <li><i class="fas fa-check text-success me-2"></i>No comparta sus credenciales</li>
                                                <li><i class="fas fa-check text-success me-2"></i>Cierre sesión al terminar</li>
                                                <li><i class="fas fa-check text-success me-2"></i>Mantenga su email actualizado</li>
                                            </ul>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Última Actividad:</h6>
                                            <p class="text-muted">
                                                <i class="fas fa-clock me-2"></i>
                                                Sesión iniciada: <?php echo date('d/m/Y H:i'); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Las contraseñas no coinciden');
            } else {
                this.setCustomValidity('');
            }
        });
        
        document.getElementById('new_password').addEventListener('input', function() {
            const confirmPassword = document.getElementById('confirm_password');
            if (confirmPassword.value) {
                confirmPassword.dispatchEvent(new Event('input'));
            }
        });
    </script>
</body>
</html>
