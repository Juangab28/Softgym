<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/header.php';

redirectIfNotLoggedIn();
if (!hasPermission('admin')) {
    header("Location: ../access_denied.php");
    exit();
}

$report_type = $_GET['type'] ?? 'financial';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Obtener estadísticas generales
$stats = [];

// Estadísticas financieras
$stmt = $pdo->prepare("SELECT 
    SUM(amount) as total_revenue,
    COUNT(*) as total_transactions,
    AVG(amount) as avg_transaction
    FROM payments 
    WHERE payment_date BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$financial_stats = $stmt->fetch();

// Membresías por vencer (próximos 7 días)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM memberships 
    WHERE status = 'active' 
    AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
$expiring_stats = $stmt->fetch();

// Socios nuevos este mes
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members 
    WHERE join_date BETWEEN ? AND ?");
$stmt->execute([date('Y-m-01'), date('Y-m-d')]);
$new_members_stats = $stmt->fetch();

// Asistencia hoy
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM check_ins 
    WHERE DATE(check_in_time) = CURDATE()");
$stmt->execute();
$attendance_stats = $stmt->fetch();

// Ventas por día (últimos 30 días)
$sales_data = [];
for ($i = 30; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM payments 
        WHERE DATE(payment_date) = ?");
    $stmt->execute([$date]);
    $result = $stmt->fetch();
    $sales_data[] = [
        'date' => $date,
        'total' => $result['total'] ?? 0
    ];
}

// Membresías por tipo
$stmt = $pdo->query("SELECT mt.name, COUNT(m.id) as count 
    FROM membership_types mt
    LEFT JOIN memberships m ON mt.id = m.membership_type_id AND m.status = 'active'
    WHERE mt.status = 'active'
    GROUP BY mt.id
    ORDER BY count DESC");
$membership_by_type = $stmt->fetchAll();

// Socios por estado
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM members GROUP BY status");
$members_by_status = $stmt->fetchAll();
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-chart-bar"></i> Reportes del Sistema</h1>
            <div class="header-info">
                <span><i class="fas fa-calendar"></i> Período: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?></span>
            </div>
        </div>
        
        <div class="header-actions">
            <button onclick="window.print()" class="btn btn-sm btn-primary">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <button onclick="exportToExcel()" class="btn btn-sm btn-success">
                <i class="fas fa-file-excel"></i> Excel
            </button>
        </div>
    </div>
    
    <!-- Filtros de Reporte -->
    <div class="card compact" style="margin-bottom: 1.5rem;">
        <div class="card-header compact">
            <h3><i class="fas fa-filter"></i> Filtros del Reporte</h3>
        </div>
        <div class="card-body compact">
            <form method="GET" action="reports.php" class="report-filters">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="type">Tipo de Reporte</label>
                        <select id="type" name="type" class="form-control">
                            <option value="financial" <?php echo $report_type == 'financial' ? 'selected' : ''; ?>>Financiero</option>
                            <option value="members" <?php echo $report_type == 'members' ? 'selected' : ''; ?>>Socios</option>
                            <option value="attendance" <?php echo $report_type == 'attendance' ? 'selected' : ''; ?>>Asistencia</option>
                            <option value="inventory" <?php echo $report_type == 'inventory' ? 'selected' : ''; ?>>Inventario</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="start_date">Fecha Inicio</label>
                        <input type="date" id="start_date" name="start_date" 
                               value="<?php echo $start_date; ?>" class="form-control">
                    </div>
                    
                    <div class="filter-group">
                        <label for="end_date">Fecha Fin</label>
                        <input type="date" id="end_date" name="end_date" 
                               value="<?php echo $end_date; ?>" class="form-control">
                    </div>
                    
                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary" style="margin-top: 1.5rem;">
                            <i class="fas fa-chart-line"></i> Generar Reporte
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Estadísticas Principales -->
    <div class="stats-grid compact" style="margin-bottom: 1.5rem;">
        <div class="stat-card compact">
            <div class="stat-icon" style="background: #2ecc71;">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-content">
                <div class="stat-main">
                    <span class="stat-number">S/ <?php echo number_format($financial_stats['total_revenue'] ?? 0, 2); ?></span>
                    <span class="stat-label">Ingresos Totales</span>
                </div>
                <div class="stat-sub">
                    <span class="stat-detail"><?php echo $financial_stats['total_transactions'] ?? 0; ?> transacciones</span>
                </div>
            </div>
        </div>
        
        <div class="stat-card compact">
            <div class="stat-icon" style="background: #3498db;">
                <i class="fas fa-user-plus"></i>
            </div>
            <div class="stat-content">
                <div class="stat-main">
                    <span class="stat-number"><?php echo $new_members_stats['count'] ?? 0; ?></span>
                    <span class="stat-label">Socios Nuevos</span>
                </div>
                <div class="stat-sub">
                    <span class="stat-detail">Mes actual</span>
                </div>
            </div>
        </div>
        
        <div class="stat-card compact">
            <div class="stat-icon" style="background: #f39c12;">
                <i class="fas fa-id-card"></i>
            </div>
            <div class="stat-content">
                <div class="stat-main">
                    <span class="stat-number"><?php echo $expiring_stats['count'] ?? 0; ?></span>
                    <span class="stat-label">Membresías por Vencer</span>
                </div>
                <div class="stat-sub">
                    <span class="stat-detail">Próximos 7 días</span>
                </div>
            </div>
        </div>
        
        <div class="stat-card compact">
            <div class="stat-icon" style="background: #9b59b6;">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <div class="stat-content">
                <div class="stat-main">
                    <span class="stat-number"><?php echo $attendance_stats['count'] ?? 0; ?></span>
                    <span class="stat-label">Asistencia Hoy</span>
                </div>
                <div class="stat-sub">
                    <span class="stat-detail">Check-ins del día</span>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($report_type == 'financial'): ?>
        <!-- Reporte Financiero -->
        <div class="main-grid">
            <div class="main-col">
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-chart-line"></i> Ventas Últimos 30 Días</h3>
                    </div>
                    <div class="card-body compact">
                        <div class="chart-container" style="height: 300px;">
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-credit-card"></i> Distribución de Membresías</h3>
                    </div>
                    <div class="card-body compact">
                        <div class="chart-container" style="height: 300px;">
                            <canvas id="membershipChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="main-col">
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-table"></i> Transacciones Recientes</h3>
                    </div>
                    <div class="card-body compact">
                        <?php 
                        $stmt = $pdo->prepare("SELECT p.*, m.first_name, m.last_name, m.member_code 
                            FROM payments p
                            JOIN memberships ms ON p.membership_id = ms.id
                            JOIN members m ON ms.member_id = m.id
                            WHERE p.payment_date BETWEEN ? AND ?
                            ORDER BY p.created_at DESC LIMIT 10");
                        $stmt->execute([$start_date, $end_date]);
                        $recent_transactions = $stmt->fetchAll();
                        ?>
                        
                        <?php if (count($recent_transactions) > 0): ?>
                            <div class="compact-list">
                                <?php foreach($recent_transactions as $transaction): ?>
                                    <div class="list-item">
                                        <div class="item-icon payment-icon">
                                            <?php 
                                            $method_icons = [
                                                'cash' => 'fas fa-money-bill',
                                                'card' => 'fas fa-credit-card',
                                                'transfer' => 'fas fa-university'
                                            ];
                                            $icon = $method_icons[$transaction['payment_method']] ?? 'fas fa-wallet';
                                            ?>
                                            <i class="<?php echo $icon; ?>"></i>
                                        </div>
                                        <div class="item-content">
                                            <div class="item-title"><?php echo htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']); ?></div>
                                            <div class="item-subtitle">
                                                <?php echo $transaction['member_code']; ?> • 
                                                <?php echo date('d/m/Y', strtotime($transaction['payment_date'])); ?>
                                            </div>
                                        </div>
                                        <div class="item-badge">
                                            <span class="badge badge-sm badge-success">
                                                S/ <?php echo number_format($transaction['amount'], 2); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state compact">
                                <i class="fas fa-cash-register"></i>
                                <p>No hay transacciones en este período</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-chart-pie"></i> Estado de Socios</h3>
                    </div>
                    <div class="card-body compact">
                        <div class="chart-container" style="height: 250px;">
                            <canvas id="membersChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Gráfico de ventas
            const salesCtx = document.getElementById('salesChart').getContext('2d');
            const salesChart = new Chart(salesCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_map(function($item) {
                        return date('d/m', strtotime($item['date']));
                    }, $sales_data)); ?>,
                    datasets: [{
                        label: 'Ventas (S/)',
                        data: <?php echo json_encode(array_map(function($item) {
                            return $item['total'];
                        }, $sales_data)); ?>,
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'S/ ' + value;
                                }
                            }
                        }
                    }
                }
            });
            
            // Gráfico de membresías
            const membershipCtx = document.getElementById('membershipChart').getContext('2d');
            const membershipChart = new Chart(membershipCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode(array_map(function($item) {
                        return $item['name'];
                    }, $membership_by_type)); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_map(function($item) {
                            return $item['count'];
                        }, $membership_by_type)); ?>,
                        backgroundColor: [
                            '#3498db',
                            '#2ecc71',
                            '#f39c12',
                            '#e74c3c',
                            '#9b59b6'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right'
                        }
                    }
                }
            });
            
            // Gráfico de socios
            const membersCtx = document.getElementById('membersChart').getContext('2d');
            const membersChart = new Chart(membersCtx, {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode(array_map(function($item) {
                        return ucfirst($item['status']);
                    }, $members_by_status)); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_map(function($item) {
                            return $item['count'];
                        }, $members_by_status)); ?>,
                        backgroundColor: [
                            '#2ecc71',
                            '#e74c3c',
                            '#f39c12',
                            '#3498db'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right'
                        }
                    }
                }
            });
        });
        
        function exportToExcel() {
            // Aquí iría la lógica para exportar a Excel
            alert('Función de exportación a Excel en desarrollo');
        }
        </script>
        
    <?php elseif ($report_type == 'members'): ?>
        <!-- Reporte de Socios -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-users"></i> Reporte de Socios</h3>
            </div>
            <div class="card-body compact">
                <?php 
                $stmt = $pdo->prepare("SELECT * FROM members 
                    WHERE join_date BETWEEN ? AND ?
                    ORDER BY join_date DESC");
                $stmt->execute([$start_date, $end_date]);
                $members = $stmt->fetchAll();
                ?>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre Completo</th>
                                <th>Teléfono</th>
                                <th>Fecha Ingreso</th>
                                <th>Estado</th>
                                <th>Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($members as $member): ?>
                            <tr>
                                <td><strong><?php echo $member['member_code']; ?></strong></td>
                                <td><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($member['phone']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($member['join_date'])); ?></td>
                                <td>
                                    <span class="badge status-<?php echo $member['status']; ?>">
                                        <?php echo $member['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo $member['email'] ?: '-'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
    <?php elseif ($report_type == 'attendance'): ?>
        <!-- Reporte de Asistencia -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-sign-in-alt"></i> Reporte de Asistencia</h3>
            </div>
            <div class="card-body compact">
                <?php 
                $stmt = $pdo->prepare("SELECT ci.*, m.first_name, m.last_name, m.member_code 
                    FROM check_ins ci
                    JOIN members m ON ci.member_id = m.id
                    WHERE DATE(ci.check_in_time) BETWEEN ? AND ?
                    ORDER BY ci.check_in_time DESC");
                $stmt->execute([$start_date, $end_date]);
                $checkins = $stmt->fetchAll();
                ?>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Socio</th>
                                <th>Código</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Duración</th>
                                <th>Registrado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($checkins as $checkin): 
                                $duration = '';
                                if ($checkin['check_in_time'] && $checkin['check_out_time']) {
                                    $start = new DateTime($checkin['check_in_time']);
                                    $end = new DateTime($checkin['check_out_time']);
                                    $interval = $start->diff($end);
                                    $duration = $interval->format('%H:%I');
                                }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($checkin['first_name'] . ' ' . $checkin['last_name']); ?></td>
                                <td><?php echo $checkin['member_code']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($checkin['check_in_time'])); ?></td>
                                <td>
                                    <?php if ($checkin['check_out_time']): ?>
                                        <?php echo date('H:i', strtotime($checkin['check_out_time'])); ?>
                                    <?php else: ?>
                                        <span class="badge badge-sm badge-warning">En gimnasio</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $duration; ?></td>
                                <td>Admin</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
    <?php elseif ($report_type == 'inventory'): ?>
        <!-- Reporte de Inventario -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-boxes"></i> Reporte de Inventario</h3>
            </div>
            <div class="card-body compact">
                <?php 
                $stmt = $pdo->query("SELECT i.*, s.name as supplier_name 
                    FROM inventory i
                    LEFT JOIN suppliers s ON i.supplier_id = s.id
                    ORDER BY i.status, i.quantity ASC");
                $inventory = $stmt->fetchAll();
                ?>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Categoría</th>
                                <th>Stock</th>
                                <th>Stock Mín.</th>
                                <th>Precio Unit.</th>
                                <th>Valor Total</th>
                                <th>Estado</th>
                                <th>Proveedor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($inventory as $item): 
                                $total_value = $item['quantity'] * ($item['unit_price'] ?? 0);
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo ucfirst($item['category']); ?></td>
                                <td class="<?php echo $item['quantity'] <= $item['min_quantity'] ? 'text-danger' : ''; ?>">
                                    <?php echo $item['quantity']; ?>
                                </td>
                                <td><?php echo $item['min_quantity']; ?></td>
                                <td>S/ <?php echo number_format($item['unit_price'] ?? 0, 2); ?></td>
                                <td>S/ <?php echo number_format($total_value, 2); ?></td>
                                <td>
                                    <span class="badge status-<?php echo $item['status']; ?>">
                                        <?php echo $item['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo $item['supplier_name'] ?: ($item['supplier'] ?: '-'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <style>
    .report-filters .filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        align-items: end;
    }
    
    .chart-container {
        position: relative;
        width: 100%;
    }
    </style>
</div>

<?php include '../includes/footer.php'; ?>