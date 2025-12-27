<?php
// Incluir archivos necesarios
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/header.php';

// Verificar permisos
redirectIfNotLoggedIn();
if (!hasPermission('admin')) {
    header("Location: ../access_denied.php");
    exit();
}

// Obtener estadísticas del gimnasio
try {
    // Total de socios
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM members");
    $total_members = $stmt->fetch()['total'];
    
    // Socios activos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM members WHERE status = 'active'");
    $active_members = $stmt->fetch()['total'];
    
    // Total de membresías activas
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM memberships WHERE status = 'active' AND end_date >= CURDATE()");
    $active_memberships = $stmt->fetch()['total'];
    
    // Pagos del mes actual
    $current_month = date('Y-m');
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?");
    $stmt->execute([$current_month]);
    $monthly_revenue = $stmt->fetch()['total'] ?? 0;
    
    // Check-ins de hoy
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM check_ins WHERE DATE(check_in_time) = ?");
    $stmt->execute([$today]);
    $today_checkins = $stmt->fetch()['total'];
    
    // Próximas membresías por vencer (7 días)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM memberships WHERE status = 'active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
    $expiring_soon = $stmt->fetch()['total'];
    
    // Clases de hoy
    $stmt = $pdo->prepare("
        SELECT c.name, cs.start_time, cs.end_time, cs.room, 
               (SELECT COUNT(*) FROM class_registrations cr WHERE cr.class_schedule_id = cs.id AND cr.registration_date = CURDATE()) as registered
        FROM class_schedule cs
        JOIN classes c ON cs.class_id = c.id
        WHERE cs.day_of_week = LOWER(DAYNAME(CURDATE())) 
        AND cs.status = 'active'
        ORDER BY cs.start_time
        LIMIT 3
    ");
    $stmt->execute();
    $today_classes = $stmt->fetchAll();
    
    // Últimos socios registrados
    $stmt = $pdo->query("SELECT * FROM members ORDER BY created_at DESC LIMIT 3");
    $recent_members = $stmt->fetchAll();
    
    // Pagos recientes
    $stmt = $pdo->query("
        SELECT p.*, m.first_name, m.last_name, m.member_code
        FROM payments p
        JOIN memberships ms ON p.membership_id = ms.id
        JOIN members m ON ms.member_id = m.id
        ORDER BY p.created_at DESC LIMIT 4
    ");
    $recent_payments = $stmt->fetchAll();
    
    // Check-ins recientes
    $stmt = $pdo->query("
        SELECT ci.*, m.first_name, m.last_name, m.member_code
        FROM check_ins ci
        JOIN members m ON ci.member_id = m.id
        ORDER BY ci.check_in_time DESC LIMIT 4
    ");
    $recent_checkins = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Error al cargar estadísticas: " . $e->getMessage();
}
?>

<div class="dashboard-container compact">
    <!-- Header compacto -->
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
            <div class="header-info">
                <span class="date-info">
                    <i class="far fa-calendar"></i> <?php echo date('d/m/Y'); ?>
                    <i class="far fa-clock"></i> <?php echo date('H:i'); ?>
                </span>
                <span class="user-info">
                    <i class="fas fa-user"></i> <?php echo $_SESSION['full_name']; ?>
                </span>
            </div>
        </div>
        
        <!-- Acciones rápidas en header -->
        <div class="header-actions">
            <a href="members.php" class="btn btn-sm btn-primary">
                <i class="fas fa-user-plus"></i> Nuevo Socio
            </a>
            <a href="payments.php" class="btn btn-sm btn-success">
                <i class="fas fa-cash-register"></i> Registrar Pago
            </a>
            <a href="checkin.php" class="btn btn-sm btn-warning">
                <i class="fas fa-sign-in-alt"></i> Check-in
            </a>
        </div>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error compact"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <!-- Estadísticas principales COMPACTAS -->
    <div class="stats-grid compact">
        <div class="stat-card compact">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <div class="stat-main">
                    <span class="stat-number"><?php echo $total_members; ?></span>
                    <span class="stat-label">Socios</span>
                </div>
                <div class="stat-sub">
                    <span class="stat-detail"><?php echo $active_members; ?> activos</span>
                </div>
            </div>
        </div>
        
        <div class="stat-card compact">
            <div class="stat-icon">
                <i class="fas fa-id-card"></i>
            </div>
            <div class="stat-content">
                <div class="stat-main">
                    <span class="stat-number"><?php echo $active_memberships; ?></span>
                    <span class="stat-label">Membresías</span>
                </div>
                <div class="stat-sub">
                    <span class="stat-detail"><?php echo $expiring_soon; ?> por vencer</span>
                </div>
            </div>
        </div>
        
        <div class="stat-card compact">
            <div class="stat-icon">
                <i class="fas fa-cash-register"></i>
            </div>
            <div class="stat-content">
                <div class="stat-main">
                    <span class="stat-number">S/ <?php echo number_format($monthly_revenue, 2); ?></span>
                    <span class="stat-label">Ingresos</span>
                </div>
                <div class="stat-sub">
                    <span class="stat-detail"><?php echo date('M Y'); ?></span>
                </div>
            </div>
        </div>
        
        <div class="stat-card compact">
            <div class="stat-icon">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <div class="stat-content">
                <div class="stat-main">
                    <span class="stat-number"><?php echo $today_checkins; ?></span>
                    <span class="stat-label">Check-ins</span>
                </div>
                <div class="stat-sub">
                    <span class="stat-detail">Hoy</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Grid principal de 2 columnas -->
    <div class="main-grid">
        <!-- Columna izquierda -->
        <div class="main-col">
            <!-- Clases de hoy -->
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-dumbbell"></i> Clases de Hoy</h3>
                    <?php if (count($today_classes) > 0): ?>
                        <span class="badge badge-primary"><?php echo count($today_classes); ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body compact">
                    <?php if (count($today_classes) > 0): ?>
                        <div class="compact-list">
                            <?php foreach($today_classes as $class): ?>
                                <div class="list-item">
                                    <div class="item-icon">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="item-content">
                                        <div class="item-title"><?php echo htmlspecialchars($class['name']); ?></div>
                                        <div class="item-subtitle">
                                            <?php echo date('H:i', strtotime($class['start_time'])); ?> - 
                                            <?php echo date('H:i', strtotime($class['end_time'])); ?>
                                            • <?php echo htmlspecialchars($class['room']); ?>
                                        </div>
                                    </div>
                                    <div class="item-badge">
                                        <span class="badge badge-sm"><?php echo $class['registered']; ?> inscritos</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state compact">
                            <i class="fas fa-dumbbell"></i>
                            <p>No hay clases programadas para hoy</p>
                        </div>
                    <?php endif; ?>
                    <div class="card-footer compact">
                        <a href="classes.php" class="link-btn">Ver todas las clases <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
            
            <!-- Últimos check-ins -->
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-history"></i> Últimos Check-ins</h3>
                </div>
                <div class="card-body compact">
                    <?php if (count($recent_checkins) > 0): ?>
                        <div class="compact-list">
                            <?php foreach($recent_checkins as $checkin): ?>
                                <div class="list-item">
                                    <div class="item-avatar">
                                        <?php echo strtoupper(substr($checkin['first_name'], 0, 1)); ?>
                                    </div>
                                    <div class="item-content">
                                        <div class="item-title"><?php echo htmlspecialchars($checkin['first_name'] . ' ' . $checkin['last_name']); ?></div>
                                        <div class="item-subtitle">
                                            <?php echo $checkin['member_code']; ?> • 
                                            <?php echo date('H:i', strtotime($checkin['check_in_time'])); ?>
                                            <?php if (!$checkin['check_out_time']): ?>
                                                <span class="status-indicator active"></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($checkin['check_out_time']): ?>
                                        <div class="item-badge">
                                            <span class="badge badge-sm badge-secondary">Salida: <?php echo date('H:i', strtotime($checkin['check_out_time'])); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state compact">
                            <i class="fas fa-sign-in-alt"></i>
                            <p>No hay check-ins recientes</p>
                        </div>
                    <?php endif; ?>
                    <div class="card-footer compact">
                        <a href="checkin.php" class="link-btn">Ver check-ins completos <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Columna derecha -->
        <div class="main-col">
            <!-- Últimos socios -->
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-user-plus"></i> Nuevos Socios</h3>
                </div>
                <div class="card-body compact">
                    <?php if (count($recent_members) > 0): ?>
                        <div class="compact-list">
                            <?php foreach($recent_members as $member): ?>
                                <div class="list-item">
                                    <div class="item-avatar">
                                        <?php echo strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1)); ?>
                                    </div>
                                    <div class="item-content">
                                        <div class="item-title"><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></div>
                                        <div class="item-subtitle">
                                            <?php echo $member['member_code']; ?> • 
                                            <?php echo date('d/m/Y', strtotime($member['join_date'])); ?>
                                        </div>
                                    </div>
                                    <div class="item-badge">
                                        <span class="badge badge-sm status-<?php echo $member['status']; ?>">
                                            <?php echo $member['status']; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state compact">
                            <i class="fas fa-users"></i>
                            <p>No hay nuevos socios registrados</p>
                        </div>
                    <?php endif; ?>
                    <div class="card-footer compact">
                        <a href="members.php" class="link-btn">Ver todos los socios <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
            
            <!-- Últimos pagos -->
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-money-bill-wave"></i> Pagos Recientes</h3>
                </div>
                <div class="card-body compact">
                    <?php if (count($recent_payments) > 0): ?>
                        <div class="compact-list">
                            <?php foreach($recent_payments as $payment): ?>
                                <div class="list-item">
                                    <div class="item-icon payment-icon">
                                        <?php 
                                        $method_icons = [
                                            'cash' => 'fas fa-money-bill',
                                            'card' => 'fas fa-credit-card',
                                            'transfer' => 'fas fa-university',
                                            'other' => 'fas fa-wallet'
                                        ];
                                        $icon = $method_icons[$payment['payment_method']] ?? 'fas fa-wallet';
                                        ?>
                                        <i class="<?php echo $icon; ?>"></i>
                                    </div>
                                    <div class="item-content">
                                        <div class="item-title"><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></div>
                                        <div class="item-subtitle">
                                            <?php echo $payment['member_code']; ?> • 
                                            <?php echo date('d/m/Y', strtotime($payment['payment_date'])); ?>
                                        </div>
                                    </div>
                                    <div class="item-badge">
                                        <span class="badge badge-sm badge-success">S/ <?php echo number_format($payment['amount'], 2); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state compact">
                            <i class="fas fa-cash-register"></i>
                            <p>No hay pagos recientes</p>
                        </div>
                    <?php endif; ?>
                    <div class="card-footer compact">
                        <a href="payments.php" class="link-btn">Ver todos los pagos <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
            
            <!-- Accesos directos -->
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-bolt"></i> Acceso Rápido</h3>
                </div>
                <div class="card-body compact">
                    <div class="quick-access-grid">
                        <a href="classes.php" class="quick-access-item">
                            <div class="access-icon">
                                <i class="fas fa-dumbbell"></i>
                            </div>
                            <span>Clases</span>
                        </a>
                        
                        <a href="reports.php" class="quick-access-item">
                            <div class="access-icon">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <span>Reportes</span>
                        </a>
                        
                        <a href="users.php" class="quick-access-item">
                            <div class="access-icon">
                                <i class="fas fa-users-cog"></i>
                            </div>
                            <span>Usuarios</span>
                        </a>
                        
                        <a href="inventory.php" class="quick-access-item">
                            <div class="access-icon">
                                <i class="fas fa-boxes"></i>
                            </div>
                            <span>Inventario</span>
                        </a>
                        
                        <a href="memberships.php" class="quick-access-item">
                            <div class="access-icon">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <span>Membresías</span>
                        </a>
                        
                        <a href="trainers.php" class="quick-access-item">
                            <div class="access-icon">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <span>Entrenadores</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Estilos compactos -->
<style>
/* Contenedor principal compacto */
.dashboard-container.compact {
    max-width: 1200px;
    margin: 0 auto;
    padding: 1rem;
}

/* Header compacto */
.dashboard-header.compact {
    background: white;
    border-radius: 10px;
    padding: 1.25rem 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.header-main h1 {
    font-size: 1.5rem;
    margin: 0 0 0.5rem;
    color: #172743;
    display: flex;
    align-items: center;
    gap: 10px;
}

.header-info {
    display: flex;
    gap: 1.5rem;
    font-size: 0.9rem;
    color: #666;
}

.header-info span {
    display: flex;
    align-items: center;
    gap: 8px;
}

.header-actions {
    display: flex;
    gap: 10px;
}

/* Botones pequeños */
.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.85rem;
    border-radius: 6px;
}

.btn-primary { background: #3498db; color: white; border: none; }
.btn-success { background: #2ecc71; color: white; border: none; }
.btn-warning { background: #f39c12; color: white; border: none; }

.btn-primary:hover { background: #2980b9; transform: translateY(-1px); }
.btn-success:hover { background: #27ae60; transform: translateY(-1px); }
.btn-warning:hover { background: #e67e22; transform: translateY(-1px); }

/* Estadísticas compactas */
.stats-grid.compact {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.stat-card.compact {
    background: white;
    border-radius: 10px;
    padding: 1rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: transform 0.2s;
}

.stat-card.compact:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.stat-card .stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
}

.stat-card:nth-child(1) .stat-icon { background: #3498db; }
.stat-card:nth-child(2) .stat-icon { background: #2ecc71; }
.stat-card:nth-child(3) .stat-icon { background: #e74c3c; }
.stat-card:nth-child(4) .stat-icon { background: #f39c12; }

.stat-content {
    flex: 1;
}

.stat-main {
    display: flex;
    align-items: baseline;
    gap: 0.5rem;
    margin-bottom: 0.25rem;
}

.stat-number {
    font-size: 1.8rem;
    font-weight: 700;
    color: #172743;
}

.stat-label {
    font-size: 0.9rem;
    color: #666;
    font-weight: 500;
}

.stat-sub .stat-detail {
    font-size: 0.8rem;
    color: #888;
    display: flex;
    align-items: center;
    gap: 5px;
}

/* Grid principal */
.main-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
}

@media (min-width: 992px) {
    .main-grid {
        grid-template-columns: 1fr 1fr;
    }
}

/* Tarjetas compactas */
.card.compact {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    margin-bottom: 1.5rem;
    overflow: hidden;
}

.card-header.compact {
    padding: 1rem 1.25rem;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header.compact h3 {
    margin: 0;
    font-size: 1.1rem;
    color: #172743;
    display: flex;
    align-items: center;
    gap: 8px;
}

.card-body.compact {
    padding: 1.25rem;
}

/* Listas compactas */
.compact-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.list-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem;
    border-radius: 8px;
    background: #f8f9fa;
    transition: background 0.2s;
}

.list-item:hover {
    background: #e9ecef;
}

.item-avatar, .item-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.item-avatar {
    background: #3498db;
    color: white;
    font-weight: 600;
    font-size: 0.9rem;
}

.item-icon {
    background: #f8f9fa;
    color: #666;
    border: 1px solid #dee2e6;
}

.payment-icon {
    background: #2ecc71;
    color: white;
    border: none;
}

.item-content {
    flex: 1;
    min-width: 0;
}

.item-title {
    font-weight: 600;
    margin-bottom: 2px;
    color: #172743;
    font-size: 0.95rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.item-subtitle {
    font-size: 0.85rem;
    color: #666;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.item-badge {
    flex-shrink: 0;
}

/* Badges */
.badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
}

.badge-primary {
    background: #3498db;
    color: white;
}

.badge-secondary {
    background: #6c757d;
    color: white;
}

.badge-success {
    background: #2ecc71;
    color: white;
}

.badge-sm {
    padding: 0.2rem 0.5rem;
    font-size: 0.7rem;
}

.status-active { background: #d4edda; color: #155724; }
.status-inactive { background: #f8d7da; color: #721c24; }
.status-frozen { background: #fff3cd; color: #856404; }

.status-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #2ecc71;
    margin-left: 5px;
}

.status-indicator.active {
    background: #2ecc71;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

/* Estados vacíos compactos */
.empty-state.compact {
    text-align: center;
    padding: 2rem 1rem;
    color: #6c757d;
}

.empty-state.compact i {
    font-size: 2rem;
    margin-bottom: 0.75rem;
    opacity: 0.5;
}

.empty-state.compact p {
    margin: 0;
    font-size: 0.9rem;
}

/* Footer de tarjetas */
.card-footer.compact {
    padding: 1rem 1.25rem;
    border-top: 1px solid #e9ecef;
    margin-top: 1rem;
}

.link-btn {
    display: flex;
    align-items: center;
    gap: 5px;
    color: #3498db;
    text-decoration: none;
    font-weight: 500;
    font-size: 0.9rem;
}

.link-btn:hover {
    color: #2980b9;
}

/* Acceso rápido */
.quick-access-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
}

.quick-access-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 1rem 0.5rem;
    background: #f8f9fa;
    border-radius: 8px;
    text-decoration: none;
    color: #172743;
    transition: all 0.2s;
}

.quick-access-item:hover {
    background: #e9ecef;
    transform: translateY(-2px);
    color: #3498db;
}

.access-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: #3498db;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    margin-bottom: 0.5rem;
}

.quick-access-item span {
    font-size: 0.85rem;
    font-weight: 500;
    text-align: center;
}

/* Alertas compactas */
.alert.compact {
    padding: 0.75rem 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    font-size: 0.9rem;
}

/* Responsive */
@media (max-width: 768px) {
    .dashboard-header.compact {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .header-actions {
        width: 100%;
        justify-content: flex-start;
    }
    
    .stats-grid.compact {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .quick-access-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .header-info {
        flex-direction: column;
        gap: 0.5rem;
    }
}

@media (max-width: 576px) {
    .stats-grid.compact {
        grid-template-columns: 1fr;
    }
    
    .quick-access-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>