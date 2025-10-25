# Sistema de Administración de Egresados

Aplicación web en PHP que se configura automáticamente. ¡Solo descarga y ejecuta!

## 🚀 Instalación

### Requisitos
- PHP 7.4+ con extensión PDO MySQL
- MySQL 5.7+

### 1. Instalar dependencias

**En Ubuntu/Debian:**
```bash
sudo apt update
sudo apt install php php-mysql php-pdo mysql-server
```

**En macOS (con Homebrew):**
```bash
brew install php mysql
```

**En Windows:**
- Descargar e instalar XAMPP desde https://www.apachefriends.org/

### 2. Iniciar MySQL
```bash
# En Ubuntu/Debian
sudo systemctl start mysql

# En macOS
brew services start mysql

# En Windows (XAMPP)
# Iniciar Apache y MySQL desde el panel de XAMPP
```

### 3. ¡Ejecutar el sistema!
```bash
# Solo este comando:
php -S localhost:8000
```

### 4. Abrir en el navegador
- **Página pública:** http://localhost:8000/
- **Panel admin:** http://localhost:8000/login.php

## 👤 Credenciales de Administrador

**Para acceder al panel de administración:**
- **URL:** http://localhost:8000/login.php
- **Usuario:** `admin`
- **Contraseña:** `admin`

> 💡 **Nota:** Una vez que hagas login, puedes cambiar la contraseña desde "Mi Perfil" en el panel de administración.

### Resetear todo
```bash
# Eliminar base de datos y empezar de nuevo
mysql -u root -e "DROP DATABASE IF EXISTS egresados_db;"
# Luego ejecutar: php -S localhost:8000
```