<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';
redirectIfNotLoggedIn();
if (!hasPermission('teacher')) {
    header("Location: ../access_denied.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Crear nueva actividad
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_activity'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $due_date = $_POST['due_date'];
    $activity_type = $_POST['activity_type']; // 'file_submission' o 'quiz'
    
    $file_path = null;
    if ($activity_type === 'file_submission' && isset($_FILES['activity_file']) && $_FILES['activity_file']['error'] == 0) {
        $uploadResult = uploadFile($_FILES['activity_file'], 'activities');
        if ($uploadResult['success']) {
            $file_path = $uploadResult['file_path'];
        } else {
            $error = $uploadResult['message'];
        }
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO activities (title, description, file_path, due_date, created_by, activity_type) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $file_path, $due_date, $teacher_id, $activity_type]);
        $activity_id = $pdo->lastInsertId();
        
        // Si es un cuestionario, redirigir a la edición de preguntas
        if ($activity_type === 'quiz') {
            $success = "Cuestionario creado correctamente. Ahora agrega las preguntas.";
            header("Location: edit_quiz.php?activity_id=" . $activity_id);
            exit();
        } else {
            $success = "Actividad creada correctamente";
        }
    } catch(PDOException $e) {
        $error = "Error al crear actividad: " . $e->getMessage();
    }
}

// ELIMINAR ACTIVIDAD
if (isset($_GET['delete_activity'])) {
    $activity_id = $_GET['delete_activity'];
    
    try {
        // Primero eliminar las entregas asociadas
        $stmt = $pdo->prepare("DELETE FROM activity_submissions WHERE activity_id = ?");
        $stmt->execute([$activity_id]);
        
        // Luego eliminar la actividad
        $stmt = $pdo->prepare("DELETE FROM activities WHERE id = ? AND created_by = ?");
        $stmt->execute([$activity_id, $teacher_id]);
        
        $success = "Actividad y todas sus entregas eliminadas correctamente";
        
        // Redirigir para evitar reenvío del formulario
        header("Location: activities.php");
        exit();
        
    } catch(PDOException $e) {
        $error = "Error al eliminar actividad: " . $e->getMessage();
    }
}

