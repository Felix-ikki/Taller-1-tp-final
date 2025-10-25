<?php
/**
 * Setup automático del Sistema de Egresados
 * Este archivo se ejecuta automáticamente la primera vez
 */

require_once 'config/database.php';

$database = new Database();
$success = $database->initializeDatabase();

if ($success) {
    echo "<!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Configuración Completada - Sistema de Egresados</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>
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
                background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
                color: white;
                border-radius: 15px 15px 0 0 !important;
                text-align: center;
                padding: 2rem;
            }
        </style>
    </head>
    <body>
        <div class='container py-5'>
            <div class='row justify-content-center'>
                <div class='col-md-8 col-lg-6'>
                    <div class='card'>
                        <div class='card-header'>
                            <h2><i class='fas fa-check-circle me-2'></i>¡Configuración Completada!</h2>
                            <p class='mb-0'>El sistema se ha configurado automáticamente</p>
                        </div>
                        <div class='card-body p-4 text-center'>
                            <div class='mb-4'>
                                <i class='fas fa-database fa-4x text-success mb-3'></i>
                                <h4>Base de datos creada exitosamente</h4>
                                <p class='text-muted'>Se han creado todas las tablas y datos necesarios</p>
                            </div>
                            
                            <div class='row mb-4'>
                                <div class='col-md-6'>
                                    <h6>Credenciales de Administrador:</h6>
                                    <p><strong>Usuario:</strong> admin<br>
                                    <strong>Contraseña:</strong> admin</p>
                                </div>
                                <div class='col-md-6'>
                                    <h6>Datos Incluidos:</h6>
                                    <p>✅ Usuario administrador<br>
                                    ✅ 5 carreras de ejemplo</p>
                                </div>
                            </div>
                            
                            <div class='d-grid gap-2'>
                                <a href='index.php' class='btn btn-primary btn-lg'>
                                    <i class='fas fa-home me-2'></i>Ir al Formulario Público
                                </a>
                                <a href='login.php' class='btn btn-outline-primary'>
                                    <i class='fas fa-user-shield me-2'></i>Panel de Administración
                                </a>
                            </div>
                            
                            <div class='mt-4'>
                                <small class='text-muted'>
                                    <i class='fas fa-info-circle me-1'></i>
                                    Puedes eliminar este archivo (setup.php) después de la primera configuración
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js'></script>
        <link href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css' rel='stylesheet'>
    </body>
    </html>";
} else {
    echo "<!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Error de Configuración - Sistema de Egresados</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>
        <style>
            body {
                background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
                min-height: 100vh;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            .card {
                border: none;
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            }
        </style>
    </head>
    <body>
        <div class='container py-5'>
            <div class='row justify-content-center'>
                <div class='col-md-8 col-lg-6'>
                    <div class='card'>
                        <div class='card-header bg-danger text-white'>
                            <h2><i class='fas fa-exclamation-triangle me-2'></i>Error de Configuración</h2>
                        </div>
                        <div class='card-body p-4 text-center'>
                            <i class='fas fa-times-circle fa-4x text-danger mb-3'></i>
                            <h4>No se pudo configurar la base de datos</h4>
                            <p class='text-muted'>Verifica que MySQL esté instalado y funcionando</p>
                            
                            <div class='mt-4'>
                                <h6>Posibles soluciones:</h6>
                                <ul class='list-unstyled text-start'>
                                    <li>• Verificar que MySQL esté instalado</li>
                                    <li>• Verificar que MySQL esté ejecutándose</li>
                                    <li>• Verificar las credenciales en config/database.php</li>
                                    <li>• Verificar permisos de la base de datos</li>
                                </ul>
                            </div>
                            
                            <a href='index.php' class='btn btn-primary mt-3'>
                                <i class='fas fa-refresh me-2'></i>Intentar Nuevamente
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js'></script>
        <link href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css' rel='stylesheet'>
    </body>
    </html>";
}
?>
