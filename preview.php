<?php
include 'includes/config.php';
include 'includes/auth.php';
redirectIfNotLoggedIn();

if (isset($_GET['file']) && isset($_GET['type'])) {
    $file = basename($_GET['file']);
    $type = $_GET['type'];
    
    $valid_types = ['material', 'activity', 'submission'];
    if (!in_array($type, $valid_types)) {
        die("Tipo de archivo no válido");
    }
    
    // Verificar permisos según el tipo de archivo usando tu sistema de jerarquía
    if ($type === 'material') {
        // Para materiales: estudiantes, profesores y admin pueden ver (student = nivel 1)
        if (!hasPermission('student')) {
            header("Location: access_denied.php");
            exit();
        }
    } elseif ($type === 'activity') {
        // Para actividades: profesores y admin pueden ver (teacher = nivel 2)
        if (!hasPermission('teacher')) {
            header("Location: access_denied.php");
            exit();
        }
    } elseif ($type === 'submission') {
        // Para entregas: profesores y admin pueden ver (teacher = nivel 2)
        if (!hasPermission('teacher')) {
            header("Location: access_denied.php");
            exit();
        }
    }
    
    // Construir ruta correcta según la estructura de carpetas
    $file_path = __DIR__ . '/uploads/' . $type . 's/' . $file;
    
    // DEBUG: Para verificar la ruta (puedes eliminar esto después)
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    if (file_exists($file_path)) {
        $file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        
        // Solo permitir vista previa de PDFs
        if ($file_extension === 'pdf') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $file . '"');
            header('Content-Length: ' . filesize($file_path));
            readfile($file_path);
            exit;
        } else {
            // Para otros tipos de archivo, mostrar mensaje
            ?>
            <!DOCTYPE html>
            <html lang='es'>
            <head>
                <meta charset='UTF-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                <title>Vista Previa - ERP UAC</title>
                <style>
                body {
                    margin: 0;
                    padding: 0;
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    min-height: 100vh;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                }
                
                .preview-container {
                    padding: 2rem;
                    width: 100%;
                    max-width: 500px;
                }
                
                .preview-message {
                    background: white;
                    padding: 3rem 2rem;
                    border-radius: 15px;
                    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
                    text-align: center;
                }
                
                .preview-icon {
                    font-size: 4rem;
                    margin-bottom: 1.5rem;
                    opacity: 0.7;
                }
                
                .preview-message h2 {
                    color: #333;
                    margin-bottom: 1rem;
                    font-size: 1.5rem;
                }
                
                .preview-message p {
                    color: #666;
                    margin-bottom: 0.8rem;
                    line-height: 1.5;
                }
                
                .preview-actions {
                    display: flex;
                    gap: 15px;
                    justify-content: center;
                    margin-top: 2rem;
                    flex-wrap: wrap;
                }
                
                .btn {
                    display: inline-block;
                    padding: 12px 24px;
                    border: none;
                    border-radius: 8px;
                    text-decoration: none;
                    font-weight: 500;
                    cursor: pointer;
                    transition: all 0.3s;
                    font-size: 0.95rem;
                }
                
                .btn-primary {
                    background: linear-gradient(135deg, #0056a6, #0077cc);
                    color: white;
                }
                
                .btn-primary:hover {
                    background: linear-gradient(135deg, #004494, #0066b3);
                    transform: translateY(-2px);
                }
                
                .btn-secondary {
                    background: #6c757d;
                    color: white;
                }
                
                .btn-secondary:hover {
                    background: #5a6268;
                    transform: translateY(-2px);
                }
                
                @media (max-width: 480px) {
                    .preview-container {
                        padding: 1rem;
                    }
                    
                    .preview-message {
                        padding: 2rem 1.5rem;
                    }
                    
                    .preview-actions {
                        flex-direction: column;
                    }
                    
                    .btn {
                        width: 100%;
                    }
                }
                </style>
            </head>
            <body>
                <div class='preview-container'>
                    <div class='preview-message'>
                        <div class='preview-icon'>📄</div>
                        <h2>Vista Previa No Disponible</h2>
                        <p>La vista previa solo está disponible para archivos PDF.</p>
                        <p>Formato del archivo: <strong><?php echo strtoupper($file_extension); ?></strong></p>
                        <div class='preview-actions'>
                            <a href='download.php?file=<?php echo urlencode($file); ?>&type=<?php echo urlencode($type); ?>' class='btn btn-primary'>📥 Descargar Archivo</a>
                            <button onclick='window.close()' class='btn btn-secondary'>Cerrar Ventana</button>
                        </div>
                    </div>
                </div>
                
                <!-- DEBUG INFO -->
                <!-- 
                Archivo: <?php echo $file; ?>
                Tipo: <?php echo $type; ?>
                Ruta: <?php echo $file_path; ?>
                Existe: SI
                Extensión: <?php echo $file_extension; ?>
                -->
            </body>
            </html>
            <?php
        }
    } else {
        ?>
        <!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Archivo No Encontrado - ERP UAC</title>
            <style>
            body {
                margin: 0;
                padding: 0;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #ff6b6b, #ee5a52);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
            }
            
            .error-container {
                padding: 2rem;
                width: 100%;
                max-width: 500px;
            }
            
            .error-message {
                background: white;
                padding: 3rem 2rem;
                border-radius: 15px;
                box-shadow: 0 20px 40px rgba(0,0,0,0.1);
                text-align: center;
            }
            
            .error-icon {
                font-size: 4rem;
                margin-bottom: 1.5rem;
                opacity: 0.7;
            }
            
            .error-message h2 {
                color: #d63031;
                margin-bottom: 1rem;
                font-size: 1.5rem;
            }
            
            .error-message p {
                color: #666;
                margin-bottom: 0.8rem;
                line-height: 1.5;
            }
            
            .error-details {
                background: #f8f9fa;
                padding: 1rem;
                border-radius: 8px;
                margin: 1.5rem 0;
                text-align: left;
                font-family: monospace;
                font-size: 0.85rem;
            }
            
            .btn {
                display: inline-block;
                padding: 12px 24px;
                border: none;
                border-radius: 8px;
                text-decoration: none;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.3s;
                background: #0056a6;
                color: white;
            }
            
            .btn:hover {
                background: #004494;
                transform: translateY(-2px);
            }
            </style>
        </head>
        <body>
            <div class='error-container'>
                <div class='error-message'>
                    <div class='error-icon'>❌</div>
                    <h2>Archivo No Encontrado</h2>
                    <p>El archivo solicitado no existe en el servidor.</p>
                    
                    <div class='error-details'>
                        <strong>Detalles del error:</strong><br>
                        Archivo: <?php echo htmlspecialchars($file); ?><br>
                        Tipo: <?php echo htmlspecialchars($type); ?><br>
                        Ruta buscada: <?php echo htmlspecialchars($file_path); ?><br>
                        Directorio existe: <?php echo is_dir(dirname($file_path)) ? 'SÍ' : 'NO'; ?>
                    </div>
                    
                    <button onclick='window.close()' class='btn'>Cerrar Ventana</button>
                </div>
            </div>
            
            <!-- DEBUG INFO -->
            <!-- 
            Archivo: <?php echo $file; ?>
            Tipo: <?php echo $type; ?>
            Ruta: <?php echo $file_path; ?>
            Existe: NO
            -->
        </body>
        </html>
        <?php
    }
} else {
    die("Parámetros incorrectos. Se requieren 'file' y 'type'.");
}
?>