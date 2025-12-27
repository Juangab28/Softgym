<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';
redirectIfNotLoggedIn();
if (!hasPermission('student')) {
    header("Location: ../access_denied.php");
    exit();
}

// Verificar y crear las columnas si no existen
try {
    $check_columns = $pdo->query("SHOW COLUMNS FROM activity_submissions LIKE 'grade'");
    if ($check_columns->rowCount() == 0) {
        // Agregar las columnas faltantes
        $pdo->exec("ALTER TABLE activity_submissions 
                   ADD COLUMN grade INT NULL AFTER status,
                   ADD COLUMN feedback TEXT NULL AFTER grade,
                   ADD COLUMN reviewed_at TIMESTAMP NULL AFTER feedback");
    }
} catch (PDOException $e) {
    // Si hay error, mostrar mensaje informativo
    $error = "Error en la estructura de la base de datos: " . $e->getMessage();
}

$student_id = $_SESSION['user_id'];

// Obtener todas las actividades disponibles (consulta simplificada)
$stmt = $pdo->prepare("SELECT a.* FROM activities a ORDER BY a.due_date ASC");
$stmt->execute();
$activities = $pdo->query("SELECT a.* FROM activities a ORDER BY a.due_date ASC")->fetchAll();

// Para cada actividad, obtener información de entrega y calificación
foreach ($activities as &$activity) {
    // Verificar si hay entrega
    $stmt = $pdo->prepare("SELECT COUNT(*) as submitted FROM activity_submissions 
                          WHERE activity_id = ? AND student_id = ?");
    $stmt->execute([$activity['id'], $student_id]);
    $submission_check = $stmt->fetch();
    $activity['submitted'] = $submission_check['submitted'] > 0;
    
    // Obtener detalles de la entrega si existe
    if ($activity['submitted']) {
        $stmt = $pdo->prepare("SELECT id, grade, feedback, status, file_path FROM activity_submissions 
                              WHERE activity_id = ? AND student_id = ?");
        $stmt->execute([$activity['id'], $student_id]);
        $submission_info = $stmt->fetch();
        
        if ($submission_info) {
            $activity['grade'] = $submission_info['grade'];
            $activity['feedback'] = $submission_info['feedback'];
            $activity['submission_status'] = $submission_info['status'];
            $activity['submission_id'] = $submission_info['id'];
            $activity['file_path'] = $submission_info['file_path'];
        }
    } else {
        $activity['grade'] = null;
        $activity['feedback'] = null;
        $activity['submission_status'] = null;
        $activity['submission_id'] = null;
        $activity['file_path'] = null;
    }
}
unset($activity); // Romper la referencia

// ... el resto del código se mantiene igual ...

// Procesar entrega de actividad
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_activity'])) {
    $activity_id = $_POST['activity_id'];
    $activity_type = $_POST['activity_type'];
    
    if ($activity_type === 'file_submission') {
        // ENTREGA DE ARCHIVO
        if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] == 0) {
            $uploadResult = uploadFile($_FILES['submission_file'], 'submissions');
            
            if ($uploadResult['success']) {
                try {
                    // Verificar si ya existe una entrega
                    $stmt = $pdo->prepare("SELECT id FROM activity_submissions WHERE activity_id = ? AND student_id = ?");
                    $stmt->execute([$activity_id, $student_id]);
                    $existing_submission = $stmt->fetch();
                    
                    if ($existing_submission) {
                        // Actualizar entrega existente
                        $stmt = $pdo->prepare("UPDATE activity_submissions SET file_path = ?, submitted_at = NOW(), status = 'pending' WHERE id = ?");
                        $stmt->execute([$uploadResult['file_path'], $existing_submission['id']]);
                    } else {
                        // Crear nueva entrega
                        $stmt = $pdo->prepare("INSERT INTO activity_submissions (activity_id, student_id, file_path, status) VALUES (?, ?, ?, 'pending')");
                        $stmt->execute([$activity_id, $student_id, $uploadResult['file_path']]);
                    }
                    
                    $success = "Archivo entregado correctamente";
                    // Recargar la página para actualizar los datos
                    header("Location: activities.php");
                    exit();
                } catch(PDOException $e) {
                    $error = "Error al guardar la entrega: " . $e->getMessage();
                }
            } else {
                $error = $uploadResult['message'];
            }
        } else {
            $error = "Debes seleccionar un archivo para entregar";
        }
    } elseif ($activity_type === 'quiz') {
        // ENTREGA DE CUESTIONARIO
        header("Location: take_quiz.php?activity_id=" . $activity_id);
        exit();
    }
}

