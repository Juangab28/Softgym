<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('student')) {
    header("Location: ../access_denied.php");
    exit();
}

// Obtener todos los materiales disponibles
$stmt = $pdo->query("SELECT m.*, u.full_name as teacher_name 
                     FROM materials m 
                     JOIN users u ON m.uploaded_by = u.id 
                     ORDER BY m.created_at DESC");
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
                <h2><i>📁</i> Materiales Educativos</h2>
                <p>Aquí puedes encontrar todos los materiales compartidos por tus profesores.</p>
                
                <!-- Estadísticas rápidas -->
                <div class="materials-stats">
                    <div class="stat-card" style="background: linear-gradient(135deg, #0056a6, #0077cc);">
                        <div class="stat-number"><?php echo count($materials); ?></div>
                        <div class="stat-label">Materiales Disponibles</div>
                    </div>
                </div>

                <!-- Barra de búsqueda -->
                <div class="search-box">
                    <input type="text" id="materialSearch" class="form-control" placeholder="🔍 Buscar material por título, descripción o profesor...">
                </div>
                
                <div class="materials-list">
                    <?php if (count($materials) > 0): ?>
                        <?php foreach($materials as $material): 
                            $file_extension = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION));
                            $is_pdf = $file_extension === 'pdf';
                            
                            // RUTA CORREGIDA: desde student/ necesitamos ../ para subir un nivel
                            $file_path = '../uploads/materials/' . $material['file_path'];
                            $file_exists = file_exists($file_path);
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
                                <div class="material-details">
                                    <h4><?php echo htmlspecialchars($material['title']); ?></h4>
                                    <p><?php echo htmlspecialchars($material['description']); ?></p>
                                    <div class="material-meta">
                                        <small><strong>👨‍🏫 Profesor:</strong> <?php echo htmlspecialchars($material['teacher_name']); ?></small>
                                        <small><strong>📅 Subido:</strong> <?php echo date('d/m/Y H:i', strtotime($material['created_at'])); ?></small>
                                        <small><strong>📏 Tipo:</strong> <?php echo strtoupper($material['file_type']); ?></small>
                                        <small><strong>💾 Tamaño:</strong> 
                                            <?php
                                            if ($file_exists) {
                                                $file_size = filesize($file_path);
                                                if ($file_size < 1024) {
                                                    echo $file_size . ' B';
                                                } elseif ($file_size < 1048576) {
                                                    echo round($file_size / 1024, 1) . ' KB';
                                                } else {
                                                    echo round($file_size / 1048576, 1) . ' MB';
                                                }
                                            } else {
                                                echo '<span style="color: red;">Archivo no encontrado</span>';
                                            }
                                            ?>
                                        </small>
                                        <!-- DEBUG INFO -->
                                        <small><strong>🔍 Ruta:</strong> <?php echo htmlspecialchars($file_path); ?></small>
                                        <small><strong>📂 Existe:</strong> <?php echo $file_exists ? '✅ Sí' : '❌ No'; ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="material-actions">
                                <?php if ($file_exists): ?>
                                    <a href="../download.php?file=<?php echo $material['file_path']; ?>&type=material" 
                                       class="btn btn-small btn-download"
                                       title="Descargar archivo">
                                        📥 Descargar
                                    </a>
                                    
                                    <?php if ($is_pdf): ?>
                                        <button class="btn btn-small btn-preview" 
                                                onclick="openPDFPreview('<?php echo $material['file_path']; ?>', 'material', '<?php echo htmlspecialchars($material['title']); ?>')"
                                                title="Vista previa del PDF">
                                            👁️ Vista Previa
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-small btn-disabled"
                                                title="Vista previa solo disponible para PDF">
                                            📄 No Preview
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button class="btn btn-small btn-disabled"
                                            title="Archivo no disponible">
                                        ❌ No Disponible
                                    </button>
                                <?php endif; ?>
                                
                                <button class="btn btn-small btn-info"
                                        onclick="showFileInfo('<?php echo htmlspecialchars($material['title']); ?>', '<?php echo strtoupper($material['file_type']); ?>', '<?php echo htmlspecialchars($material['teacher_name']); ?>', '<?php echo $file_exists ? 'Sí' : 'No'; ?>')">
                                    ℹ️ Info
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">📚</div>
                            <h3>No hay materiales disponibles</h3>
                            <p>Los profesores aún no han compartido materiales educativos.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para información del archivo -->
    <div id="infoModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3 id="modalTitle">Información del Archivo</h3>
            <div id="modalContent">
                <!-- La información se cargará aquí -->
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .materials-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
        margin: 1rem 0 2rem 0;
    }
    
    .stat-card {
        background: linear-gradient(135deg, #0056a6, #0077cc);
        color: white;
        padding: 1.5rem;
        border-radius: 8px;
        text-align: center;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    
    .stat-label {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    
    .search-box {
        margin-bottom: 1.5rem;
    }
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
        transition: all 0.3s;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #0056a6;
        box-shadow: 0 0 0 3px rgba(0, 86, 166, 0.1);
    }
    
    .materials-list {
        margin-top: 1rem;
    }
    
    .material-item {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        transition: all 0.3s;
    }
    
    .material-item:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    
    .material-info {
        display: flex;
        align-items: flex-start;
        gap: 15px;
        margin-bottom: 1rem;
    }
    
    .file-icon {
        font-size: 2.5rem;
        color: #0056a6;
        flex-shrink: 0;
    }
    
    .material-details {
        flex: 1;
    }
    
    .material-details h4 {
        margin: 0 0 8px 0;
        color: #0056a6;
        font-size: 1.1rem;
    }
    
    .material-details p {
        margin: 0 0 12px 0;
        color: #666;
        line-height: 1.4;
    }
    
    .material-meta {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 8px;
    }
    
    .material-meta small {
        color: #666;
        display: block;
        font-size: 0.85rem;
    }
    
    .material-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-end;
        padding-top: 1rem;
        border-top: 1px solid #e9ecef;
    }
    
    .btn {
        display: inline-block;
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        color: white;
        text-decoration: none;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.3s;
        text-align: center;
    }
    
    .btn-small {
        padding: 6px 12px;
        font-size: 0.85rem;
    }
    
    .btn-download {
        background: linear-gradient(135deg, #28a745, #20c997);
    }
    
    .btn-download:hover {
        background: linear-gradient(135deg, #218838, #1e9e8a);
        transform: translateY(-1px);
    }
    
    .btn-preview {
        background: linear-gradient(135deg, #0056a6, #0077cc);
    }
    
    .btn-preview:hover {
        background: linear-gradient(135deg, #004494, #0066b3);
        transform: translateY(-1px);
    }
    
    .btn-info {
        background: linear-gradient(135deg, #6c757d, #868e96);
    }
    
    .btn-info:hover {
        background: linear-gradient(135deg, #5a6268, #727b84);
        transform: translateY(-1px);
    }
    
    .btn-disabled {
        background: #6c757d !important;
        cursor: not-allowed;
        opacity: 0.6;
    }
    
    .btn-disabled:hover {
        transform: none;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
        background-color: white;
        margin: 5% auto;
        padding: 2rem;
        border-radius: 8px;
        width: 90%;
        max-width: 500px;
        position: relative;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    }
    
    .close {
        color: #aaa;
        float: right;
        font-size: 1.5rem;
        font-weight: bold;
        cursor: pointer;
        line-height: 1;
    }
    
    .close:hover {
        color: #000;
    }
    
    .file-info {
        margin-top: 1rem;
    }
    
    .file-info p {
        margin-bottom: 0.8rem;
        padding-bottom: 0.8rem;
        border-bottom: 1px solid #f1f1f1;
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #666;
        background: white;
        border-radius: 8px;
        border: 2px dashed #ddd;
    }
    
    .empty-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }
    
    .empty-state h3 {
        margin-bottom: 1rem;
        color: #333;
    }
    
    .empty-state p {
        margin-bottom: 0;
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .material-info {
            flex-direction: column;
            text-align: center;
        }
        
        .material-actions {
            justify-content: center;
        }
        
        .material-meta {
            grid-template-columns: 1fr;
        }
        
        .modal-content {
            margin: 10% auto;
            width: 95%;
            padding: 1.5rem;
        }
        
        .materials-stats {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 480px) {
        .material-item {
            padding: 1rem;
        }
        
        .material-actions {
            flex-direction: column;
        }
        
        .btn {
            width: 100%;
        }
    }
    </style>

    <script>
    // Búsqueda en tiempo real
    document.getElementById('materialSearch').addEventListener('input', function() {
        const searchValue = this.value.toLowerCase();
        const materials = document.querySelectorAll('.material-item');
        
        materials.forEach(material => {
            const text = material.textContent.toLowerCase();
            material.style.display = text.includes(searchValue) ? '' : 'none';
        });
    });

    // Vista previa de PDF
    function openPDFPreview(filePath, fileType, fileName) {
        const previewUrl = `../preview.php?file=${encodeURIComponent(filePath)}&type=${fileType}`;
        const windowFeatures = 'width=1000,height=700,scrollbars=yes,resizable=yes';
        
        console.log('Abriendo vista previa:', previewUrl); // Debug
        window.open(previewUrl, `preview_${fileName}`, windowFeatures);
    }

    // Mostrar información del archivo
    function showFileInfo(title, fileType, teacher, fileExists) {
        document.getElementById('modalTitle').textContent = 'Información: ' + title;
        document.getElementById('modalContent').innerHTML = `
            <div class="file-info">
                <p><strong>📝 Título:</strong> ${title}</p>
                <p><strong>📄 Tipo de archivo:</strong> ${fileType}</p>
                <p><strong>👨‍🏫 Profesor:</strong> ${teacher}</p>
                <p><strong>📂 Archivo disponible:</strong> ${fileExists}</p>
                <p><strong>💡 Nota:</strong> Solo los archivos PDF tienen vista previa disponible.</p>
            </div>
        `;
        document.getElementById('infoModal').style.display = 'block';
    }

    // Cerrar modal
    document.querySelector('.close').onclick = function() {
        document.getElementById('infoModal').style.display = 'none';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('infoModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }

    // Cerrar modal con ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            document.getElementById('infoModal').style.display = 'none';
        }
    });
    </script>
</body>
</html>