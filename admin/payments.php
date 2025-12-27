<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('admin')) {
    header("Location: ../access_denied.php");
    exit();
}

// Variables para mensajes
$success = '';
$error = '';

// Obtener lista de membresías activas para dropdown
$stmt = $pdo->query("SELECT m.*, ms.start_date, ms.end_date, ms.price 
                     FROM members m 
                     JOIN memberships ms ON m.id = ms.member_id 
                     WHERE ms.status = 'active' AND ms.end_date >= CURDATE()
                     ORDER BY m.first_name");
$active_memberships = $stmt->fetchAll();

// REGISTRAR NUEVO PAGO
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_payment'])) {
    $membership_id = $_POST['membership_id'];
    $amount = $_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $payment_method = $_POST['payment_method'];
    $transaction_code = trim($_POST['transaction_code']);
    $receipt_number = trim($_POST['receipt_number']);
    $notes = trim($_POST['notes']);
    
    try {
        // Obtener información de la membresía
        $stmt = $pdo->prepare("SELECT * FROM memberships WHERE id = ?");
        $stmt->execute([$membership_id]);
        $membership = $stmt->fetch();
        
        if (!$membership) {
            $error = "Membresía no encontrada";
        } else {
            $stmt = $pdo->prepare("INSERT INTO payments 
                (membership_id, amount, payment_date, payment_method, transaction_code, receipt_number, notes, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $membership_id, $amount, $payment_date, $payment_method, 
                $transaction_code, $receipt_number, $notes, $_SESSION['user_id']
            ]);
            
            // Actualizar estado de la membresía si es pago completo
            if ($amount >= $membership['price']) {
                $stmt = $pdo->prepare("UPDATE memberships SET payment_status = 'paid' WHERE id = ?");
                $stmt->execute([$membership_id]);
            }
            
            $success = "Pago registrado correctamente";
        }
    } catch(PDOException $e) {
        $error = "Error al registrar pago: " . $e->getMessage();
    }
}

// Obtener pagos recientes
$query = "SELECT p.*, m.first_name, m.last_name, m.member_code, ms.start_date, ms.end_date
          FROM payments p
          JOIN memberships ms ON p.membership_id = ms.id
          JOIN members m ON ms.member_id = m.id
          ORDER BY p.payment_date DESC LIMIT 20";
$recent_payments = $pdo->query($query)->fetchAll();

// Estadísticas
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM payments WHERE payment_date = ?");
$stmt->execute([$today]);
$today_revenue = $stmt->fetch()['total'] ?? 0;

