<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('student')) {
    header("Location: ../access_denied.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Obtener estadísticas del estudiante
$stats = [];

// Total de actividades asignadas
$stmt = $pdo->query("SELECT COUNT(*) as total FROM activities");
$stats['total_activities'] = $stmt->fetch()['total'];

// Entregas realizadas
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activity_submissions WHERE student_id = ?");
$stmt->execute([$student_id]);
$stats['submissions_done'] = $stmt->fetch()['total'];

// Actividades pendientes
$stats['pending_activities'] = $stats['total_activities'] - $stats['submissions_done'];

// Materiales disponibles
$stmt = $pdo->query("SELECT COUNT(*) as total FROM materials");
$stats['total_materials'] = $stmt->fetch()['total'];

// Actividades recientes con información del tipo
$stmt = $pdo->prepare("SELECT a.*, 
                       (SELECT COUNT(*) FROM activity_submissions asub 
                        WHERE asub.activity_id = a.id AND asub.student_id = ?) as submitted
                       FROM activities a 
                       ORDER BY a.due_date ASC 
                       LIMIT 5");
$stmt->execute([$student_id]);
$recent_activities = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Estudiante - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="welcome-banner">
                <h1>Bienvenido, <?php echo $_SESSION['full_name']; ?></h1>
                <p>Panel de Estudiante - Universidad Andina del Cusco</p>
                <div class="student-quick-stats">
                    <span class="quick-stat">📚 <?php echo $stats['total_materials']; ?> Materiales</span>
                    <span class="quick-stat">📝 <?php echo $stats['total_activities']; ?> Actividades</span>
                    <span class="quick-stat">✅ <?php echo $stats['submissions_done']; ?> Entregadas</span>
                    <span class="quick-stat">⏳ <?php echo $stats['pending_activities']; ?> Pendientes</span>
                </div>
            </div>
            
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_activities']; ?></div>
                    <div class="stat-label">Actividades Totales</div>
                    <div class="stat-subtext">Asignadas por profesores</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['submissions_done']; ?></div>
                    <div class="stat-label">Entregas Realizadas</div>
                    <div class="stat-subtext">Completadas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['pending_activities']; ?></div>
                    <div class="stat-label">Pendientes</div>
                    <div class="stat-subtext">Por entregar</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_materials']; ?></div>
                    <div class="stat-label">Materiales</div>
                    <div class="stat-subtext">Disponibles</div>
                </div>
            </div>
            
            <div class="dashboard-grid">
                <div class="dashboard-card" onclick="location.href='materials.php'">
                    <div class="card-icon">📁</div>
                    <h3>Materiales Educativos</h3>
                    <p>Accede a todos los materiales de estudio</p>
                    <div class="card-stats">
                        <span class="card-stat"><?php echo $stats['total_materials']; ?> disponibles</span>
                        <span class="card-stat">Ver todos</span>
                    </div>
                </div>
                <div class="dashboard-card" onclick="location.href='activities.php'">
                    <div class="card-icon">📝</div>
                    <h3>Actividades</h3>
                    <p>Revisa y entrega tus actividades</p>
                    <div class="card-stats">
                        <span class="card-stat"><?php echo $stats['pending_activities']; ?> pendientes</span>
                        <span class="card-stat">Entregar</span>
                    </div>
                </div>
                <div class="dashboard-card" onclick="showProgressModal()">
                    <div class="card-icon">📊</div>
                    <h3>Mi Progreso</h3>
                    <p>Revisa tu avance académico</p>
                    <div class="card-stats">
                        <span class="card-stat"><?php echo $stats['submissions_done']; ?> entregas</span>
                        <span class="card-stat">Ver progreso</span>
                    </div>
                </div>
                <div class="dashboard-card" onclick="showAchievements()">
                    <div class="card-icon">🏆</div>
                    <h3>Logros</h3>
                    <p>Ver tus logros y certificaciones</p>
                    <div class="card-stats">
                        <span class="card-stat">Progreso</span>
                        <span class="card-stat">Ver logros</span>
                    </div>
                </div>
            </div>

            <!-- Próximas Actividades -->
            <div class="card">
                <h2><i>📅</i> Próximas Actividades</h2>
                <div class="activities-list">
                    <?php if (count($recent_activities) > 0): ?>
                        <?php foreach($recent_activities as $activity): 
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
                                    <small><strong>🎯 Estado:</strong> 
                                        <span class="status <?php echo $activity['submitted'] ? 'submitted' : 'pending'; ?>">
                                            <?php echo $activity['submitted'] ? '✅ Entregado' : '⏳ Pendiente'; ?>
                                        </span>
                                    </small>
                                </div>
                            </div>
                            <div class="activity-actions">
                                <?php if (!$activity['submitted']): ?>
                                    <?php if ($activity['activity_type'] === 'file_submission'): ?>
                                        <a href="activities.php?submit=<?php echo $activity['id']; ?>" class="btn btn-small btn-primary">
                                            📤 Entregar Archivo
                                        </a>
                                    <?php else: ?>
                                        <a href="take_quiz.php?activity_id=<?php echo $activity['id']; ?>" class="btn btn-small btn-warning">
                                            📝 Resolver Cuestionario
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="btn btn-small btn-success">✅ Entregado</span>
                                    <?php if ($activity['activity_type'] === 'quiz'): ?>
                                        <?php 
                                        $stmt = $pdo->prepare("SELECT id FROM activity_submissions WHERE activity_id = ? AND student_id = ?");
                                        $stmt->execute([$activity['id'], $student_id]);
                                        $quiz_submission = $stmt->fetch();
                                        if ($quiz_submission):
                                        ?>
                                        <a href="quiz_results.php?submission_id=<?php echo $quiz_submission['id']; ?>" class="btn btn-small btn-info">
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
    
    <!-- Modal de Progreso -->
    <div id="progressModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>📊 Mi Progreso Académico</h3>
            <div class="progress-stats">
                <div class="progress-item">
                    <span class="progress-label">Actividades Completadas</span>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $stats['total_activities'] > 0 ? ($stats['submissions_done'] / $stats['total_activities'] * 100) : 0; ?>%"></div>
                    </div>
                    <span class="progress-value"><?php echo $stats['submissions_done']; ?>/<?php echo $stats['total_activities']; ?></span>
                </div>
                <div class="progress-item">
                    <span class="progress-label">Materiales Disponibles</span>
                    <div class="material-count">
                        <span class="material-value"><?php echo $stats['total_materials']; ?></span>
                        <span class="material-label">recursos de estudio</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .student-quick-stats {
        margin-top: 1rem;
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .quick-stat {
        background: rgba(255,255,255,0.2);
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 500;
    }
    
    .stat-subtext {
        font-size: 0.8rem;
        opacity: 0.8;
        margin-top: 0.3rem;
    }
    
    .card-icon {
        font-size: 2.5rem;
        margin-bottom: 1rem;
    }
    
    .card-stats {
        display: flex;
        justify-content: space-between;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(255,255,255,0.2);
    }
    
    .card-stat {
        font-size: 0.8rem;
        opacity: 0.9;
    }
    
    .activity-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 0.5rem;
    }
    
    .activity-title {
        display: flex;
        align-items: center;
        flex: 1;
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
    
    .status.submitted {
        color: #28a745;
        font-weight: 600;
    }
    
    .status.pending {
        color: #ffc107;
        font-weight: 600;
    }
    
    .btn-warning {
        background: linear-gradient(135deg, #ffc107, #e0a800);
        color: black;
    }
    
    .progress-stats {
        margin-top: 1.5rem;
    }
    
    .progress-item {
        margin-bottom: 1.5rem;
    }
    
    .progress-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
    }
    
    .progress-bar {
        background: #e9ecef;
        border-radius: 10px;
        height: 8px;
        overflow: hidden;
        margin-bottom: 0.5rem;
    }
    
    .progress-fill {
        background: linear-gradient(90deg, #28a745, #20c997);
        height: 100%;
        border-radius: 10px;
        transition: width 0.3s ease;
    }
    
    .progress-value {
        font-size: 0.9rem;
        color: #666;
    }
    
    .material-count {
        text-align: center;
        padding: 1rem;
    }
    
    .material-value {
        font-size: 2rem;
        font-weight: bold;
        color: #0056a6;
        display: block;
    }
    
    .material-label {
        color: #666;
        font-size: 0.9rem;
    }
    
    .empty-state {
        text-align: center;
        padding: 2rem;
        color: #666;
    }
    
    .empty-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }
    
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-top: 2rem;
    }
    
    .dashboard-card {
        background: linear-gradient(135deg, #0056a6, #0077cc);
        color: white;
        border-radius: 12px;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s;
        cursor: pointer;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 4px 15px rgba(0,86,166,0.15);
    }
    
    .dashboard-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,86,166,0.25);
    }
    
    .dashboard-card:nth-child(2) {
        background: linear-gradient(135deg, #28a745, #20c997);
    }
    
    .dashboard-card:nth-child(3) {
        background: linear-gradient(135deg, #fd7e14, #e8590c);
    }
    
    .dashboard-card:nth-child(4) {
        background: linear-gradient(135deg, #6f42c1, #e83e8c);
    }
    
    @media (max-width: 768px) {
        .student-quick-stats {
            flex-direction: column;
            align-items: center;
        }
        
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
        
        .activity-header {
            flex-direction: column;
            gap: 10px;
        }
        
        .activity-title {
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
        }
        
        .activity-type-badge {
            margin-left: 0;
        }
    }
    </style>

    <script>
    function showProgressModal() {
        document.getElementById('progressModal').style.display = 'block';
    }
    
    function showAchievements() {
        alert('🚀 Función de logros en desarrollo...');
    }
    
    // Cerrar modal
    document.querySelector('.close').onclick = function() {
        document.getElementById('progressModal').style.display = 'none';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('progressModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    
    // Cerrar modal con ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            document.getElementById('progressModal').style.display = 'none';
        }
    });
    </script>
</body>
</html>