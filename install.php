<?php
/**
 * Installation script for Graduate Management System
 * Run this script once to set up the database and create the admin user manually
 */

require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $host = $_POST['host'] ?? 'localhost';
    $dbname = $_POST['dbname'] ?? 'egresados_db';
    $username = $_POST['username'] ?? 'root';
    $password = $_POST['password'] ?? '';
    $admin_user = $_POST['admin_user'] ?? 'admin';
    $admin_password = $_POST['admin_password'] ?? '';
    $admin_email = $_POST['admin_email'] ?? 'admin@universidad.edu';
    
    if (empty($admin_password)) {
        $error = "La contraseña del administrador es requerida";
    } else {
        try {
            // Test connection
            $dsn = "mysql:host=$host;charset=utf8mb4";
            $pdo = new PDO($dsn, $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create database if it doesn't exist
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
            $pdo->exec("USE `$dbname`");
            
            // Read and execute SQL file
            $sql = file_get_contents('database.sql');
            $pdo->exec($sql);
            
            // Update admin credentials
            $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE administradores SET usuario = ?, contrasena = ?, email = ? WHERE id = 1");
            $stmt->execute([$admin_user, $hashed_password, $admin_email]);
            
            // Update config file
            $config_content = "<?php
// Database configuration
define('DB_HOST', '$host');
define('DB_NAME', '$dbname');
define('DB_USER', '$username');
define('DB_PASS', '$password');
define('DB_CHARSET', 'utf8mb4');

class Database {
    private \$host = DB_HOST;
    private \$db_name = DB_NAME;
    private \$username = DB_USER;
    private \$password = DB_PASS;
    private \$charset = DB_CHARSET;
    public \$conn;

    public function getConnection() {
        \$this->conn = null;
        
        try {
            \$dsn = \"mysql:host=\" . \$this->host . \";dbname=\" . \$this->db_name . \";charset=\" . \$this->charset;
            \$this->conn = new PDO(\$dsn, \$this->username, \$this->password);
            \$this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            \$this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException \$exception) {
            echo \"Connection error: \" . \$exception->getMessage();
        }
        
        return \$this->conn;
    }
}
?>";
            
            file_put_contents('config/database.php', $config_content);
            
            $success = "Instalación completada exitosamente. Puede eliminar este archivo (install.php) por seguridad.";
            
        } catch(PDOException $e) {
            $error = "Error de conexión: " . $e->getMessage();
        } catch(Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalación - Sistema de Egresados</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            text-align: center;
            padding: 2rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-cog me-2"></i>Instalación del Sistema</h2>
                        <p class="mb-0">Configure la base de datos y credenciales de administrador</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <div class="text-center">
                                <a href="index.php" class="btn btn-primary me-2">
                                    <i class="fas fa-home me-2"></i>Ir al Sitio
                                </a>
                                <a href="login.php" class="btn btn-outline-primary">
                                    <i class="fas fa-sign-in-alt me-2"></i>Panel de Administración
                                </a>
                            </div>
                        <?php else: ?>
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <h5 class="mb-3">Configuración de Base de Datos</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="host" class="form-label">Host</label>
                                        <input type="text" class="form-control" id="host" name="host" 
                                               value="<?php echo htmlspecialchars($_POST['host'] ?? 'localhost'); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="dbname" class="form-label">Nombre de Base de Datos</label>
                                        <input type="text" class="form-control" id="dbname" name="dbname" 
                                               value="<?php echo htmlspecialchars($_POST['dbname'] ?? 'egresados_db'); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="username" class="form-label">Usuario</label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo htmlspecialchars($_POST['username'] ?? 'root'); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="form-label">Contraseña</label>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               value="<?php echo htmlspecialchars($_POST['password'] ?? ''); ?>">
                                    </div>
                                </div>
                                
                                <hr class="my-4">
                                
                                <h5 class="mb-3">Administrador del Sistema</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="admin_user" class="form-label">Usuario Administrador</label>
                                        <input type="text" class="form-control" id="admin_user" name="admin_user" 
                                               value="<?php echo htmlspecialchars($_POST['admin_user'] ?? 'admin'); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="admin_email" class="form-label">Email Administrador</label>
                                        <input type="email" class="form-control" id="admin_email" name="admin_email" 
                                               value="<?php echo htmlspecialchars($_POST['admin_email'] ?? 'admin@universidad.edu'); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="admin_password" class="form-label">Contraseña Administrador *</label>
                                    <input type="password" class="form-control" id="admin_password" name="admin_password" 
                                           required minlength="6">
                                    <div class="form-text">Mínimo 6 caracteres</div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-download me-2"></i>Instalar Sistema
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