$current_month = date('Y-m');
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?");
$stmt->execute([$current_month]);
$monthly_revenue = $stmt->fetch()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pagos - SoftGym</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2><i class="fas fa-cash-register"></i> Gestión de Pagos</h2>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- ESTADÍSTICAS -->
                <div class="payments-stats-grid">
                    <div class="stat-card" style="background: linear-gradient(135deg, #172743, #2c3e50);">
                        <div class="stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-info">
                            <h3>S/ <?php echo number_format($monthly_revenue, 2); ?></h3>
                            <p>Ingresos del Mes</p>
                        </div>
                    </div>
                    
                    <div class="stat-card" style="background: linear-gradient(135deg, #2ecc71, #27ae60);">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div class="stat-info">
                            <h3>S/ <?php echo number_format($today_revenue, 2); ?></h3>
                            <p>Ingresos de Hoy</p>
                        </div>
                    </div>
                    
                    <div class="stat-card" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                        <div class="stat-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo count($active_memberships); ?></h3>
                            <p>Membresías Activas</p>
                        </div>
                    </div>
                </div>
                
                <!-- FORMULARIO PARA REGISTRAR PAGO -->
                <div class="payment-form-section">
                    <h3><i class="fas fa-plus-circle"></i> Registrar Nuevo Pago</h3>
                    
                    <form method="POST" class="payment-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Socio/Membresía:</label>
                                <select name="membership_id" class="form-control" required>
                                    <option value="">Seleccionar socio...</option>
                                    <?php foreach($active_memberships as $membership): ?>
                                        <option value="<?php echo $membership['id']; ?>">
                                            <?php echo htmlspecialchars($membership['first_name'] . ' ' . $membership['last_name']); ?> 
                                            (<?php echo $membership['member_code']; ?>) - 
                                            S/ <?php echo number_format($membership['price'], 2); ?> 
                                            (Vence: <?php echo date('d/m/Y', strtotime($membership['end_date'])); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-money-bill"></i> Monto (S/):</label>
                                <input type="number" name="amount" class="form-control" step="0.01" required 
                                       placeholder="Ej: 150.00" min="0">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="far fa-calendar"></i> Fecha de Pago:</label>
                                <input type="date" name="payment_date" class="form-control" required 
                                       value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-credit-card"></i> Método de Pago:</label>
                                <select name="payment_method" class="form-control" required>
                                    <option value="cash">Efectivo</option>
                                    <option value="card">Tarjeta</option>
                                    <option value="transfer">Transferencia</option>
                                    <option value="other">Otro</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-hashtag"></i> Código de Transacción:</label>
                                <input type="text" name="transaction_code" class="form-control" 
                                       placeholder="Opcional - para transferencias">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-receipt"></i> Número de Recibo:</label>
                                <input type="text" name="receipt_number" class="form-control" 
                                       placeholder="Opcional - número de recibo">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="far fa-sticky-note"></i> Notas:</label>
                            <textarea name="notes" class="form-control" rows="2" 
                                      placeholder="Notas adicionales sobre el pago"></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="add_payment" class="btn gym-btn">
                                <i class="fas fa-save"></i> Registrar Pago
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Limpiar
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- HISTORIAL DE PAGOS RECIENTES -->
                <div class="recent-payments-section">
                    <h3><i class="fas fa-history"></i> Pagos Recientes</h3>
                    
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Socio</th>
                                    <th>Fecha</th>
                                    <th>Monto</th>
                                    <th>Método</th>
                                    <th>Recibo</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_payments as $payment): 
                                    $method_icons = [
                                        'cash' => 'fas fa-money-bill',
                                        'card' => 'fas fa-credit-card',
                                        'transfer' => 'fas fa-university',
                                        'other' => 'fas fa-wallet'
                                    ];
                                    $icon = $method_icons[$payment['payment_method']] ?? 'fas fa-wallet';
                                ?>
                                <tr>
                                    <td>
                                        <div class="member-info-small">
                                            <div class="member-avatar-small">
                                                <?php echo strtoupper(substr($payment['first_name'], 0, 1) . substr($payment['last_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></strong>
                                                <br><small><?php echo $payment['member_code']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y', strtotime($payment['payment_date'])); ?>
                                    </td>
                                    <td>
                                        <span class="amount-badge">S/ <?php echo number_format($payment['amount'], 2); ?></span>
                                    </td>
                                    <td>
                                        <span class="payment-method-badge">
                                            <i class="<?php echo $icon; ?>"></i>
                                            <?php 
                                            switch($payment['payment_method']) {
                                                case 'cash': echo 'Efectivo'; break;
                                                case 'card': echo 'Tarjeta'; break;
                                                case 'transfer': echo 'Transferencia'; break;
                                                default: echo 'Otro';
                                            }
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($payment['receipt_number']): ?>
                                            <span class="receipt-number">#<?php echo $payment['receipt_number']; ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-small btn-print" onclick="printReceipt(<?php echo $payment['id']; ?>)">
                                                <i class="fas fa-print"></i> Recibo
                                            </button>
                                            <?php if ($payment['notes']): ?>
                                                <button class="btn btn-small btn-info" onclick="alert('<?php echo htmlspecialchars(addslashes($payment['notes'])); ?>')">
                                                    <i class="fas fa-info-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .payments-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1rem;
        margin: 1.5rem 0;
    }
    
    .payment-form-section {
        background: #f8f9fa;
        padding: 2rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        border: 2px solid #e9ecef;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    
    .recent-payments-section {
        margin-top: 2rem;
    }
    
    .amount-badge {
        display: inline-block;
        padding: 0.3rem 0.8rem;
        background: #2ecc71;
        color: white;
        border-radius: 20px;
        font-weight: 600;
    }
    
    .payment-method-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        background: #e3f2fd;
        color: #0d47a1;
    }
    
    .receipt-number {
        font-family: monospace;
        font-weight: 600;
        color: #172743;
    }
    
    .btn-print {
        background: linear-gradient(135deg, #17a2b8, #138496);
        color: white;
    }
    
    .text-muted {
        color: #6c757d;
        font-style: italic;
    }
    
    @media (max-width: 768px) {
        .payments-stats-grid {
            grid-template-columns: 1fr;
        }
        
        .action-buttons {
            flex-direction: column;
        }
    }
    </style>
    
    <script>
    function printReceipt(paymentId) {
        alert('Aquí se imprimiría el recibo para el pago ID: ' + paymentId);
        // En un sistema real, aquí abrirías una ventana con el recibo en formato PDF
    }
    
    // Auto-completar monto basado en la membresía seleccionada
    document.addEventListener('DOMContentLoaded', function() {
        const membershipSelect = document.querySelector('select[name="membership_id"]');
        const amountInput = document.querySelector('input[name="amount"]');
        
        // Esto es solo un ejemplo - necesitarías cargar los precios de las membresías
        // En un sistema real, usarías AJAX para obtener el precio de la membresía seleccionada
    });
    </script>
</body>
</html>