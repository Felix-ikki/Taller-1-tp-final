<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'egresados_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    public $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        
        return $this->conn;
    }

    // Función para inicializar la base de datos automáticamente
    public function initializeDatabase() {
        try {
            // Conectar sin especificar base de datos
            $dsn = "mysql:host=" . $this->host . ";charset=" . $this->charset;
            $conn = new PDO($dsn, $this->username, $this->password);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Crear base de datos si no existe
            $conn->exec("CREATE DATABASE IF NOT EXISTS " . $this->db_name . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $conn->exec("USE " . $this->db_name);
            
            // Crear tabla administradores
            $conn->exec("CREATE TABLE IF NOT EXISTS administradores (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario VARCHAR(50) NOT NULL UNIQUE,
                contrasena VARCHAR(255) NOT NULL,
                email VARCHAR(100) NOT NULL,
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            
            // Crear tabla carreras
            $conn->exec("CREATE TABLE IF NOT EXISTS carreras (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                descripcion TEXT,
                activa BOOLEAN DEFAULT TRUE,
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            
            // Crear tabla solicitudes_egresados
            $conn->exec("CREATE TABLE IF NOT EXISTS solicitudes_egresados (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                apellido VARCHAR(100) NOT NULL,
                carrera_id INT NOT NULL,
                numero_matricula VARCHAR(20) NOT NULL,
                email VARCHAR(100) NOT NULL,
                telefono VARCHAR(20) NOT NULL,
                estado ENUM('pendiente', 'aprobada', 'rechazada') DEFAULT 'pendiente',
                fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                fecha_resolucion TIMESTAMP NULL,
                administrador_id INT NULL,
                FOREIGN KEY (carrera_id) REFERENCES carreras(id),
                FOREIGN KEY (administrador_id) REFERENCES administradores(id)
            )");
            
            // Crear tabla egresados
            $conn->exec("CREATE TABLE IF NOT EXISTS egresados (
                id INT AUTO_INCREMENT PRIMARY KEY,
                solicitud_id INT NOT NULL,
                nombre VARCHAR(100) NOT NULL,
                apellido VARCHAR(100) NOT NULL,
                carrera_id INT NOT NULL,
                numero_matricula VARCHAR(20) NOT NULL,
                email VARCHAR(100) NOT NULL,
                telefono VARCHAR(20) NOT NULL,
                fecha_aprobacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (solicitud_id) REFERENCES solicitudes_egresados(id),
                FOREIGN KEY (carrera_id) REFERENCES carreras(id)
            )");
            
            // Verificar si existe el usuario admin
            $stmt = $conn->prepare("SELECT COUNT(*) FROM administradores WHERE usuario = 'admin'");
            $stmt->execute();
            $admin_exists = $stmt->fetchColumn();
            
            if ($admin_exists == 0) {
                // Insertar administrador por defecto
                $hashed_password = password_hash('admin', PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO administradores (usuario, contrasena, email) VALUES (?, ?, ?)");
                $stmt->execute(['admin', $hashed_password, 'admin@universidad.edu']);
            }
            
            // Verificar si existen carreras
            $stmt = $conn->prepare("SELECT COUNT(*) FROM carreras");
            $stmt->execute();
            $carreras_exist = $stmt->fetchColumn();
            
            if ($carreras_exist == 0) {
                // Insertar carreras de ejemplo
                $carreras = [
                    ['Ingeniería en Sistemas', 'Carrera de ingeniería enfocada en desarrollo de software y sistemas informáticos'],
                    ['Medicina', 'Carrera de medicina general'],
                    ['Derecho', 'Carrera de derecho y ciencias jurídicas'],
                    ['Psicología', 'Carrera de psicología clínica y social'],
                    ['Administración de Empresas', 'Carrera de administración y gestión empresarial']
                ];
                
                $stmt = $conn->prepare("INSERT INTO carreras (nombre, descripcion) VALUES (?, ?)");
                foreach ($carreras as $carrera) {
                    $stmt->execute($carrera);
                }
            }
            
            $conn = null;
            return true;
            
        } catch(PDOException $exception) {
            echo "Error inicializando base de datos: " . $exception->getMessage();
            return false;
        }
    }
}
?>