<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('teacher')) {
    header("Location: ../access_denied.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Verificar que la actividad pertenezca al profesor
$activity_id = isset($_GET['activity_id']) ? $_GET['activity_id'] : null;

if (!$activity_id) {
    header("Location: activities.php");
    exit();
}

// Obtener información de la actividad
$stmt = $pdo->prepare("SELECT a.* FROM activities a WHERE a.id = ? AND a.created_by = ?");
$stmt->execute([$activity_id, $teacher_id]);
$activity = $stmt->fetch();

if (!$activity) {
    header("Location: activities.php");
    exit();
}

// CALIFICAR ENTREGA
if (isset($_POST['grade_submission'])) {
    $submission_id = $_POST['submission_id'];
    $grade = $_POST['grade'];
    $feedback = $_POST['feedback'];
    
    try {
        $stmt = $pdo->prepare("UPDATE activity_submissions SET grade = ?, feedback = ?, status = 'reviewed', reviewed_at = NOW() WHERE id = ?");
        $stmt->execute([$grade, $feedback, $submission_id]);
        $success = "Calificación guardada correctamente";
    } catch(PDOException $e) {
        $error = "Error al guardar la calificación: " . $e->getMessage();
    }
}

// CAMBIAR ESTADO DE ENTREGA
if (isset($_GET['review_submission'])) {
    $submission_id = $_GET['review_submission'];
    
    try {
        $stmt = $pdo->prepare("UPDATE activity_submissions SET status = 'reviewed', reviewed_at = NOW() WHERE id = ?");
        $stmt->execute([$submission_id]);
        $success = "Entrega marcada como revisada";
    } catch(PDOException $e) {
        $error = "Error al actualizar el estado: " . $e->getMessage();
    }
}

// ELIMINAR ENTREGA
if (isset($_GET['delete_submission'])) {
    $submission_id = $_GET['delete_submission'];
    
    try {
        // Obtener info del archivo para eliminarlo físicamente
        $stmt = $pdo->prepare("SELECT file_path FROM activity_submissions WHERE id = ?");
        $stmt->execute([$submission_id]);
        $submission = $stmt->fetch();
        
        if ($submission) {
            // Eliminar archivo físico
            $file_path = '../uploads/submissions/' . $submission['file_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            // Eliminar de la base de datos
            $stmt = $pdo->prepare("DELETE FROM activity_submissions WHERE id = ?");
            $stmt->execute([$submission_id]);
            $success = "Entrega eliminada correctamente";
        }
    } catch(PDOException $e) {
        $error = "Error al eliminar la entrega: " . $e->getMessage();
    }
}

// Obtener todas las entregas de esta actividad
$stmt = $pdo->prepare("SELECT 
    asub.*,
    u.full_name as student_name,
    u.username as student_username,
    u.email as student_email
    FROM activity_submissions asub
    JOIN users u ON asub.student_id = u.id
    WHERE asub.activity_id = ?
    ORDER BY asub.submitted_at DESC");
$stmt->execute([$activity_id]);
$submissions = $stmt->fetchAll();

// Estadísticas de entregas
$total_submissions = count($submissions);
$pending_submissions = count(array_filter($submissions, function($s) { 
    return isset($s['status']) && $s['status'] == 'pending'; 
}));
$reviewed_submissions = count(array_filter($submissions, function($s) { 
    return isset($s['status']) && $s['status'] == 'reviewed'; 
}));

// Obtener total de estudiantes para calcular porcentaje
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student' AND status = 'active'");
$total_students = $stmt->fetch()['total'];
$participation_rate = $total_students > 0 ? round(($total_submissions / $total_students) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entregas de Actividad - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
    <!-- PDF.js para visualizar PDFs -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <!-- CABECERA DE LA ACTIVIDAD -->
                <div class="activity-header">
                    <div class="activity-info">
                        <h2><i>📝</i> <?php echo htmlspecialchars($activity['title']); ?></h2>
                        <p><?php echo htmlspecialchars($activity['description']); ?></p>
                        <div class="activity-meta">
                            <span><strong>📅 Fecha de entrega:</strong> <?php echo date('d/m/Y', strtotime($activity['due_date'])); ?></span>
                            <span><strong>🕐 Creado:</strong> <?php echo date('d/m/Y H:i', strtotime($activity['created_at'])); ?></span>
                        </div>
                    </div>
                    <div class="activity-actions">
                        <a href="activities.php" class="btn btn-secondary">⬅️ Volver a Actividades</a>
                        <?php if (isset($activity['file_path']) && $activity['file_path']): ?>
                            <a href="../download.php?file=<?php echo $activity['file_path']; ?>&type=activity" class="btn">📥 Descargar Recursos</a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <!-- ESTADÍSTICAS DE ENTREGAS -->
                <div class="submissions-stats">
                    <div class="stat-card" style="background: linear-gradient(135deg, #0056a6, #0077cc);">
                        <div class="stat-number"><?php echo $total_submissions; ?></div>
                        <div class="stat-label">Total Entregas</div>
                        <div class="stat-subtext"><?php echo $participation_rate; ?>% participación</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #ffc107, #e0a800);">
                        <div class="stat-number"><?php echo $pending_submissions; ?></div>
                        <div class="stat-label">Pendientes</div>
                        <div class="stat-subtext">Por revisar</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #28a745, #20c997);">
                        <div class="stat-number"><?php echo $reviewed_submissions; ?></div>
                        <div class="stat-label">Revisadas</div>
                        <div class="stat-subtext">Completadas</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #6c757d, #495057);">
                        <div class="stat-number"><?php echo $total_students; ?></div>
                        <div class="stat-label">Estudiantes</div>
                        <div class="stat-subtext">Total activos</div>
                    </div>
                </div>

                <!-- LISTA DE ENTREGAS -->
                <h3><i>📨</i> Entregas de Estudiantes</h3>
                
                <?php if (count($submissions) > 0): ?>
                    <div class="submissions-list">
                        <?php foreach($submissions as $submission): 
                            $file_extension = isset($submission['file_path']) ? strtolower(pathinfo($submission['file_path'], PATHINFO_EXTENSION)) : '';
                            $is_pdf = $file_extension === 'pdf';
                            $submission_grade = isset($submission['grade']) ? $submission['grade'] : null;
                            $submission_feedback = isset($submission['feedback']) ? $submission['feedback'] : '';
                            $submission_status = isset($submission['status']) ? $submission['status'] : 'pending';
                        ?>
                        <div class="submission-item <?php echo $submission_status == 'reviewed' ? 'submission-reviewed' : 'submission-pending'; ?>">
                            <div class="submission-info">
                                <div class="student-info">
                                    <div class="user-avatar-small"><?php echo strtoupper(substr($submission['student_name'], 0, 1)); ?></div>
                                    <div>
                                        <h4><?php echo htmlspecialchars($submission['student_name']); ?></h4>
                                        <p><?php echo htmlspecialchars($submission['student_username']); ?> • <?php echo htmlspecialchars($submission['student_email']); ?></p>
                                        <?php if ($submission_grade !== null): ?>
                                            <div class="grade-display">
                                                <strong>Calificación:</strong> 
                                                <span class="grade-value"><?php echo $submission_grade; ?>/100</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="submission-details">
                                    <div class="submission-meta">
                                        <span><strong>📅 Entregado:</strong> <?php echo date('d/m/Y H:i', strtotime($submission['submitted_at'])); ?></span>
                                        <span class="status-badge status-<?php echo $submission_status; ?>">
                                            <?php echo $submission_status == 'reviewed' ? '✅ Revisado' : '⏳ Pendiente'; ?>
                                        </span>
                                    </div>
                                    
                                    <?php if (isset($submission['file_path']) && $submission['file_path']): ?>
                                    <div class="submission-file">
                                        <span class="file-info">📎 Archivo entregado</span>
                                        <span class="file-name"><?php echo basename($submission['file_path']); ?></span>
                                        <div class="file-actions">
                                            <a href="../download.php?file=<?php echo $submission['file_path']; ?>&type=submission" 
                                               class="btn btn-small" target="_blank">
                                                📥 Descargar
                                            </a>
                                            <?php if ($is_pdf): ?>
                                                <button class="btn btn-small btn-info" 
                                                        onclick="viewPDF('<?php echo $submission['file_path']; ?>', '<?php echo htmlspecialchars($submission['student_name']); ?>')">
                                                    👁️ Ver PDF
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="submission-actions">
                                <!-- FORMULARIO DE CALIFICACIÓN -->
                                <form method="POST" class="grade-form" style="display: inline-block;">
                                    <input type="hidden" name="submission_id" value="<?php echo $submission['id']; ?>">
                                    <div class="grade-input-group">
                                        <input type="number" name="grade" min="0" max="100" 
                                               value="<?php echo $submission_grade !== null ? $submission_grade : ''; ?>" 
                                               placeholder="Calificación" class="grade-input">
                                        <button type="submit" name="grade_submission" class="btn btn-small btn-success">
                                            ✅ Calificar
                                        </button>
                                    </div>
                                    <textarea name="feedback" placeholder="Comentarios de feedback..." 
                                              class="feedback-textarea"><?php echo htmlspecialchars($submission_feedback); ?></textarea>
                                </form>
                                
                                <?php if ($submission_status == 'pending'): ?>
                                    <a href="?activity_id=<?php echo $activity_id; ?>&review_submission=<?php echo $submission['id']; ?>" 
                                       class="btn btn-small btn-success"
                                       onclick="return confirm('¿Marcar esta entrega como revisada?')">
                                        ✅ Marcar Revisado
                                    </a>
                                <?php else: ?>
                                    <span class="btn btn-small btn-disabled">✅ Revisado</span>
                                <?php endif; ?>
                                
                                <a href="?activity_id=<?php echo $activity_id; ?>&delete_submission=<?php echo $submission['id']; ?>" 
                                   class="btn btn-small btn-danger"
                                   onclick="return confirm('¿Eliminar esta entrega? Esta acción no se puede deshacer.')">
                                    🗑️ Eliminar
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📭</div>
                        <h3>No hay entregas aún</h3>
                        <p>Los estudiantes aún no han entregado esta actividad.</p>
                        <div class="empty-actions">
                            <button class="btn" onclick="remindStudents(<?php echo $activity_id; ?>)">🔔 Recordar a Estudiantes</button>
                            <a href="activities.php" class="btn btn-secondary">📝 Ver Otras Actividades</a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- ACCIONES MASIVAS -->
                <?php if (count($submissions) > 0): ?>
                <div class="bulk-actions" style="margin-top: 2rem; text-align: center;">
                    <button class="btn" onclick="downloadAllSubmissions(<?php echo $activity_id; ?>)">
                        📦 Descargar Todas las Entregas
                    </button>
                    <button class="btn btn-success" onclick="markAllAsReviewed(<?php echo $activity_id; ?>)">
                        ✅ Marcar Todas como Revisadas
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- MODAL PARA VISUALIZAR PDF -->
    <div id="pdfModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="pdfTitle">Visualizar PDF</h3>
                <span class="close" onclick="closePDFModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="pdfViewerContainer">
                    <canvas id="pdfCanvas"></canvas>
                    <div class="pdf-controls">
                        <button id="prevPage" class="btn btn-small">⬅️ Anterior</button>
                        <span id="pageInfo">Página: <span id="currentPage">1</span> de <span id="totalPages">0</span></span>
                        <button id="nextPage" class="btn btn-small">Siguiente ➡️</button>
                        <button id="zoomOut" class="btn btn-small">🔍-</button>
                        <button id="zoomIn" class="btn btn-small">🔍+</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .activity-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #e9ecef;
    }
    
    .activity-info h2 {
        margin-bottom: 0.5rem;
        color: #0056a6;
    }
    
    .activity-meta {
        display: flex;
        gap: 20px;
        margin-top: 1rem;
        flex-wrap: wrap;
    }
    
    .activity-meta span {
        font-size: 0.9rem;
        color: #666;
    }
    
    .activity-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .submissions-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin: 2rem 0;
    }
    
    .stat-subtext {
        font-size: 0.8rem;
        opacity: 0.9;
        margin-top: 0.3rem;
    }
    
    .submissions-list {
        margin-top: 1.5rem;
    }
    
    .submission-item {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        transition: all 0.3s;
    }
    
    .submission-item:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    
    .submission-reviewed {
        border-left: 4px solid #28a745;
        background: #f8fff9;
    }
    
    .submission-pending {
        border-left: 4px solid #ffc107;
        background: #fffef0;
    }
    
    .submission-info {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
    }
    
    .student-info {
        display: flex;
        align-items: center;
        gap: 15px;
        flex: 1;
    }
    
    .student-info h4 {
        margin: 0 0 5px 0;
        color: #333;
    }
    
    .student-info p {
        margin: 0;
        font-size: 0.9rem;
        color: #666;
    }
    
    .grade-display {
        margin-top: 5px;
    }
    
    .grade-value {
        color: #28a745;
        font-weight: bold;
    }
    
    .submission-details {
        flex: 1;
        max-width: 400px;
    }
    
    .submission-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.8rem;
    }
    
    .submission-file {
        background: #f8f9fa;
        padding: 0.8rem;
        border-radius: 6px;
        border: 1px solid #e9ecef;
    }
    
    .file-info {
        font-size: 0.8rem;
        color: #666;
        display: block;
        margin-bottom: 3px;
    }
    
    .file-name {
        font-weight: 500;
        color: #0056a6;
        word-break: break-all;
    }
    
    .file-actions {
        margin-top: 0.5rem;
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }
    
    .submission-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: flex-start;
    }
    
    .grade-form {
        background: #f8f9fa;
        padding: 10px;
        border-radius: 6px;
        border: 1px solid #e9ecef;
    }
    
    .grade-input-group {
        display: flex;
        gap: 5px;
        margin-bottom: 5px;
    }
    
    .grade-input {
        width: 80px;
        padding: 5px;
        border: 1px solid #ddd;
        border-radius: 4px;
        text-align: center;
    }
    
    .feedback-textarea {
        width: 100%;
        height: 60px;
        padding: 5px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 0.8rem;
        resize: vertical;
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
        background-color: rgba(0,0,0,0.8);
    }
    
    .modal-content {
        background-color: #fefefe;
        margin: 2% auto;
        padding: 0;
        border-radius: 8px;
        width: 90%;
        height: 90%;
        max-width: 1200px;
        display: flex;
        flex-direction: column;
    }
    
    .modal-header {
        padding: 15px 20px;
        background: #0056a6;
        color: white;
        border-radius: 8px 8px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h3 {
        margin: 0;
    }
    
    .close {
        color: white;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }
    
    .close:hover {
        color: #ccc;
    }
    
    .modal-body {
        flex: 1;
        padding: 20px;
        overflow: auto;
    }
    
    #pdfViewerContainer {
        display: flex;
        flex-direction: column;
        align-items: center;
        height: 100%;
    }
    
    #pdfCanvas {
        border: 1px solid #ddd;
        margin-bottom: 15px;
        max-width: 100%;
        max-height: calc(100% - 60px);
    }
    
    .pdf-controls {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #666;
    }
    
    .empty-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
    }
    
    .empty-state h3 {
        margin-bottom: 1rem;
        color: #333;
    }
    
    .empty-actions {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 1.5rem;
        flex-wrap: wrap;
    }
    
    .bulk-actions {
        display: flex;
        gap: 15px;
        justify-content: center;
        flex-wrap: wrap;
        padding: 1.5rem;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e9ecef;
    }
    
    .btn-disabled {
        background: #6c757d !important;
        cursor: not-allowed;
        opacity: 0.6;
    }
    
    @media (max-width: 768px) {
        .activity-header {
            flex-direction: column;
            gap: 1rem;
        }
        
        .submission-info {
            flex-direction: column;
            gap: 1rem;
        }
        
        .submission-details {
            max-width: 100%;
        }
        
        .submission-actions {
            justify-content: flex-start;
        }
        
        .bulk-actions {
            flex-direction: column;
            align-items: center;
        }
        
        .empty-actions {
            flex-direction: column;
            align-items: center;
        }
        
        .modal-content {
            width: 95%;
            height: 95%;
            margin: 2.5% auto;
        }
    }
    </style>

    <script>
    // Variables globales para el visor PDF
    let pdfDoc = null;
    let pageNum = 1;
    let pageRendering = false;
    let pageNumPending = null;
    let scale = 1.2;

    // Configurar PDF.js
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.worker.min.js';

    function viewPDF(filePath, studentName) {
        const modal = document.getElementById('pdfModal');
        const title = document.getElementById('pdfTitle');
        
        title.textContent = `PDF de ${studentName} - ${filePath.split('/').pop()}`;
        modal.style.display = 'block';
        
        // Cargar el PDF
        const pdfUrl = `../uploads/submissions/${filePath}`;
        loadPDF(pdfUrl);
    }

    function closePDFModal() {
        document.getElementById('pdfModal').style.display = 'none';
        pdfDoc = null;
        pageNum = 1;
        scale = 1.2;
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

    // Cerrar modal al hacer click fuera del contenido
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('pdfModal');
        if (event.target === modal) {
            closePDFModal();
        }
    });

    // Funciones existentes
    function remindStudents(activityId) {
        if (confirm('¿Enviar recordatorio a todos los estudiantes sobre esta actividad?')) {
            alert('🔔 Recordatorio enviado a todos los estudiantes');
            // Aquí iría la lógica para enviar notificaciones/emails
        }
    }

    function downloadAllSubmissions(activityId) {
        alert('📦 Preparando descarga de todas las entregas...');
        // Aquí iría la lógica para comprimir y descargar todas las entregas
    }

    function markAllAsReviewed(activityId) {
        if (confirm('¿Marcar TODAS las entregas como revisadas?')) {
            window.location.href = `?activity_id=${activityId}&review_all=1`;
        }
    }

    // Auto-scroll a la sección de entregas si hay un hash en la URL
    window.addEventListener('load', function() {
        if (window.location.hash === '#submissions') {
            document.querySelector('.submissions-list').scrollIntoView({ behavior: 'smooth' });
        }
    });
    </script>
</body>
</html>