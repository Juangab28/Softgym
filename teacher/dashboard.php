<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('teacher')) {
    header("Location: ../access_denied.php");
    exit();
}

// Obtener estadísticas del profesor
$teacher_id = $_SESSION['user_id'];
$stats = [];

// Total de materiales del profesor
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM materials WHERE uploaded_by = ?");
$stmt->execute([$teacher_id]);
$stats['total_materials'] = $stmt->fetch()['total'];

// Total de actividades creadas
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activities WHERE created_by = ?");
$stmt->execute([$teacher_id]);
$stats['total_activities'] = $stmt->fetch()['total'];

// Total de entregas pendientes
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activity_submissions asub 
                       JOIN activities a ON asub.activity_id = a.id 
                       WHERE a.created_by = ? AND asub.status = 'pending'");
$stmt->execute([$teacher_id]);
$stats['pending_submissions'] = $stmt->fetch()['total'];

// Total de estudiantes activos en el sistema
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student' AND status = 'active'");
$stats['total_students'] = $stmt->fetch()['total'];

// Total de entregas recibidas
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activity_submissions asub 
                       JOIN activities a ON asub.activity_id = a.id 
                       WHERE a.created_by = ?");
$stmt->execute([$teacher_id]);
$stats['total_submissions'] = $stmt->fetch()['total'];

// Actividades recientes con información de entregas
$stmt = $pdo->prepare("SELECT a.*, 
                       COUNT(asub.id) as total_submissions,
                       COUNT(CASE WHEN asub.status = 'pending' THEN 1 END) as pending_submissions
                       FROM activities a 
                       LEFT JOIN activity_submissions asub ON a.id = asub.activity_id
                       WHERE a.created_by = ? 
                       GROUP BY a.id
                       ORDER BY a.created_at DESC 
                       LIMIT 5");
$stmt->execute([$teacher_id]);
$recent_activities = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Profesor - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="welcome-banner">
                <h1>Bienvenido, Profesor <?php echo $_SESSION['full_name']; ?></h1>
                <p>Panel de Docente - Universidad Andina del Cusco</p>
                <div class="teacher-quick-stats">
                    <span class="quick-stat">📚 <?php echo $stats['total_materials']; ?> Materiales</span>
                    <span class="quick-stat">📝 <?php echo $stats['total_activities']; ?> Actividades</span>
                    <span class="quick-stat">📥 <?php echo $stats['total_submissions']; ?> Entregas</span>
                </div>
            </div>
            
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_materials']; ?></div>
                    <div class="stat-label">Materiales Subidos</div>
                    <div class="stat-subtext">Recursos educativos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_activities']; ?></div>
                    <div class="stat-label">Actividades Creadas</div>
                    <div class="stat-subtext">Tareas y evaluaciones</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['pending_submissions']; ?></div>
                    <div class="stat-label">Entregas Pendientes</div>
                    <div class="stat-subtext">Por revisar</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_students']; ?></div>
                    <div class="stat-label">Estudiantes Activos</div>
                    <div class="stat-subtext">En el sistema</div>
                </div>
            </div>
            
            <div class="dashboard-grid">
                <div class="dashboard-card" onclick="location.href='materials.php'">
                    <div class="card-icon">📁</div>
                    <h3>Gestión de Materiales</h3>
                    <p>Subir y gestionar materiales educativos</p>
                    <div class="card-stats">
                        <span class="card-stat"><?php echo $stats['total_materials']; ?> materiales</span>
                        <span class="card-stat">Subir nuevos</span>
                    </div>
                </div>
                <div class="dashboard-card" onclick="location.href='activities.php'">
                    <div class="card-icon">📝</div>
                    <h3>Actividades</h3>
                    <p>Crear y revisar actividades</p>
                    <div class="card-stats">
                        <span class="card-stat"><?php echo $stats['total_activities']; ?> actividades</span>
                        <span class="card-stat"><?php echo $stats['pending_submissions']; ?> pendientes</span>
                    </div>
                </div>
                <div class="dashboard-card" onclick="location.href='classroom.php'">
                    <div class="card-icon">🏫</div>
                    <h3>Aula Virtual</h3>
                    <p>Gestionar grupos y estudiantes</p>
                    <div class="card-stats">
                        <span class="card-stat"><?php echo $stats['total_students']; ?> estudiantes</span>
                        <span class="card-stat">Ver progreso</span>
                    </div>
                </div>
                <div class="dashboard-card" onclick="location.href='reports.php'">
                    <div class="card-icon">📊</div>
                    <h3>Reportes</h3>
                    <p>Ver reportes de progreso</p>
                    <div class="card-stats">
                        <span class="card-stat">Estadísticas</span>
                        <span class="card-stat">Análisis</span>
                    </div>
                </div>
            </div>

            <!-- Actividades Recientes -->
            <div class="card">
                <h2><i>🕒</i> Actividades Recientes</h2>
                <div class="activities-list">
                    <?php if (count($recent_activities) > 0): ?>
                        <?php foreach($recent_activities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-info">
                                <h4><?php echo htmlspecialchars($activity['title']); ?></h4>
                                <p><?php echo htmlspecialchars($activity['description']); ?></p>
                                <div class="activity-meta">
                                    <small><strong>Creado:</strong> <?php echo date('d/m/Y H:i', strtotime($activity['created_at'])); ?></small>
                                    <small><strong>Entrega:</strong> <?php echo date('d/m/Y', strtotime($activity['due_date'])); ?></small>
                                </div>
                                <div class="activity-stats">
                                    <span class="submission-count"><?php echo $activity['total_submissions']; ?> entregas</span>
                                    <?php if ($activity['pending_submissions'] > 0): ?>
                                        <span class="pending-count"><?php echo $activity['pending_submissions']; ?> pendientes</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="activity-actions">
                                <a href="activities.php?view=<?php echo $activity['id']; ?>" class="btn btn-small">Ver Entregas</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>📝 No hay actividades creadas aún.</p>
                            <a href="activities.php" class="btn">Crear Primera Actividad</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .teacher-quick-stats {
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
    
    .activity-meta {
        display: flex;
        gap: 15px;
        margin-top: 0.5rem;
    }
    
    .activity-stats {
        display: flex;
        gap: 10px;
        margin-top: 0.5rem;
    }
    
    .submission-count {
        background: #28a745;
        color: white;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 0.8rem;
    }
    
    .pending-count {
        background: #ffc107;
        color: black;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 0.8rem;
    }
    
    .empty-state {
        text-align: center;
        padding: 2rem;
        color: #666;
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
        .teacher-quick-stats {
            flex-direction: column;
            align-items: center;
        }
        
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
        
        .activity-meta {
            flex-direction: column;
            gap: 5px;
        }
    }
    </style>
</body>
</html>