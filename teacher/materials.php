<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';
redirectIfNotLoggedIn();
if (!hasPermission('teacher')) {
    header("Location: ../access_denied.php");
    exit();
}

// Subir material
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_material'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    
    $uploadResult = uploadFile($_FILES['material_file'], 'materials');
    
    if ($uploadResult['success']) {
        try {
            $stmt = $pdo->prepare("INSERT INTO materials (title, description, file_path, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $title, 
                $description, 
                $uploadResult['file_path'],
                pathinfo($_FILES['material_file']['name'], PATHINFO_EXTENSION),
                $_SESSION['user_id']
            ]);
            $success = "Material subido correctamente";
        } catch(PDOException $e) {
            $error = "Error al guardar material: " . $e->getMessage();
        }
    } else {
        $error = $uploadResult['message'];
    }
}

// Obtener materiales del profesor
$stmt = $pdo->prepare("SELECT * FROM materials WHERE uploaded_by = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$materials = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materiales - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2><i>📁</i> Gesti&oacute;n de Materiales</h2>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Título del material:</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Descripción:</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Archivo:</label>
                        <input type="file" name="material_file" class="form-control" required accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip">
                    </div>
                    <button type="submit" name="upload_material" class="btn">Subir Material</button>
                </form>
                
                <h3 style="margin-top: 2rem;">Mis Materiales</h3>
                <div class="materials-list">
                    <?php if (count($materials) > 0): ?>
                        <?php foreach($materials as $material): 
                            $file_extension = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION));
                        ?>
                        <div class="material-item">
                            <div class="material-info">
                                <div class="file-icon">
                                    <?php 
                                    switch($file_extension) {
                                        case 'pdf': echo '📕'; break;
                                        case 'doc': case 'docx': echo '📘'; break;
                                        case 'ppt': case 'pptx': echo '📊'; break;
                                        case 'txt': echo '📄'; break;
                                        case 'zip': case 'rar': echo '📦'; break;
                                        default: echo '📎';
                                    }
                                    ?>
                                </div>
                                <div>
                                    <h4><?php echo htmlspecialchars($material['title']); ?></h4>
                                    <p><?php echo htmlspecialchars($material['description']); ?></p>
                                    <div class="material-meta">
                                        <small><strong>Subido:</strong> <?php echo date('d/m/Y H:i', strtotime($material['created_at'])); ?></small>
                                        <small><strong>Tipo:</strong> <?php echo strtoupper($material['file_type']); ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="material-actions">
                                <a href="../download.php?file=<?php echo $material['file_path']; ?>&type=material" class="btn btn-small" title="Descargar archivo">
                                    📥 Descargar
                                </a>
                                <button class="btn btn-small btn-danger" onclick="deleteMaterial(<?php echo $material['id']; ?>)" title="Eliminar material">
                                    🗑️ Eliminar
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">📚</div>
                            <h3>No hay materiales</h3>
                            <p>No has subido ningún material aún.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    function deleteMaterial(materialId) {
        if (confirm('¿Está seguro de eliminar este material? Esta acción no se puede deshacer.')) {
            // Mostrar indicador de carga
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '⏳ Eliminando...';
            button.disabled = true;
            
            fetch('delete_material.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'material_id=' + materialId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Mostrar mensaje de éxito y recargar
                    showNotification('Material eliminado correctamente', 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showNotification(data.message || 'Error al eliminar material', 'error');
                    button.innerHTML = originalText;
                    button.disabled = false;
                }
            })
            .catch(error => {
                showNotification('Error de conexión', 'error');
                button.innerHTML = originalText;
                button.disabled = false;
            });
        }
    }

    // Función para mostrar notificaciones
    function showNotification(message, type) {
        // Crear elemento de notificación
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} notification`;
        notification.innerHTML = message;
        
        // Estilos para la notificación
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            font-weight: 500;
            z-index: 10000;
            animation: slideIn 0.3s ease;
        `;
        
        if (type === 'success') {
            notification.style.background = '#28a745';
        } else {
            notification.style.background = '#dc3545';
        }
        
        document.body.appendChild(notification);
        
        // Remover después de 3 segundos
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    // Agregar estilos CSS para la animación
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .material-meta {
            display: flex;
            gap: 15px;
            margin-top: 0.5rem;
        }
        
        .material-meta small {
            color: #666;
        }
    `;
    document.head.appendChild(style);
    </script>
</body>
</html>