// Obtener actividades del profesor
$stmt = $pdo->prepare("SELECT a.*, 
                       COUNT(asub.id) as total_submissions,
                       COUNT(CASE WHEN asub.status = 'pending' THEN 1 END) as pending_submissions
                       FROM activities a 
                       LEFT JOIN activity_submissions asub ON a.id = asub.activity_id
                       WHERE a.created_by = ? 
                       GROUP BY a.id
                       ORDER BY a.created_at DESC");
$stmt->execute([$teacher_id]);
$activities = $stmt->fetchAll();

// Obtener total de estudiantes para calcular porcentajes
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student' AND status = 'active'");
$total_students = $stmt->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actividades - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2><i>📝</i> Gesti&oacute;n de Actividades</h2>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- FORMULARIO PARA CREAR ACTIVIDAD -->
                <div class="create-activity-section">
                    <h3><i>➕</i> Crear Nueva Actividad</h3>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Título de la actividad:</label>
                            <input type="text" name="title" class="form-control" placeholder="Ej: Tarea de Matemáticas - Unidad 1" required>
                        </div>
                        <div class="form-group">
                            <label>Descripción:</label>
                            <textarea name="description" class="form-control" rows="4" placeholder="Describe los objetivos y requisitos de la actividad..." required></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Fecha de entrega:</label>
                                <input type="date" name="due_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="form-group">
                                <label>Tipo de actividad:</label>
                                <select name="activity_type" class="form-control" id="activityType" required>
                                    <option value="file_submission">📎 Entrega de Archivo</option>
                                    <option value="quiz">📝 Cuestionario/Evaluación</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group" id="fileUploadSection">
                            <label>Archivo (opcional):</label>
                            <input type="file" name="activity_file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip,.rar">
                            <small class="form-help">Formatos permitidos: PDF, Word, PowerPoint, TXT, ZIP, RAR</small>
                        </div>
                        
                        <button type="submit" name="create_activity" class="btn btn-success">
                            <i>📝</i> Crear Actividad
                        </button>
                    </form>
                </div>
                
                <!-- LISTA DE ACTIVIDADES -->
                <h3 style="margin-top: 2rem;"><i>📋</i> Mis Actividades</h3>
                
                <?php if (count($activities) > 0): ?>
                    <!-- ESTADÍSTICAS - MANTENIENDO EL DISEÑO ORIGINAL -->
                    <div class="stats-container">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count($activities); ?></div>
                            <div class="stat-label">Total Actividades</div>
                            <div class="stat-subtext">Creadas por ti</div>
                        </div>
                        <div class="stat-card">
                            <?php 
                            $total_submissions = array_sum(array_column($activities, 'total_submissions'));
                            ?>
                            <div class="stat-number"><?php echo $total_submissions; ?></div>
                            <div class="stat-label">Total Entregas</div>
                            <div class="stat-subtext">De estudiantes</div>
                        </div>
                        <div class="stat-card">
                            <?php 
                            $total_pending = array_sum(array_column($activities, 'pending_submissions'));
                            ?>
                            <div class="stat-number"><?php echo $total_pending; ?></div>
                            <div class="stat-label">Pendientes</div>
                            <div class="stat-subtext">Por revisar</div>
                        </div>
                        <div class="stat-card">
                            <?php 
                            $total_reviewed = $total_submissions - $total_pending;
                            ?>
                            <div class="stat-number"><?php echo $total_reviewed; ?></div>
                            <div class="stat-label">Revisadas</div>
                            <div class="stat-subtext">Completadas</div>
                        </div>
                    </div>
                    
                    <div class="activities-list">
                        <?php foreach($activities as $activity): 
                            $participation_rate = $total_students > 0 ? round(($activity['total_submissions'] / $total_students) * 100, 1) : 0;
                            $reviewed_count = $activity['total_submissions'] - $activity['pending_submissions'];
                            $activity_type_icon = $activity['activity_type'] === 'quiz' ? '📝' : '📎';
                            $activity_type_label = $activity['activity_type'] === 'quiz' ? 'Cuestionario' : 'Entrega de Archivo';
                        ?>
                        <div class="activity-item">
                            <div class="activity-info">
                                <div class="activity-header">
                                    <div class="activity-title">
                                        <h4><?php echo htmlspecialchars($activity['title']); ?></h4>
                                        <span class="activity-type-badge <?php echo $activity['activity_type']; ?>">
                                            <?php echo $activity_type_icon; ?> <?php echo $activity_type_label; ?>
                                        </span>
                                    </div>
                                    <span class="activity-date">
                                        📅 <?php echo date('d/m/Y', strtotime($activity['due_date'])); ?>
                                    </span>
                                </div>
                                <p><?php echo htmlspecialchars($activity['description']); ?></p>
                                <div class="activity-meta">
                                    <small><strong>🕐 Creado:</strong> <?php echo date('d/m/Y H:i', strtotime($activity['created_at'])); ?></small>
                                    <?php if ($activity['file_path']): ?>
                                        <small><strong>📎 Recursos:</strong> <?php echo basename($activity['file_path']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-stats">
                                    <div class="progress-container">
                                        <div class="progress-label">
                                            <span>📊 Participación: <?php echo $participation_rate; ?>%</span>
                                            <span>(<?php echo $activity['total_submissions']; ?>/<?php echo $total_students; ?> estudiantes)</span>
                                        </div>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $participation_rate; ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="submission-stats">
                                        <span class="stat-badge stat-total">📨 <?php echo $activity['total_submissions']; ?> total</span>
                                        <span class="stat-badge stat-pending">⏳ <?php echo $activity['pending_submissions']; ?> pendientes</span>
                                        <span class="stat-badge stat-reviewed">✅ <?php echo $reviewed_count; ?> revisadas</span>
                                    </div>
                                </div>
                            </div>
                            <div class="activity-actions">
                                <?php if ($activity['file_path']): ?>
                                    <a href="../download.php?file=<?php echo $activity['file_path']; ?>&type=activity" 
                                       class="btn btn-small" 
                                       title="Descargar recursos">
                                        📥 Recursos
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($activity['activity_type'] === 'quiz'): ?>
                                    <a href="edit_quiz.php?activity_id=<?php echo $activity['id']; ?>" 
                                       class="btn btn-small btn-warning">
                                        ❓ Gestionar Preguntas
                                    </a>
                                <?php endif; ?>
                                
                                <a href="activity_submissions.php?activity_id=<?php echo $activity['id']; ?>" 
                                   class="btn btn-small btn-primary">
                                    📨 Ver Entregas
                                </a>
                                
                                <a href="?delete_activity=<?php echo $activity['id']; ?>" 
                                   class="btn btn-small btn-danger"
                                   onclick="return confirm('¿Está seguro de eliminar esta actividad?\n\nSe eliminarán todas las <?php echo $activity['total_submissions']; ?> entregas asociadas.\n\nEsta acción no se puede deshacer.')">
                                    🗑️ Eliminar
                                </a>
                                
                                <button class="btn btn-small btn-info" 
                                        onclick="editActivity(<?php echo $activity['id']; ?>)">
                                    ✏️ Editar
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📝</div>
                        <h3>No hay actividades creadas</h3>
                        <p>Comienza creando tu primera actividad para que los estudiantes puedan entregar sus trabajos.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .stats-container {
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
    
    .stat-card:nth-child(2) {
        background: linear-gradient(135deg, #6f42c1, #e83e8c);
    }
    
    .stat-card:nth-child(3) {
        background: linear-gradient(135deg, #ffc107, #e0a800);
    }
    
    .stat-card:nth-child(4) {
        background: linear-gradient(135deg, #28a745, #20c997);
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    
    .stat-label {
        font-size: 1rem;
        font-weight: 500;
        margin-bottom: 0.3rem;
    }
    
    .stat-subtext {
        font-size: 0.8rem;
        opacity: 0.9;
    }
    
    .activity-type-badge {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
        margin-left: 10px;
    }
    
    .activity-type-badge.quiz {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }
    
    .activity-type-badge.file_submission {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }
    
    .activity-title {
        display: flex;
        align-items: center;
        flex: 1;
    }
    
    .btn-warning {
        background: linear-gradient(135deg, #ffc107, #e0a800);
        color: black;
    }
    
    .create-activity-section {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 8px;
        margin-bottom: 2rem;
        border: 1px solid #e9ecef;
    }
    
    .create-activity-section h3 {
        margin-bottom: 1rem;
        color: #0056a6;
        border-bottom: 2px solid #0056a6;
        padding-bottom: 0.5rem;
    }
    
    .form-help {
        display: block;
        margin-top: 0.3rem;
        font-size: 0.8rem;
        color: #666;
    }
    
    .btn-success {
        background: linear-gradient(135deg, #28a745, #20c997);
    }
    
    .activity-item {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        transition: all 0.3s;
    }
    
    .activity-item:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    
    .activity-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 0.8rem;
    }
    
    .activity-header h4 {
        margin: 0;
        color: #0056a6;
        flex: 1;
    }
    
    .activity-date {
        background: #0056a6;
        color: white;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .activity-meta {
        display: flex;
        gap: 15px;
        margin: 0.8rem 0;
        flex-wrap: wrap;
    }
    
    .activity-meta small {
        color: #666;
    }
    
    .activity-stats {
        margin-top: 1rem;
    }
    
    .progress-container {
        margin-bottom: 0.8rem;
    }
    
    .progress-label {
        display: flex;
        justify-content: space-between;
        font-size: 0.85rem;
        color: #666;
        margin-bottom: 5px;
    }
    
    .progress-bar {
        width: 100%;
        height: 8px;
        background: #e9ecef;
        border-radius: 4px;
        overflow: hidden;
    }
    
    .progress-fill {
        height: 100%;
        background: linear-gradient(135deg, #0056a6, #0077cc);
        border-radius: 4px;
        transition: width 0.3s ease;
    }
    
    .submission-stats {
        display: flex;
        gap: 12px;
        font-size: 0.85rem;
        flex-wrap: wrap;
        align-items: center;
    }
    
    .stat-badge {
        padding: 4px 10px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.8rem;
        white-space: nowrap;
    }
    
    .stat-total {
        background: #6f42c1;
        color: white;
    }
    
    .stat-pending {
        background: #ffc107;
        color: black;
    }
    
    .stat-reviewed {
        background: #28a745;
        color: white;
    }
    
    .activity-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e9ecef;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #0056a6, #0077cc);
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
    
    @media (max-width: 768px) {
        .activity-header {
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .activity-date {
            align-self: flex-start;
        }
        
        .activity-actions {
            flex-direction: column;
        }
        
        .stats-container {
            grid-template-columns: 1fr;
        }
        
        .submission-stats {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }
        
        .stat-badge {
            width: fit-content;
        }
    }
    </style>

    <script>
    // Mostrar/ocultar sección de archivo según tipo de actividad
    document.getElementById('activityType').addEventListener('change', function() {
        const fileSection = document.getElementById('fileUploadSection');
        if (this.value === 'quiz') {
            fileSection.style.display = 'none';
        } else {
            fileSection.style.display = 'block';
        }
    });

    // Inicializar estado
    document.addEventListener('DOMContentLoaded', function() {
        const activityType = document.getElementById('activityType');
        const fileSection = document.getElementById('fileUploadSection');
        if (activityType.value === 'quiz') {
            fileSection.style.display = 'none';
        }
    });

    function editActivity(activityId) {
        alert('Funcionalidad de edición en desarrollo para la actividad ID: ' + activityId);
    }

    // Validar fecha de entrega
    document.querySelector('input[name="due_date"]').addEventListener('change', function() {
        const selectedDate = new Date(this.value);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (selectedDate < today) {
            alert('⚠️ La fecha de entrega no puede ser anterior a hoy.');
            this.value = '';
        }
    });
    </script>
</body>
</html>