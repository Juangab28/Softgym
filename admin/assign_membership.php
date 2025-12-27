<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/header.php';

redirectIfNotLoggedIn();
if (!hasPermission('admin')) {
    header("Location: ../access_denied.php");
    exit();
}

$member_id = $_GET['member_id'] ?? 0;
$message = '';
$error = '';

// Obtener datos del socio
$member = null;
if ($member_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch();
}

// Obtener tipos de membresía activas
$stmt = $pdo->query("SELECT * FROM membership_types WHERE status = 'active' ORDER BY price ASC");
$membership_types = $stmt->fetchAll();

// Obtener membresía actual del socio
$current_membership = null;
if ($member_id > 0) {
    $stmt = $pdo->prepare("SELECT m.*, mt.name as type_name FROM memberships m 
                          JOIN membership_types mt ON m.membership_type_id = mt.id 
                          WHERE m.member_id = ? AND m.status = 'active' 
                          ORDER BY m.end_date DESC LIMIT 1");
    $stmt->execute([$member_id]);
    $current_membership = $stmt->fetch();
}

// Procesar asignación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_membership'])) {
    try {
        $pdo->beginTransaction();
        
        // Si hay membresía activa, cancelarla
        if ($current_membership) {
            $stmt = $pdo->prepare("UPDATE memberships SET status = 'cancelled' WHERE id = ?");
            $stmt->execute([$current_membership['id']]);
        }
        
        // Obtener datos del tipo de membresía seleccionado
        $membership_type_id = $_POST['membership_type_id'];
        $stmt = $pdo->prepare("SELECT * FROM membership_types WHERE id = ?");
        $stmt->execute([$membership_type_id]);
        $selected_type = $stmt->fetch();
        
        // Calcular fechas
        $start_date = $_POST['start_date'];
        $end_date = date('Y-m-d', strtotime($start_date . " + {$selected_type['duration_days']} days"));
        
        // Crear nueva membresía
        $stmt = $pdo->prepare("INSERT INTO memberships (member_id, membership_type_id, start_date, end_date, price, payment_status, status) 
                              VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $member_id,
            $membership_type_id,
            $start_date,
            $end_date,
            $selected_type['price'],
            $_POST['payment_status'],
            'active'
        ]);
        
        $membership_id = $pdo->lastInsertId();
        
        // Registrar pago si está pagado
        if ($_POST['payment_status'] == 'paid') {
            $stmt = $pdo->prepare("INSERT INTO payments (membership_id, amount, payment_date, payment_method, transaction_code, receipt_number, created_by) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $membership_id,
                $selected_type['price'],
                $_POST['payment_date'],
                $_POST['payment_method'],
                $_POST['transaction_code'],
                $_POST['receipt_number'],
                $_SESSION['user_id']
            ]);
        }
        
        $pdo->commit();
        
        // Actualizar current_membership
        $stmt = $pdo->prepare("SELECT m.*, mt.name as type_name FROM memberships m 
                              JOIN membership_types mt ON m.membership_type_id = mt.id 
                              WHERE m.id = ?");
        $stmt->execute([$membership_id]);
        $current_membership = $stmt->fetch();
        
        $message = "Membresía asignada correctamente";
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        $error = "Error al asignar membresía: " . $e->getMessage();
    }
}
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-id-card"></i> Asignar Membresía</h1>
            <?php if ($member): ?>
                <div class="header-info">
                    <span><i class="fas fa-user"></i> Socio: <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></span>
                    <span><i class="fas fa-id-badge"></i> Código: <?php echo $member['member_code']; ?></span>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="header-actions">
            <a href="members.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver a Socios
            </a>
        </div>
    </div>
    
    <?php if (!$member): ?>
        <div class="alert alert-warning compact">
            <i class="fas fa-exclamation-triangle"></i> No se ha seleccionado un socio. 
            <a href="members.php">Seleccionar socio</a>
        </div>
    <?php else: ?>
        <?php if ($message): ?>
            <div class="alert alert-success compact"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error compact"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="main-grid">
            <!-- Columna izquierda: Membresía actual -->
            <div class="main-col">
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-info-circle"></i> Estado Actual</h3>
                    </div>
                    <div class="card-body compact">
                        <?php if ($current_membership): ?>
                            <div class="membership-info">
                                <div class="membership-header">
                                    <div class="membership-icon">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div>
                                        <h4><?php echo htmlspecialchars($current_membership['type_name']); ?></h4>
                                        <div class="membership-details">
                                            <span class="badge status-<?php echo $current_membership['status']; ?>">
                                                <?php echo $current_membership['status']; ?>
                                            </span>
                                            <span><i class="fas fa-calendar"></i> Vence: <?php echo date('d/m/Y', strtotime($current_membership['end_date'])); ?></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="membership-stats">
                                    <div class="stat-item">
                                        <div class="stat-label">Fecha Inicio</div>
                                        <div class="stat-value"><?php echo date('d/m/Y', strtotime($current_membership['start_date'])); ?></div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-label">Fecha Fin</div>
                                        <div class="stat-value"><?php echo date('d/m/Y', strtotime($current_membership['end_date'])); ?></div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-label">Días Restantes</div>
                                        <div class="stat-value">
                                            <?php 
                                            $end = new DateTime($current_membership['end_date']);
                                            $now = new DateTime();
                                            $interval = $now->diff($end);
                                            echo $interval->days > 0 ? $interval->days : '<span class="text-danger">Vencida</span>';
                                            ?>
                                        </div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-label">Precio</div>
                                        <div class="stat-value">S/ <?php echo number_format($current_membership['price'], 2); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="empty-state compact">
                                <i class="fas fa-exclamation-circle"></i>
                                <p>El socio no tiene membresía activa</p>
                                <small class="text-muted">Asigna una nueva membresía para activar el acceso al gimnasio</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Historial de membresías -->
                <?php 
                $stmt = $pdo->prepare("SELECT m.*, mt.name as type_name FROM memberships m 
                                      JOIN membership_types mt ON m.membership_type_id = mt.id 
                                      WHERE m.member_id = ? 
                                      ORDER BY m.created_at DESC LIMIT 5");
                $stmt->execute([$member_id]);
                $membership_history = $stmt->fetchAll();
                ?>
                
                <?php if (count($membership_history) > 0): ?>
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-history"></i> Historial Reciente</h3>
                    </div>
                    <div class="card-body compact">
                        <div class="compact-list">
                            <?php foreach($membership_history as $history): ?>
                                <div class="list-item">
                                    <div class="item-icon" style="background: <?php echo $history['status'] == 'active' ? '#2ecc71' : '#95a5a6'; ?>;">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="item-content">
                                        <div class="item-title"><?php echo htmlspecialchars($history['type_name']); ?></div>
                                        <div class="item-subtitle">
                                            <?php echo date('d/m/Y', strtotime($history['start_date'])); ?> - 
                                            <?php echo date('d/m/Y', strtotime($history['end_date'])); ?>
                                            • S/ <?php echo number_format($history['price'], 2); ?>
                                        </div>
                                    </div>
                                    <div class="item-badge">
                                        <span class="badge badge-sm status-<?php echo $history['status']; ?>">
                                            <?php echo $history['status']; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="card-footer compact">
                            <a href="membership_history.php?member_id=<?php echo $member_id; ?>" class="link-btn">
                                Ver historial completo <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Columna derecha: Asignar nueva membresía -->
            <div class="main-col">
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-plus-circle"></i> Nueva Membresía</h3>
                    </div>
                    <div class="card-body compact">
                        <form method="POST" action="">
                            <input type="hidden" name="member_id" value="<?php echo $member_id; ?>">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="membership_type_id">Tipo de Membresía *</label>
                                    <select id="membership_type_id" name="membership_type_id" required class="form-control">
                                        <option value="">Seleccionar tipo</option>
                                        <?php foreach($membership_types as $type): 
                                            $days = $type['duration_days'];
                                            $months = floor($days / 30);
                                            $duration_text = $months >= 1 ? "$months mes(es)" : "$days día(s)";
                                        ?>
                                            <option value="<?php echo $type['id']; ?>" data-price="<?php echo $type['price']; ?>" data-duration="<?php echo $type['duration_days']; ?>">
                                                <?php echo htmlspecialchars($type['name']); ?> - 
                                                <?php echo $duration_text; ?> - 
                                                S/ <?php echo number_format($type['price'], 2); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="start_date">Fecha de Inicio *</label>
                                    <input type="date" id="start_date" name="start_date" 
                                           value="<?php echo date('Y-m-d'); ?>" 
                                           required class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label for="end_date_preview">Fecha de Fin (Calculada)</label>
                                    <input type="text" id="end_date_preview" readonly 
                                           class="form-control" style="background: #f8f9fa;">
                                    <small class="text-muted">Calculado automáticamente según la duración</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="payment_status">Estado de Pago *</label>
                                    <select id="payment_status" name="payment_status" required class="form-control">
                                        <option value="paid">Pagado</option>
                                        <option value="pending">Pendiente</option>
                                        <option value="overdue">Vencido</option>
                                    </select>
                                </div>
                                
                                <div id="payment_details" style="grid-column: 1 / -1; display: none;">
                                    <h4 style="margin: 1rem 0 0.5rem;">Detalles del Pago</h4>
                                    <div class="form-grid" style="grid-template-columns: repeat(3, 1fr);">
                                        <div class="form-group">
                                            <label for="payment_date">Fecha de Pago</label>
                                            <input type="date" id="payment_date" name="payment_date" 
                                                   value="<?php echo date('Y-m-d'); ?>" class="form-control">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="payment_method">Método de Pago</label>
                                            <select id="payment_method" name="payment_method" class="form-control">
                                                <option value="cash">Efectivo</option>
                                                <option value="card">Tarjeta</option>
                                                <option value="transfer">Transferencia</option>
                                                <option value="other">Otro</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="transaction_code">Código Transacción</label>
                                            <input type="text" id="transaction_code" name="transaction_code" 
                                                   class="form-control" placeholder="Opcional">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="receipt_number">N° Recibo/Comprobante</label>
                                            <input type="text" id="receipt_number" name="receipt_number" 
                                                   class="form-control" placeholder="REC-001">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group full-width">
                                    <div class="price-summary">
                                        <h4>Resumen de Precio</h4>
                                        <div class="price-details">
                                            <div class="price-item">
                                                <span>Precio de la Membresía:</span>
                                                <span id="membership_price">S/ 0.00</span>
                                            </div>
                                            <div class="price-total">
                                                <strong>Total a Pagar:</strong>
                                                <strong id="total_price">S/ 0.00</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="assign_membership" class="btn btn-primary">
                                    <i class="fas fa-check"></i> Asignar Membresía
                                </button>
                                <a href="members.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const membershipSelect = document.getElementById('membership_type_id');
            const startDateInput = document.getElementById('start_date');
            const endDatePreview = document.getElementById('end_date_preview');
            const paymentStatus = document.getElementById('payment_status');
            const paymentDetails = document.getElementById('payment_details');
            const membershipPrice = document.getElementById('membership_price');
            const totalPrice = document.getElementById('total_price');
            
            // Calcular fecha de fin
            function calculateEndDate() {
                const selectedOption = membershipSelect.options[membershipSelect.selectedIndex];
                const duration = selectedOption.getAttribute('data-duration');
                const startDate = startDateInput.value;
                
                if (duration && startDate) {
                    const endDate = new Date(startDate);
                    endDate.setDate(endDate.getDate() + parseInt(duration));
                    endDatePreview.value = endDate.toISOString().split('T')[0];
                }
            }
            
            // Actualizar precios
            function updatePrices() {
                const selectedOption = membershipSelect.options[membershipSelect.selectedIndex];
                const price = selectedOption.getAttribute('data-price') || 0;
                
                membershipPrice.textContent = 'S/ ' + parseFloat(price).toFixed(2);
                totalPrice.textContent = 'S/ ' + parseFloat(price).toFixed(2);
            }
            
            // Mostrar/ocultar detalles de pago
            function togglePaymentDetails() {
                if (paymentStatus.value === 'paid') {
                    paymentDetails.style.display = 'block';
                } else {
                    paymentDetails.style.display = 'none';
                }
            }
            
            // Event listeners
            membershipSelect.addEventListener('change', function() {
                calculateEndDate();
                updatePrices();
            });
            
            startDateInput.addEventListener('change', calculateEndDate);
            paymentStatus.addEventListener('change', togglePaymentDetails);
            
            // Inicializar
            calculateEndDate();
            updatePrices();
            togglePaymentDetails();
        });
        </script>
        
        <style>
        .membership-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
        }
        
        .membership-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .membership-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            background: linear-gradient(135deg, #3498db, #2ecc71);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .membership-header h4 {
            margin: 0 0 0.5rem;
            color: #172743;
            font-size: 1.25rem;
        }
        
        .membership-details {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            font-size: 0.9rem;
            color: #666;
        }
        
        .membership-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 1rem;
            border-top: 1px solid #e9ecef;
            padding-top: 1.5rem;
        }
        
        .stat-item {
            text-align: center;
            padding: 0.75rem;
            background: white;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 0.25rem;
        }
        
        .stat-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #172743;
        }
        
        .price-summary {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.25rem;
            border: 1px solid #e9ecef;
        }
        
        .price-summary h4 {
            margin: 0 0 1rem;
            color: #172743;
            font-size: 1.1rem;
        }
        
        .price-details {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .price-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 0.5rem;
            border-bottom: 1px dashed #dee2e6;
        }
        
        .price-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 0.75rem;
            border-top: 2px solid #172743;
            font-size: 1.1rem;
            color: #172743;
        }
        </style>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>