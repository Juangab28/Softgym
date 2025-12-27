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

// CAMBIAR CONTRASEÑA DE USUARIO
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $user_id = $_POST['user_id'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $error = "Las contraseñas no coinciden";
    } elseif (strlen($new_password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres";
    } else {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            $success = "Contraseña actualizada correctamente";
        } catch(PDOException $e) {
            $error = "Error al cambiar contraseña: " . $e->getMessage();
        }
    }
}

// BLOQUEAR/DESBLOQUEAR USUARIO
if (isset($_GET['toggle_user'])) {
    $user_id = $_GET['toggle_user'];
    
    // No permitir bloquear el propio usuario
    if ($user_id == $_SESSION['user_id']) {
        $error = "No puedes bloquear tu propio usuario";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if ($user) {
                $new_status = $user['status'] == 'active' ? 'inactive' : 'active';
                $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $user_id]);
                
                $action = $new_status == 'active' ? 'desbloqueado' : 'bloqueado';
                $success = "Usuario $action correctamente";
            }
        } catch(PDOException $e) {
            $error = "Error al cambiar estado del usuario: " . $e->getMessage();
        }
    }
}

// Obtener logs de actividad (simulado - en un sistema real usarías una tabla de logs)
$activity_logs = [
    ['action' => 'login', 'user' => 'admin', 'ip' => '192.168.1.100', 'timestamp' => date('Y-m-d H:i:s', strtotime('-5 minutes'))],
    ['action' => 'upload_material', 'user' => 'mgarcia', 'ip' => '192.168.1.101', 'timestamp' => date('Y-m-d H:i:s', strtotime('-15 minutes'))],
    ['action' => 'create_activity', 'user' => 'jlopez', 'ip' => '192.168.1.102', 'timestamp' => date('Y-m-d H:i:s', strtotime('-30 minutes'))],
    ['action' => 'download_file', 'user' => 'estudiante1', 'ip' => '192.168.1.103', 'timestamp' => date('Y-m-d H:i:s', strtotime('-1 hour'))],
    ['action' => 'login_failed', 'user' => 'unknown', 'ip' => '192.168.1.104', 'timestamp' => date('Y-m-d H:i:s', strtotime('-2 hours'))],
];

// Obtener lista de usuarios para gestión
$stmt = $pdo->query("SELECT * FROM users ORDER BY role, full_name");
$users = $stmt->fetchAll();

