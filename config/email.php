<?php
// Email configuration and functions

function sendApprovalEmail($email, $nombre, $apellido, $carrera_nombre) {
    $subject = "Solicitud de Egresado Aprobada - Universidad";
    
    $message = "
    <!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Solicitud Aprobada</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                line-height: 1.6;
                color: #333;
                max-width: 600px;
                margin: 0 auto;
                padding: 20px;
            }
            .header {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 30px;
                text-align: center;
                border-radius: 10px 10px 0 0;
            }
            .content {
                background: #f8f9fa;
                padding: 30px;
                border-radius: 0 0 10px 10px;
            }
            .success-icon {
                font-size: 48px;
                color: #28a745;
                margin-bottom: 20px;
            }
            .highlight {
                background: #e3f2fd;
                padding: 15px;
                border-left: 4px solid #2196f3;
                margin: 20px 0;
            }
            .footer {
                text-align: center;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #dee2e6;
                color: #6c757d;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>¡Felicitaciones!</h1>
            <p>Su solicitud de registro como egresado ha sido aprobada</p>
        </div>
        
        <div class='content'>
            <div style='text-align: center;'>
                <div class='success-icon'>✓</div>
            </div>
            
            <h2>Estimado/a " . htmlspecialchars($nombre . ' ' . $apellido) . ",</h2>
            
            <p>Nos complace informarle que su solicitud de registro como egresado de la carrera <strong>" . htmlspecialchars($carrera_nombre) . "</strong> ha sido <strong>APROBADA</strong>.</p>
            
            <div class='highlight'>
                <h3>Próximos Pasos:</h3>
                <ul>
                    <li>Su registro como egresado ya está activo en nuestro sistema</li>
                    <li>Recibirá información sobre eventos y actividades de egresados</li>
                    <li>Podrá acceder a los servicios exclusivos para egresados</li>
                    <li>Mantendremos actualizada su información de contacto</li>
                </ul>
            </div>
            
            <p>Si tiene alguna pregunta o necesita actualizar su información, no dude en contactarnos.</p>
            
            <p>¡Bienvenido/a a nuestra comunidad de egresados!</p>
            
            <div class='footer'>
                <p><strong>Universidad - Sistema de Egresados</strong></p>
                <p>Este es un mensaje automático, por favor no responda a este email.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: Universidad <noreply@universidad.edu>',
        'Reply-To: administracion@universidad.edu',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($email, $subject, $message, implode("\r\n", $headers));
}

function sendRejectionEmail($email, $nombre, $apellido, $carrera_nombre) {
    $subject = "Solicitud de Egresado - Información Adicional Requerida";
    
    $message = "
    <!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Solicitud Requiere Información</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                line-height: 1.6;
                color: #333;
                max-width: 600px;
                margin: 0 auto;
                padding: 20px;
            }
            .header {
                background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
                color: white;
                padding: 30px;
                text-align: center;
                border-radius: 10px 10px 0 0;
            }
            .content {
                background: #f8f9fa;
                padding: 30px;
                border-radius: 0 0 10px 10px;
            }
            .warning-icon {
                font-size: 48px;
                color: #dc3545;
                margin-bottom: 20px;
            }
            .highlight {
                background: #f8d7da;
                padding: 15px;
                border-left: 4px solid #dc3545;
                margin: 20px 0;
            }
            .footer {
                text-align: center;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #dee2e6;
                color: #6c757d;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>Información Adicional Requerida</h1>
            <p>Su solicitud de registro como egresado necesita verificación</p>
        </div>
        
        <div class='content'>
            <div style='text-align: center;'>
                <div class='warning-icon'>⚠</div>
            </div>
            
            <h2>Estimado/a " . htmlspecialchars($nombre . ' ' . $apellido) . ",</h2>
            
            <p>Hemos revisado su solicitud de registro como egresado de la carrera <strong>" . htmlspecialchars($carrera_nombre) . "</strong> y necesitamos verificar algunos datos.</p>
            
            <div class='highlight'>
                <h3>Información Requerida:</h3>
                <ul>
                    <li>Verificación de datos académicos</li>
                    <li>Documentación adicional si es necesario</li>
                    <li>Confirmación de identidad</li>
                </ul>
            </div>
            
            <p>Por favor, contacte con la administración para obtener más información sobre los documentos requeridos.</p>
            
            <p>Puede volver a enviar su solicitud una vez que tenga toda la documentación necesaria.</p>
            
            <div class='footer'>
                <p><strong>Universidad - Sistema de Egresados</strong></p>
                <p>Este es un mensaje automático, por favor no responda a este email.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: Universidad <noreply@universidad.edu>',
        'Reply-To: administracion@universidad.edu',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($email, $subject, $message, implode("\r\n", $headers));
}
?>
