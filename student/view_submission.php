<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';
redirectIfNotLoggedIn();
if (!hasPermission('student')) {
    header("Location: ../access_denied.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$submission_id = isset($_GET['submission_id']) ? $_GET['submission_id'] : null;

if (!$submission_id) {
    header("Location: activities.php");
    exit();
}

// Obtener información de la entrega
$stmt = $pdo->prepare("SELECT asub.*, a.title as activity_title, a.description as activity_description,
                       a.due_date, a.file_path as activity_file
                       FROM activity_submissions asub 
                       JOIN activities a ON asub.activity_id = a.id 
                       WHERE asub.id = ? AND asub.student_id = ?");
$stmt->execute([$submission_id, $student_id]);
$submission = $stmt->fetch();

if (!$submission) {
    header("Location: activities.php");
    exit();
}

$file_extension = strtolower(pathinfo($submission['file_path'], PATHINFO_EXTENSION));
$is_pdf = $file_extension === 'pdf';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Entrega - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
    <!-- PDF.js para visualizar PDFs -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <div class="page-header">
                    <a href="activities.php" class="btn btn-secondary">⬅️ Volver a Actividades</a>
                    <h2><i>📋</i> Mi Entrega</h2>
                </div>

                <div class="submission-container">
                    <!-- Información de la actividad -->
                    <div class="activity-info-section">
                        <h3><?php echo htmlspecialchars($submission['activity_title']); ?></h3>
                        <p><?php echo htmlspecialchars($submission['activity_description']); ?></p>
                        <div class="activity-meta-grid">
                            <div class="meta-item">
                                <strong>📅 Fecha de entrega:</strong>
                                <span><?php echo date('d/m/Y', strtotime($submission['due_date'])); ?></span>
                            </div>
                            <div class="meta-item">
                                <strong>📅 Entregado el:</strong>
                                <span><?php echo date('d/m/Y H:i', strtotime($submission['submitted_at'])); ?></span>
                            </div>
                            <?php if ($submission['activity_file']): ?>
                            <div class="meta-item">
                                <strong>📎 Recursos:</strong>
                                <a href="../download.php?file=<?php echo $submission['activity_file']; ?>&type=activity" target="_blank">
                                    Descargar
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Estado y calificación -->
                    <div class="status-section">
                        <div class="status-card <?php echo $submission['status'] == 'reviewed' ? 'reviewed' : 'pending'; ?>">
                            <h4>Estado de la Entrega</h4>
                            <div class="status-content">
                                <?php if ($submission['grade'] !== null): ?>
                                    <div class="grade-display">
                                        <span class="grade-label">Calificación:</span>
                                        <span class="grade-value"><?php echo $submission['grade']; ?>/100</span>
                                    </div>
                                    <div class="status-badge graded">
                                        ✅ Calificado
                                    </div>
                                <?php elseif ($submission['status'] == 'reviewed'): ?>
                                    <div class="status-badge reviewed">
                                        ✅ Revisado
                                    </div>
                                    <p class="status-message">Tu entrega ha sido revisada por el profesor.</p>
                                <?php else: ?>
                                    <div class="status-badge pending">
                                        ⏳ Enviado para Calificar
                                    </div>
                                    <p class="status-message">Tu entrega está pendiente de revisión por el profesor.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($submission['feedback']): ?>
                        <div class="feedback-card">
                            <h4>📝 Comentarios del Profesor</h4>
                            <div class="feedback-content">
                                <?php echo nl2br(htmlspecialchars($submission['feedback'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Archivo entregado -->
                    <div class="file-section">
                        <h4>📎 Archivo Entregado</h4>
                        <div class="file-info-card">
                            <div class="file-header">
                                <div class="file-details">
                                    <strong>Archivo:</strong> 
                                    <span class="file-name"><?php echo basename($submission['file_path']); ?></span>
                                </div>
                                <div class="file-actions">
                                    <a href="../download.php?file=<?php echo $submission['file_path']; ?>&type=submission" 
                                       class="btn btn-small" target="_blank">
                                        📥 Descargar
                                    </a>
                                    <?php if ($is_pdf): ?>
                                        <button class="btn btn-small btn-info" onclick="viewPDF()">
                                            👁️ Ver PDF
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($is_pdf): ?>
                            <div id="pdfViewer" class="pdf-viewer" style="display: none;">
                                <div class="pdf-controls">
                                    <button id="prevPage" class="btn btn-small">⬅️ Anterior</button>
                                    <span id="pageInfo">Página: <span id="currentPage">1</span> de <span id="totalPages">0</span></span>
                                    <button id="nextPage" class="btn btn-small">Siguiente ➡️</button>
                                    <button id="zoomOut" class="btn btn-small">🔍-</button>
                                    <button id="zoomIn" class="btn btn-small">🔍+</button>
                                </div>
                                <canvas id="pdfCanvas"></canvas>
                            </div>
                            <?php else: ?>
                            <div class="file-preview-message">
                                <p><i>📄 Este tipo de archivo debe descargarse para visualizarse</i></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .page-header {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #e9ecef;
    }
    
    .page-header h2 {
        margin: 0;
        color: #0056a6;
    }
    
    .submission-container {
        display: flex;
        flex-direction: column;
        gap: 2rem;
    }
    
    .activity-info-section {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 8px;
        border: 1px solid #e9ecef;
    }
    
    .activity-info-section h3 {
        margin: 0 0 1rem 0;
        color: #333;
    }
    
    .activity-meta-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .meta-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.5rem 0;
        border-bottom: 1px solid #dee2e6;
    }
    
    .meta-item:last-child {
        border-bottom: none;
    }
    
    .status-section {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .status-card {
        background: white;
        padding: 1.5rem;
        border-radius: 8px;
        border: 2px solid #e9ecef;
    }
    
    .status-card.reviewed {
        border-color: #28a745;
        background: #f8fff9;
    }
    
    .status-card.pending {
        border-color: #ffc107;
        background: #fffef0;
    }
    
    .status-card h4 {
        margin: 0 0 1rem 0;
        color: #333;
    }
    
    .status-content {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .grade-display {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #e7f3ff;
        padding: 1rem;
        border-radius: 6px;
        border: 1px solid #b3d7ff;
    }
    
    .grade-label {
        font-weight: 600;
        color: #0056a6;
    }
    
    .grade-value {
        font-size: 1.5rem;
        font-weight: bold;
        color: #28a745;
    }
    
    .status-badge {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        text-align: center;
        display: inline-block;
    }
    
    .status-badge.graded {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    .status-badge.reviewed {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }
    
    .status-badge.pending {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }
    
    .status-message {
        margin: 0;
        color: #666;
        font-style: italic;
    }
    
    .feedback-card {
        background: #e7f3ff;
        padding: 1.5rem;
        border-radius: 8px;
        border: 1px solid #b3d7ff;
    }
    
    .feedback-card h4 {
        margin: 0 0 1rem 0;
        color: #0056a6;
    }
    
    .feedback-content {
        background: white;
        padding: 1rem;
        border-radius: 6px;
        border: 1px solid #dee2e6;
        line-height: 1.5;
    }
    
    .file-section {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 8px;
        border: 1px solid #e9ecef;
    }
    
    .file-section h4 {
        margin: 0 0 1rem 0;
        color: #333;
    }
    
    .file-info-card {
        background: white;
        padding: 1.5rem;
        border-radius: 6px;
        border: 1px solid #dee2e6;
    }
    
    .file-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .file-details {
        flex: 1;
    }
    
    .file-name {
        color: #0056a6;
        font-weight: 500;
        margin-left: 0.5rem;
    }
    
    .file-actions {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .pdf-viewer {
        margin-top: 1rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        padding: 1rem;
        background: white;
    }
    
    .pdf-controls {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
        justify-content: center;
        margin-bottom: 1rem;
        padding: 0.5rem;
        background: #f8f9fa;
        border-radius: 4px;
    }
    
    #pdfCanvas {
        border: 1px solid #ddd;
        max-width: 100%;
        display: block;
        margin: 0 auto;
    }
    
    .file-preview-message {
        text-align: center;
        padding: 2rem;
        color: #6c757d;
        font-style: italic;
    }
    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .file-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .file-actions {
            width: 100%;
            justify-content: flex-start;
        }
        
        .activity-meta-grid {
            grid-template-columns: 1fr;
        }
        
        .meta-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .grade-display {
            flex-direction: column;
            gap: 0.5rem;
            text-align: center;
        }
        
        .pdf-controls {
            flex-direction: column;
            gap: 5px;
        }
    }
    </style>

    <?php if ($is_pdf): ?>
    <script>
    // Variables globales para el visor PDF
    let pdfDoc = null;
    let pageNum = 1;
    let pageRendering = false;
    let pageNumPending = null;
    let scale = 1.2;

    // Configurar PDF.js
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.worker.min.js';

    function viewPDF() {
        const pdfViewer = document.getElementById('pdfViewer');
        pdfViewer.style.display = 'block';
        
        // Cargar el PDF
        const pdfUrl = `../uploads/submissions/<?php echo $submission['file_path']; ?>`;
        loadPDF(pdfUrl);
    }

    function loadPDF(url) {
        const loadingTask = pdfjsLib.getDocument(url);
        
        loadingTask.promise.then(function(pdf) {
            pdfDoc = pdf;
            document.getElementById('totalPages').textContent = pdf.numPages;
            renderPage(pageNum);
        }).catch(function(error) {
            console.error('Error al cargar el PDF:', error);
            alert('Error al cargar el PDF. Asegúrate de que el archivo existe y es un PDF válido.');
        });
    }

    function renderPage(num) {
        pageRendering = true;
        
        pdfDoc.getPage(num).then(function(page) {
            const canvas = document.getElementById('pdfCanvas');
            const ctx = canvas.getContext('2d');
            
            const viewport = page.getViewport({ scale: scale });
            canvas.height = viewport.height;
            canvas.width = viewport.width;
            
            const renderContext = {
                canvasContext: ctx,
                viewport: viewport
            };
            
            const renderTask = page.render(renderContext);
            
            renderTask.promise.then(function() {
                pageRendering = false;
                document.getElementById('currentPage').textContent = num;
                
                if (pageNumPending !== null) {
                    renderPage(pageNumPending);
                    pageNumPending = null;
                }
            });
        });
    }

    function queueRenderPage(num) {
        if (pageRendering) {
            pageNumPending = num;
        } else {
            renderPage(num);
        }
    }

    function onPrevPage() {
        if (pageNum <= 1) return;
        pageNum--;
        queueRenderPage(pageNum);
    }

    function onNextPage() {
        if (pageNum >= pdfDoc.numPages) return;
        pageNum++;
        queueRenderPage(pageNum);
    }

    function zoomIn() {
        scale += 0.2;
        queueRenderPage(pageNum);
    }

    function zoomOut() {
        if (scale <= 0.5) return;
        scale -= 0.2;
        queueRenderPage(pageNum);
    }

    // Event listeners para controles PDF
    document.getElementById('prevPage').addEventListener('click', onPrevPage);
    document.getElementById('nextPage').addEventListener('click', onNextPage);
    document.getElementById('zoomIn').addEventListener('click', zoomIn);
    document.getElementById('zoomOut').addEventListener('click', zoomOut);
    </script>
    <?php endif; ?>
</body>
</html>