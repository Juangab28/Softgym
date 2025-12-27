<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('teacher')) {
    header("Location: ../access_denied.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Obtener estadísticas para reportes
$stats = [];

// Total de actividades
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activities WHERE created_by = ?");
$stmt->execute([$teacher_id]);
$stats['total_activities'] = $stmt->fetch()['total'];

// Total de entregas
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activity_submissions asub 
                       JOIN activities a ON asub.activity_id = a.id 
                       WHERE a.created_by = ?");
$stmt->execute([$teacher_id]);
$stats['total_submissions'] = $stmt->fetch()['total'];

// Entregas pendientes
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activity_submissions asub 
                       JOIN activities a ON asub.activity_id = a.id 
                       WHERE a.created_by = ? AND asub.status = 'pending'");
$stmt->execute([$teacher_id]);
$stats['pending_submissions'] = $stmt->fetch()['total'];

// Total de estudiantes
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student' AND status = 'active'");
$stats['total_students'] = $stmt->fetch()['total'];

// Calcular tasa de entrega
$tasa_entrega = 0;
if ($stats['total_activities'] > 0 && $stats['total_students'] > 0) {
    $max_possible_submissions = $stats['total_activities'] * $stats['total_students'];
    if ($max_possible_submissions > 0) {
        $tasa_entrega = round(($stats['total_submissions'] / $max_possible_submissions) * 100, 1);
    }
}

// Actividades más populares
$stmt = $pdo->prepare("SELECT a.title, COUNT(asub.id) as submissions 
                       FROM activities a 
                       LEFT JOIN activity_submissions asub ON a.id = asub.activity_id 
                       WHERE a.created_by = ? 
                       GROUP BY a.id 
                       ORDER BY submissions DESC 
                       LIMIT 5");
$stmt->execute([$teacher_id]);
$popular_activities = $stmt->fetchAll();

// Estadísticas del mes actual
$current_month = date('Y-m');
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activities WHERE created_by = ? AND DATE_FORMAT(created_at, '%Y-%m') = ?");
$stmt->execute([$teacher_id, $current_month]);
$monthly_activities = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activity_submissions asub 
                       JOIN activities a ON asub.activity_id = a.id 
                       WHERE a.created_by = ? AND DATE_FORMAT(asub.submitted_at, '%Y-%m') = ?");
$stmt->execute([$teacher_id, $current_month]);
$monthly_submissions = $stmt->fetch()['total'];

// Calcular tasa de participación mensual
$monthly_participation = 0;
if ($monthly_activities > 0 && $stats['total_students'] > 0) {
    $max_monthly_submissions = $monthly_activities * $stats['total_students'];
    if ($max_monthly_submissions > 0) {
        $monthly_participation = round(($monthly_submissions / $max_monthly_submissions) * 100, 1);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2><i>📊</i> Reportes del Docente</h2>
                
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_activities']; ?></div>
                        <div class="stat-label">Actividades Creadas</div>
                        <div class="stat-subtext">Total general</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_submissions']; ?></div>
                        <div class="stat-label">Total Entregas</div>
                        <div class="stat-subtext">Recibidas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['pending_submissions']; ?></div>
                        <div class="stat-label">Entregas Pendientes</div>
                        <div class="stat-subtext">Por revisar</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $tasa_entrega; ?>%</div>
                        <div class="stat-label">Tasa de Entrega</div>
                        <div class="stat-subtext">General</div>
                    </div>
                </div>

                <div class="reports-grid">
                    <!-- Actividades más populares -->
                    <div class="report-card">
                        <h3>📈 Actividades Más Populares</h3>
                        <div class="popular-activities">
                            <?php if (count($popular_activities) > 0): ?>
                                <?php foreach($popular_activities as $activity): 
                                    $percentage = $stats['total_students'] > 0 ? min(100, ($activity['submissions'] / $stats['total_students']) * 100) : 0;
                                ?>
                                <div class="popular-item">
                                    <h4><?php echo htmlspecialchars($activity['title']); ?></h4>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <div class="progress-info">
                                        <span><?php echo $activity['submissions']; ?> entregas</span>
                                        <span><?php echo round($percentage, 1); ?>% participación</span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="no-data">No hay actividades con entregas aún.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Resumen mensual -->
                    <div class="report-card">
                        <h3>📅 Resumen del Mes Actual</h3>
                        <div class="monthly-summary">
                            <div class="summary-item">
                                <span>Actividades creadas:</span>
                                <strong><?php echo $monthly_activities; ?></strong>
                            </div>
                            <div class="summary-item">
                                <span>Entregas recibidas:</span>
                                <strong><?php echo $monthly_submissions; ?></strong>
                            </div>
                            <div class="summary-item">
                                <span>Tasa de participación:</span>
                                <strong><?php echo $monthly_participation; ?>%</strong>
                            </div>
                            <div class="summary-item">
                                <span>Estudiantes activos:</span>
                                <strong><?php echo $stats['total_students']; ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="export-actions" style="margin-top: 2rem; text-align: center;">
                    <button class="btn" onclick="exportReport('pdf')">📄 Exportar a PDF</button>
                    <button class="btn" onclick="printReport()">🖨️ Imprimir Reporte</button>
                    <button class="btn" onclick="generateDetailedReport()">📋 Reporte Detallado</button>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .stat-subtext {
        font-size: 0.8rem;
        opacity: 0.8;
        margin-top: 0.3rem;
    }
    
    .popular-activities {
        margin-top: 1rem;
    }
    
    .popular-item {
        margin-bottom: 1rem;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 8px;
        border-left: 4px solid #0056a6;
    }
    
    .progress-bar {
        width: 100%;
        height: 10px;
        background: #e9ecef;
        border-radius: 5px;
        margin: 8px 0;
        overflow: hidden;
    }
    
    .progress-fill {
        height: 100%;
        background: linear-gradient(135deg, #0056a6, #0077cc);
        border-radius: 5px;
        transition: width 0.3s ease;
    }
    
    .progress-info {
        display: flex;
        justify-content: space-between;
        font-size: 0.85rem;
        color: #666;
    }
    
    .summary-item {
        display: flex;
        justify-content: space-between;
        padding: 0.8rem 0;
        border-bottom: 1px solid #dee2e6;
    }
    
    .summary-item:last-child {
        border-bottom: none;
    }
    
    .summary-item span {
        font-weight: 500;
    }
    
    .summary-item strong {
        color: #0056a6;
        font-size: 1.1rem;
    }
    
    .no-data {
        text-align: center;
        color: #666;
        font-style: italic;
        padding: 2rem;
    }
    
    .export-actions {
        display: flex;
        gap: 15px;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .reports-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 25px;
        margin-top: 2rem;
    }
    
    .report-card {
        background: white;
        border-radius: 10px;
        padding: 1.5rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        border: 1px solid #e9ecef;
    }
    
    @media (max-width: 768px) {
        .reports-grid {
            grid-template-columns: 1fr;
        }
        
        .export-actions {
            flex-direction: column;
            align-items: center;
        }
    }
    </style>

    <script>
    function exportReport(format) {
        alert('Exportando reporte docente en formato ' + format.toUpperCase() + '...');
        // Aquí iría la lógica real de exportación
    }

    function printReport() {
        window.print();
    }

    function generateDetailedReport() {
        alert('Generando reporte detallado...');
        // Aquí iría la lógica para generar un reporte más detallado
    }
    </script>
</body>
</html>