// Estadísticas de seguridad
$stats = [
    'total_users' => count($users),
    'active_users' => count(array_filter($users, function($u) { return $u['status'] == 'active'; })),
    'inactive_users' => count(array_filter($users, function($u) { return $u['status'] == 'inactive'; })),
    'failed_logins' => 3, // Simulado
    'admin_users' => count(array_filter($users, function($u) { return $u['role'] == 'admin'; })),
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguridad - Admin ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2><i>🛡️</i> Seguridad del Sistema</h2>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- ESTADÍSTICAS DE SEGURIDAD -->
                <div class="security-stats">
                    <div class="stat-card" style="background: linear-gradient(135deg, #28a745, #20c997);">
                        <div class="stat-number"><?php echo $stats['active_users']; ?></div>
                        <div class="stat-label">Usuarios Activos</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #dc3545, #c82333);">
                        <div class="stat-number"><?php echo $stats['inactive_users']; ?></div>
                        <div class="stat-label">Usuarios Bloqueados</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #ffc107, #e0a800);">
                        <div class="stat-number"><?php echo $stats['failed_logins']; ?></div>
                        <div class="stat-label">Intentos Fallidos</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #6f42c1, #5a2d9c);">
                        <div class="stat-number"><?php echo $stats['admin_users']; ?></div>
                        <div class="stat-label">Administradores</div>
                    </div>
                </div>

                <!-- GESTIÓN DE USUARIOS -->
                <div class="security-section">
                    <h3><i>👥</i> Gestión de Accesos</h3>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Usuario</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th>Último Acceso</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $user): ?>
                                <tr>
                                    <td>
                                        <div class="user-info-small">
                                            <div class="user-avatar-small"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                                <br><small><?php echo htmlspecialchars($user['username']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $user['status']; ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="security-actions">
                                            <!-- Botón Bloquear/Desbloquear -->
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <a href="?toggle_user=<?php echo $user['id']; ?>" 
                                                   class="btn btn-small <?php echo $user['status'] == 'active' ? 'btn-warning' : 'btn-success'; ?>">
                                                    <?php echo $user['status'] == 'active' ? '🚫 Bloquear' : '✅ Desbloquear'; ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="btn btn-small btn-disabled">👤 Tu usuario</span>
                                            <?php endif; ?>
                                            
                                            <!-- Botón Cambiar Contraseña -->
                                            <button class="btn btn-small btn-info" 
                                                    onclick="openPasswordModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')">
                                                🔑 Contraseña
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- CONFIGURACIÓN DE SEGURIDAD -->
                <div class="security-section">
                    <h3><i>⚙️</i> Configuración de Seguridad</h3>
                    <form method="POST" class="security-settings">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Máximo intentos de login:</label>
                                <input type="number" name="max_login_attempts" class="form-control" value="3" min="1" max="10">
                            </div>
                            <div class="form-group">
                                <label>Bloquear usuario por (minutos):</label>
                                <input type="number" name="lockout_duration" class="form-control" value="30" min="5" max="1440">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Exigir contraseña fuerte:</label>
                                <select name="strong_password" class="form-control">
                                    <option value="1" selected>Sí</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Días para cambiar contraseña:</label>
                                <input type="number" name="password_expiry" class="form-control" value="90" min="30" max="365">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Registrar actividad de:</label>
                            <div class="checkbox-group">
                                <label><input type="checkbox" name="log_logins" checked> Inicios de sesión</label>
                                <label><input type="checkbox" name="log_uploads" checked> Subida de archivos</label>
                                <label><input type="checkbox" name="log_downloads" checked> Descargas</label>
                                <label><input type="checkbox" name="log_failed" checked> Intentos fallidos</label>
                            </div>
                        </div>
                        
                        <button type="submit" name="save_settings" class="btn">💾 Guardar Configuración</button>
                    </form>
                </div>

                <!-- LOGS DE ACTIVIDAD -->
                <div class="security-section">
                    <h3><i>📋</i> Logs de Actividad Reciente</h3>
                    <div class="activity-logs">
                        <?php foreach($activity_logs as $log): ?>
                        <div class="log-item <?php echo $log['action'] == 'login_failed' ? 'log-warning' : ''; ?>">
                            <div class="log-icon">
                                <?php 
                                switch($log['action']) {
                                    case 'login': echo '🔐'; break;
                                    case 'login_failed': echo '🚫'; break;
                                    case 'upload_material': echo '📤'; break;
                                    case 'download_file': echo '📥'; break;
                                    case 'create_activity': echo '📝'; break;
                                    default: echo '📄';
                                }
                                ?>
                            </div>
                            <div class="log-details">
                                <strong><?php echo ucfirst(str_replace('_', ' ', $log['action'])); ?></strong>
                                <span>Usuario: <?php echo $log['user']; ?></span>
                                <span>IP: <?php echo $log['ip']; ?></span>
                            </div>
                            <div class="log-time">
                                <?php echo date('H:i', strtotime($log['timestamp'])); ?>
                                <br><small><?php echo date('d/m/Y', strtotime($log['timestamp'])); ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- MODAL PARA CAMBIAR CONTRASEÑA -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>🔑 Cambiar Contraseña</h3>
            <form method="POST" id="passwordForm">
                <input type="hidden" name="user_id" id="modalUserId">
                <div class="form-group">
                    <label id="modalUserName">Usuario:</label>
                    <input type="password" name="new_password" class="form-control" placeholder="Nueva contraseña" required>
                </div>
                <div class="form-group">
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirmar contraseña" required>
                </div>
                <div class="form-group">
                    <small>La contraseña debe tener al menos 6 caracteres</small>
                </div>
                <button type="submit" name="change_password" class="btn">💾 Cambiar Contraseña</button>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .security-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 2rem;
    }
    
    .security-section {
        margin-bottom: 2rem;
        padding: 1.5rem;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        background: #f8f9fa;
    }
    
    .security-section h3 {
        margin-bottom: 1rem;
        color: #0056a6;
        border-bottom: 2px solid #0056a6;
        padding-bottom: 0.5rem;
    }
    
    .security-actions {
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }
    
    .btn-warning {
        background: linear-gradient(135deg, #ffc107, #e0a800);
    }
    
    .btn-info {
        background: linear-gradient(135deg, #17a2b8, #138496);
    }
    
    .checkbox-group {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 10px;
        margin-top: 0.5rem;
    }
    
    .checkbox-group label {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: normal;
        cursor: pointer;
    }
    
    .activity-logs {
        max-height: 400px;
        overflow-y: auto;
    }
    
    .log-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px;
        border-bottom: 1px solid #dee2e6;
        background: white;
        border-radius: 6px;
        margin-bottom: 8px;
    }
    
    .log-item.log-warning {
        background: #fff3cd;
        border-left: 4px solid #ffc107;
    }
    
    .log-icon {
        font-size: 1.2rem;
    }
    
    .log-details {
        flex: 1;
    }
    
    .log-details strong {
        display: block;
        margin-bottom: 3px;
    }
    
    .log-details span {
        display: block;
        font-size: 0.85rem;
        color: #666;
        margin-bottom: 2px;
    }
    
    .log-time {
        text-align: right;
        font-size: 0.8rem;
        color: #999;
    }
    
    @media (max-width: 768px) {
        .security-actions {
            flex-direction: column;
        }
        
        .log-item {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .log-time {
            align-self: flex-end;
        }
    }
    </style>

    <script>
    function openPasswordModal(userId, userName) {
        document.getElementById('modalUserId').value = userId;
        document.getElementById('modalUserName').textContent = 'Cambiar contraseña de: ' + userName;
        document.getElementById('passwordModal').style.display = 'block';
    }

    // Cerrar modal
    document.querySelector('.close').onclick = function() {
        document.getElementById('passwordModal').style.display = 'none';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('passwordModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    </script>
</body>
</html>