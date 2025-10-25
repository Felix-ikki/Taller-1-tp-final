-- Database schema for Graduate Management System
CREATE DATABASE IF NOT EXISTS egresados_db;
USE egresados_db;

-- Table for administrators
CREATE TABLE administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for careers
CREATE TABLE carreras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    activa BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for graduate applications
CREATE TABLE solicitudes_egresados (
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
);

-- Table for approved graduates
CREATE TABLE egresados (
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
);

-- Insert default administrator
INSERT INTO administradores (usuario, contrasena, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@universidad.edu');

-- Insert sample careers
INSERT INTO carreras (nombre, descripcion) VALUES 
('Ingeniería en Sistemas', 'Carrera de ingeniería enfocada en desarrollo de software y sistemas informáticos'),
('Medicina', 'Carrera de medicina general'),
('Derecho', 'Carrera de derecho y ciencias jurídicas'),
('Psicología', 'Carrera de psicología clínica y social'),
('Administración de Empresas', 'Carrera de administración y gestión empresarial');