// Ver actividad específica para entregar
$submit_activity = isset($_GET['submit']) ? $_GET['submit'] : null;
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
                <h2><i>📝</i> Actividades Académicas</h2>
                <p>Aquí puedes encontrar todas las actividades asignadas por tus profesores.</p>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- MODAL PARA ENTREGA DE ARCHIVO -->
                <?php if ($submit_activity): 
                    $stmt = $pdo->prepare("SELECT * FROM activities WHERE id = ?");
                    $stmt->execute([$submit_activity]);
                    $activity_to_submit = $stmt->fetch();
                    
                    if ($activity_to_submit && $activity_to_submit['activity_type'] === 'file_submission'):
                ?>
                <div id="submissionModal" class="modal" style="display: block;">
                    <div class="modal-content">
                        <span class="close" onclick="closeModal()">&times;</span>
                        <h3><i>📤</i> Entregar Actividad</h3>
                        
                        <div class="activity-info-modal">
                            <h4><?php echo htmlspecialchars($activity_to_submit['title']); ?></h4>
                            <p><?php echo htmlspecialchars($activity_to_submit['description']); ?></p>
                            <div class="activity-meta">
                                <small><strong>📅 Fecha de entrega:</strong> <?php echo date('d/m/Y', strtotime($activity_to_submit['due_date'])); ?></small>
                                <?php if ($activity_to_submit['file_path']): ?>
                                    <small><strong>📎 Recursos:</strong> 
                                        <a href="../download.php?file=<?php echo $activity_to_submit['file_path']; ?>&type=activity" target="_blank">
                                            <?php echo basename($activity_to_submit['file_path']); ?>
                                        </a>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="activity_id" value="<?php echo $activity_to_submit['id']; ?>">
                            <input type="hidden" name="activity_type" value="file_submission">
                            
                            <div class="form-group">
                                <label>Selecciona tu archivo:</label>
                                <input type="file" name="submission_file" class="form-control" required 
                                       accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip,.rar,.jpg,.jpeg,.png">
                                <small class="form-help">Formatos permitidos: PDF, Word, PowerPoint, imágenes, ZIP, RAR</small>
                            </div>
                            
                            <div class="form-actions">
                                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancelar</button>
                                <button type="submit" name="submit_activity" class="btn btn-success">📤 Entregar Archivo</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; endif; ?>

                <!-- LISTA DE ACTIVIDADES -->
                <div class="activities-stats">
                    <?php
                    $total_activities = count($activities);
                    $submitted_count = count(array_filter($activities, function($a) { return $a['submitted']; }));
                    $pending_count = $total_activities - $submitted_count;
                    $graded_count = count(array_filter($activities, function($a) { return $a['grade'] !== null; }));
                    ?>
                    <div class="stat-card" style="background: linear-gradient(135deg, #0056a6, #0077cc);">
                        <div class="stat-number"><?php echo $total_activities; ?></div>
                        <div class="stat-label">Total Actividades</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #28a745, #20c997);">
                        <div class="stat-number"><?php echo $submitted_count; ?></div>
                        <div class="stat-label">Entregadas</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #ffc107, #e0a800);">
                        <div class="stat-number"><?php echo $pending_count; ?></div>
                        <div class="stat-label">Pendientes</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #17a2b8, #138496);">
                        <div class="stat-number"><?php echo $graded_count; ?></div>
                        <div class="stat-label">Calificadas</div>
                    </div>
                </div>
                
                <div class="activities-list">
                    <?php if (count($activities) > 0): ?>
                        <?php foreach($activities as $activity): 
                            $due_date = strtotime($activity['due_date']);
                            $today = time();
                            $days_left = floor(($due_date - $today) / (60 * 60 * 24));
                            $is_overdue = $due_date < $today;
                            $activity_type_icon = $activity['activity_type'] === 'quiz' ? '📝' : '📎';
                            $activity_type_label = $activity['activity_type'] === 'quiz' ? 'Cuestionario' : 'Entrega de Archivo';
                        ?>
                        <div class="activity-item <?php echo $is_overdue ? 'overdue' : ''; ?>">
                            <div class="activity-info">
                                <div class="activity-header">
                                    <div class="activity-title">
                                        <h4><?php echo htmlspecialchars($activity['title']); ?></h4>
                                        <span class="activity-type-badge <?php echo $activity['activity_type']; ?>">
                                            <?php echo $activity_type_icon; ?> <?php echo $activity_type_label; ?>
                                        </span>
                                    </div>
                                    <span class="due-date-badge <?php echo $is_overdue ? 'overdue' : ($days_left <= 3 ? 'urgent' : 'normal'); ?>">
                                        <?php 
                                        if ($is_overdue) {
                                            echo '⏰ Vencida';
                                        } elseif ($days_left == 0) {
                                            echo '⏰ Hoy';
                                        } elseif ($days_left == 1) {
                                            echo '⏰ Mañana';
                                        } else {
                                            echo '⏰ ' . $days_left . ' días';
                                        }
                                        ?>
                                    </span>
                                </div>
                                <p><?php echo htmlspecialchars($activity['description']); ?></p>
                                <div class="activity-meta">
                                    <small><strong>📅 Entrega:</strong> <?php echo date('d/m/Y', $due_date); ?></small>
                                    <?php if ($activity['file_path']): ?>
                                        <small><strong>📎 Recursos:</strong> 
                                            <a href="../download.php?file=<?php echo $activity['file_path']; ?>&type=activity" target="_blank">
                                                <?php echo basename($activity['file_path']); ?>
                                            </a>
                                        </small>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-status">
                                    <span class="status <?php echo $activity['submitted'] ? 'submitted' : 'pending'; ?>">
                                        <?php if ($activity['submitted']): ?>
                                            <?php if ($activity['grade'] !== null): ?>
                                                ✅ Calificado: <?php echo $activity['grade']; ?>/100
                                            <?php elseif ($activity['submission_status'] == 'reviewed'): ?>
                                                ✅ Revisado
                                            <?php else: ?>
                                                📤 Entregado - En revisión
                                            <?php endif; ?>
                                        <?php else: ?>
                                            ⏳ Pendiente
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($activity['submitted'] && $activity['grade'] !== null && $activity['feedback']): ?>
                                        <div class="feedback-preview">
                                            <small><strong>📝 Comentario:</strong> 
                                                <?php echo strlen($activity['feedback']) > 50 ? substr($activity['feedback'], 0, 50) . '...' : $activity['feedback']; ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="activity-actions">
                                <?php if (!$activity['submitted']): ?>
                                    <?php if ($activity['activity_type'] === 'file_submission'): ?>
                                        <a href="?submit=<?php echo $activity['id']; ?>" class="btn btn-small btn-primary">
                                            📤 Entregar Archivo
                                        </a>
                                    <?php else: ?>
                                        <a href="take_quiz.php?activity_id=<?php echo $activity['id']; ?>" class="btn btn-small btn-warning">
                                            📝 Resolver Cuestionario
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if ($activity['submission_id']): ?>
                                        <a href="view_submission.php?submission_id=<?php echo $activity['submission_id']; ?>" class="btn btn-small btn-info">
                                            👁️ Ver Mi Entrega
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($activity['activity_type'] === 'quiz'): ?>
                                        <?php if ($activity['submission_id']): ?>
                                        <a href="quiz_results.php?submission_id=<?php echo $activity['submission_id']; ?>" class="btn btn-small btn-secondary">
                                            📊 Ver Resultados
                                        </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">📝</div>
                            <h3>No hay actividades disponibles</h3>
                            <p>No hay actividades asignadas en este momento.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .activities-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin: 1rem 0 2rem 0;
    }
    
    .stat-card {
        color: white;
        padding: 1.5rem;
        border-radius: 8px;
        text-align: center;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .stat-card:nth-child(1) {
        background: linear-gradient(135deg, #0056a6, #0077cc);
    }
    
    .stat-card:nth-child(2) {
        background: linear-gradient(135deg, #28a745, #20c997);
    }
    
    .stat-card:nth-child(3) {
        background: linear-gradient(135deg, #ffc107, #e0a800);
    }
    
    .stat-card:nth-child(4) {
        background: linear-gradient(135deg, #17a2b8, #138496);
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    
    .stat-label {
        font-size: 1rem;
        font-weight: 500;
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
    
    .activity-status {
        margin-top: 0.5rem;
    }
    
    .status.submitted {
        color: #28a745;
        font-weight: 600;
        background: #d4edda;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
    }
    
    .status.pending {
        color: #856404;
        font-weight: 600;
        background: #fff3cd;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
    }
    
    .activity-info-modal {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 6px;
        margin-bottom: 1.5rem;
        border: 1px solid #e9ecef;
    }
    
    .form-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 1.5rem;
    }
    
    .due-date-badge {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .due-date-badge.normal {
        background: #e3f2fd;
        color: #1976d2;
    }
    
    .due-date-badge.urgent {
        background: #fff3e0;
        color: #f57c00;
    }
    
    .due-date-badge.overdue {
        background: #ffebee;
        color: #d32f2f;
    }
    
    .activity-item.overdue {
        border-left: 4px solid #d32f2f;
    }
    
    .feedback-preview {
        margin-top: 0.5rem;
        padding: 0.5rem;
        background: #e7f3ff;
        border-radius: 4px;
        border-left: 3px solid #007bff;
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
        padding: 20px;
        border-radius: 8px;
        width: 90%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
    }
    
    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }
    
    .close:hover {
        color: black;
    }
    
    @media (max-width: 768px) {
        .activities-stats {
            grid-template-columns: 1fr;
        }
        
        .activity-header {
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .form-actions {
            flex-direction: column;
        }
        
        .activity-actions {
            flex-direction: column;
        }
    }
    </style>

    <script>
    function closeModal() {
        window.location.href = 'activities.php';
    }
    
    // Cerrar modal con ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
    </script>
</body>
</html>