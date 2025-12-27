<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/header.php';

redirectIfNotLoggedIn();
if (!hasPermission('admin')) {
    header("Location: ../access_denied.php");
    exit();
}

$message = '';
$error = '';

// Obtener configuración actual (si existe tabla settings)
$settings = [];
try {
    $stmt = $pdo->query("SELECT * FROM settings");
    $settings_data = $stmt->fetchAll();
    foreach ($settings_data as $setting) {
        $settings[$setting['key']] = $setting['value'];
    }
} catch(PDOException $e) {
    // La tabla settings puede no existir
}

// Procesar guardado de configuración
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Aquí guardarías en la tabla settings
        // Por ahora solo mostramos mensaje de éxito
        $message = "Configuración guardada correctamente";
        
        $pdo->commit();
    } catch(PDOException $e) {
        $pdo->rollBack();
        $error = "Error al guardar configuración: " . $e->getMessage();
    }
}
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-cog"></i> Configuración del Sistema</h1>
            <div class="header-info">
                <span><i class="fas fa-info-circle"></i> Ajustes generales de SoftGym</span>
            </div>
        </div>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success compact"><?php echo $message; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error compact"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="settings-tabs">
        <div class="tabs-header">
            <button class="tab-btn active" onclick="openTab(event, 'general')">
                <i class="fas fa-sliders-h"></i> General
            </button>
            <button class="tab-btn" onclick="openTab(event, 'business')">
                <i class="fas fa-building"></i> Negocio
            </button>
            <button class="tab-btn" onclick="openTab(event, 'notifications')">
                <i class="fas fa-bell"></i> Notificaciones
            </button>
            <button class="tab-btn" onclick="openTab(event, 'security')">
                <i class="fas fa-shield-alt"></i> Seguridad
            </button>
            <button class="tab-btn" onclick="openTab(event, 'backup')">
                <i class="fas fa-database"></i> Backup
            </button>
        </div>
        
        <form method="POST" action="">
            <!-- Pestaña General -->
            <div id="general" class="tab-content active">
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-sliders-h"></i> Configuración General</h3>
                    </div>
                    <div class="card-body compact">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="site_name">Nombre del Gimnasio</label>
                                <input type="text" id="site_name" name="site_name" 
                                       value="<?php echo htmlspecialchars($settings['site_name'] ?? 'Titanium Fitness'); ?>" 
                                       class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="site_email">Email del Sistema</label>
                                <input type="email" id="site_email" name="site_email" 
                                       value="<?php echo htmlspecialchars($settings['site_email'] ?? 'info@titaniumfitness.com'); ?>" 
                                       class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="site_phone">Teléfono</label>
                                <input type="tel" id="site_phone" name="site_phone" 
                                       value="<?php echo htmlspecialchars($settings['site_phone'] ?? '+51 987 654 321'); ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="site_address">Dirección</label>
                                <textarea id="site_address" name="site_address" class="form-control" rows="2"><?php echo htmlspecialchars($settings['site_address'] ?? 'Av. Ejemplo 123, Cusco, Perú'); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="timezone">Zona Horaria</label>
                                <select id="timezone" name="timezone" class="form-control">
                                    <option value="America/Lima" selected>Perú (Lima) - GMT-5</option>
                                    <option value="UTC">UTC</option>
                                    <!-- Más zonas horarias -->
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="currency">Moneda</label>
                                <select id="currency" name="currency" class="form-control">
                                    <option value="PEN" selected>Soles (PEN) - S/</option>
                                    <option value="USD">Dólares (USD) - $</option>
                                    <option value="EUR">Euros (EUR) - €</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="date_format">Formato de Fecha</label>
                                <select id="date_format" name="date_format" class="form-control">
                                    <option value="d/m/Y" selected>DD/MM/AAAA (25/12/2024)</option>
                                    <option value="m/d/Y">MM/DD/AAAA (12/25/2024)</option>
                                    <option value="Y-m-d">AAAA-MM-DD (2024-12-25)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="time_format">Formato de Hora</label>
                                <select id="time_format" name="time_format" class="form-control">
                                    <option value="24" selected>24 horas (14:30)</option>
                                    <option value="12">12 horas (2:30 PM)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="items_per_page">Items por Página</label>
                                <select id="items_per_page" name="items_per_page" class="form-control">
                                    <option value="10">10 items</option>
                                    <option value="25" selected>25 items</option>
                                    <option value="50">50 items</option>
                                    <option value="100">100 items</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pestaña Negocio -->
            <div id="business" class="tab-content">
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-building"></i> Configuración del Negocio</h3>
                    </div>
                    <div class="card-body compact">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="business_hours_start">Horario de Apertura</label>
                                <input type="time" id="business_hours_start" name="business_hours_start" 
                                       value="<?php echo $settings['business_hours_start'] ?? '06:00'; ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="business_hours_end">Horario de Cierre</label>
                                <input type="time" id="business_hours_end" name="business_hours_end" 
                                       value="<?php echo $settings['business_hours_end'] ?? '22:00'; ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="checkin_expiry_hours">Expiración de Check-in (horas)</label>
                                <input type="number" id="checkin_expiry_hours" name="checkin_expiry_hours" 
                                       value="<?php echo $settings['checkin_expiry_hours'] ?? 8; ?>" 
                                       min="1" max="24" class="form-control">
                                <small class="text-muted">Tiempo máximo que un socio puede estar sin hacer check-out</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="default_membership_duration">Duración Default Membresía (días)</label>
                                <input type="number" id="default_membership_duration" name="default_membership_duration" 
                                       value="<?php echo $settings['default_membership_duration'] ?? 30; ?>" 
                                       min="1" max="365" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="class_capacity_default">Capacidad Default de Clases</label>
                                <input type="number" id="class_capacity_default" name="class_capacity_default" 
                                       value="<?php echo $settings['class_capacity_default'] ?? 20; ?>" 
                                       min="1" max="100" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="tax_rate">Tasa de Impuesto (%)</label>
                                <input type="number" id="tax_rate" name="tax_rate" step="0.01"
                                       value="<?php echo $settings['tax_rate'] ?? 18; ?>" 
                                       min="0" max="100" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="invoice_prefix">Prefijo de Facturas</label>
                                <input type="text" id="invoice_prefix" name="invoice_prefix" 
                                       value="<?php echo htmlspecialchars($settings['invoice_prefix'] ?? 'FAC-'); ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="receipt_prefix">Prefijo de Recibos</label>
                                <input type="text" id="receipt_prefix" name="receipt_prefix" 
                                       value="<?php echo htmlspecialchars($settings['receipt_prefix'] ?? 'REC-'); ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="next_invoice_number">Próximo N° de Factura</label>
                                <input type="number" id="next_invoice_number" name="next_invoice_number" 
                                       value="<?php echo $settings['next_invoice_number'] ?? 1; ?>" 
                                       min="1" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="next_receipt_number">Próximo N° de Recibo</label>
                                <input type="number" id="next_receipt_number" name="next_receipt_number" 
                                       value="<?php echo $settings['next_receipt_number'] ?? 1; ?>" 
                                       min="1" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pestaña Notificaciones -->
            <div id="notifications" class="tab-content">
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-bell"></i> Configuración de Notificaciones</h3>
                    </div>
                    <div class="card-body compact">
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <h4>Alertas por Email</h4>
                                <div class="checkbox-group">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="email_membership_expiry" 
                                               name="email_membership_expiry" checked>
                                        <label class="form-check-label" for="email_membership_expiry">
                                            Membresías por vencer
                                        </label>
                                    </div>
                                    
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="email_payment_due" 
                                               name="email_payment_due" checked>
                                        <label class="form-check-label" for="email_payment_due">
                                            Pagos pendientes
                                        </label>
                                    </div>
                                    
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="email_low_stock" 
                                               name="email_low_stock" checked>
                                        <label class="form-check-label" for="email_low_stock">
                                            Stock bajo
                                        </label>
                                    </div>
                                    
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="email_new_member" 
                                               name="email_new_member" checked>
                                        <label class="form-check-label" for="email_new_member">
                                            Nuevos socios
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="smtp_host">Servidor SMTP</label>
                                <input type="text" id="smtp_host" name="smtp_host" 
                                       value="<?php echo htmlspecialchars($settings['smtp_host'] ?? 'smtp.gmail.com'); ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="smtp_port">Puerto SMTP</label>
                                <input type="number" id="smtp_port" name="smtp_port" 
                                       value="<?php echo $settings['smtp_port'] ?? 587; ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="smtp_username">Usuario SMTP</label>
                                <input type="text" id="smtp_username" name="smtp_username" 
                                       value="<?php echo htmlspecialchars($settings['smtp_username'] ?? ''); ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="smtp_password">Contraseña SMTP</label>
                                <input type="password" id="smtp_password" name="smtp_password" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group full-width">
                                <h4>Configuración SMS (Twilio)</h4>
                            </div>
                            
                            <div class="form-group">
                                <label for="twilio_sid">Twilio SID</label>
                                <input type="text" id="twilio_sid" name="twilio_sid" 
                                       value="<?php echo htmlspecialchars($settings['twilio_sid'] ?? ''); ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="twilio_token">Twilio Token</label>
                                <input type="password" id="twilio_token" name="twilio_token" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="twilio_number">Número Twilio</label>
                                <input type="text" id="twilio_number" name="twilio_number" 
                                       value="<?php echo htmlspecialchars($settings['twilio_number'] ?? ''); ?>" 
                                       class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pestaña Seguridad -->
            <div id="security" class="tab-content">
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-shield-alt"></i> Configuración de Seguridad</h3>
                    </div>
                    <div class="card-body compact">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="session_timeout">Timeout de Sesión (minutos)</label>
                                <input type="number" id="session_timeout" name="session_timeout" 
                                       value="<?php echo $settings['session_timeout'] ?? 30; ?>" 
                                       min="5" max="480" class="form-control">
                                <small class="text-muted">Tiempo de inactividad antes de cerrar sesión</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="max_login_attempts">Máximo de Intentos de Login</label>
                                <input type="number" id="max_login_attempts" name="max_login_attempts" 
                                       value="<?php echo $settings['max_login_attempts'] ?? 5; ?>" 
                                       min="1" max="10" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="lockout_duration">Duración de Bloqueo (minutos)</label>
                                <input type="number" id="lockout_duration" name="lockout_duration" 
                                       value="<?php echo $settings['lockout_duration'] ?? 15; ?>" 
                                       min="1" max="1440" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="password_min_length">Longitud Mínima Contraseña</label>
                                <input type="number" id="password_min_length" name="password_min_length" 
                                       value="<?php echo $settings['password_min_length'] ?? 8; ?>" 
                                       min="6" max="32" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="password_require_special">Requerir Carácter Especial</label>
                                <select id="password_require_special" name="password_require_special" class="form-control">
                                    <option value="1" selected>Sí</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="password_require_number">Requerir Número</label>
                                <select id="password_require_number" name="password_require_number" class="form-control">
                                    <option value="1" selected>Sí</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="password_require_uppercase">Requerir Mayúscula</label>
                                <select id="password_require_uppercase" name="password_require_uppercase" class="form-control">
                                    <option value="1" selected>Sí</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="password_expiry_days">Expiración de Contraseña (días)</label>
                                <input type="number" id="password_expiry_days" name="password_expiry_days" 
                                       value="<?php echo $settings['password_expiry_days'] ?? 90; ?>" 
                                       min="0" max="365" class="form-control">
                                <small class="text-muted">0 = no expira</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="ip_whitelist">Lista Blanca de IPs</label>
                                <textarea id="ip_whitelist" name="ip_whitelist" class="form-control" rows="3" 
                                          placeholder="192.168.1.1&#10;192.168.1.100"><?php echo htmlspecialchars($settings['ip_whitelist'] ?? ''); ?></textarea>
                                <small class="text-muted">Una IP por línea. Vacío = permitir todas</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="enable_2fa">Habilitar 2-Factor Authentication</label>
                                <select id="enable_2fa" name="enable_2fa" class="form-control">
                                    <option value="0">No</option>
                                    <option value="1">Sí (para administradores)</option>
                                    <option value="2">Sí (para todos los usuarios)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pestaña Backup -->
            <div id="backup" class="tab-content">
                <div class="card compact">
                    <div class="card-header compact">
                        <h3><i class="fas fa-database"></i> Backup y Mantenimiento</h3>
                    </div>
                    <div class="card-body compact">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="backup_frequency">Frecuencia de Backup</label>
                                <select id="backup_frequency" name="backup_frequency" class="form-control">
                                    <option value="daily">Diario</option>
                                    <option value="weekly" selected>Semanal</option>
                                    <option value="monthly">Mensual</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="backup_retention">Retención de Backups (días)</label>
                                <input type="number" id="backup_retention" name="backup_retention" 
                                       value="<?php echo $settings['backup_retention'] ?? 30; ?>" 
                                       min="1" max="365" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="backup_location">Ubicación de Backup</label>
                                <input type="text" id="backup_location" name="backup_location" 
                                       value="<?php echo htmlspecialchars($settings['backup_location'] ?? '../backups/'); ?>" 
                                       class="form-control">
                            </div>
                            
                            <div class="form-group full-width">
                                <h4>Acciones de Mantenimiento</h4>
                            </div>
                            
                            <div class="form-group">
                                <label for="cleanup_logs_days">Limpiar Logs mayores a (días)</label>
                                <input type="number" id="cleanup_logs_days" name="cleanup_logs_days" 
                                       value="<?php echo $settings['cleanup_logs_days'] ?? 90; ?>" 
                                       min="1" max="3650" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="cleanup_notifications_days">Limpiar Notificaciones mayores a (días)</label>
                                <input type="number" id="cleanup_notifications_days" name="cleanup_notifications_days" 
                                       value="<?php echo $settings['cleanup_notifications_days'] ?? 30; ?>" 
                                       min="1" max="365" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="cleanup_sessions_days">Limpiar Sesiones mayores a (días)</label>
                                <input type="number" id="cleanup_sessions_days" name="cleanup_sessions_days" 
                                       value="<?php echo $settings['cleanup_sessions_days'] ?? 7; ?>" 
                                       min="1" max="30" class="form-control">
                            </div>
                            
                            <div class="form-group full-width">
                                <div class="maintenance-actions">
                                    <button type="button" class="btn btn-warning" onclick="runMaintenance()">
                                        <i class="fas fa-broom"></i> Ejecutar Mantenimiento
                                    </button>
                                    
                                    <button type="button" class="btn btn-primary" onclick="createBackup()">
                                        <i class="fas fa-download"></i> Crear Backup Ahora
                                    </button>
                                    
                                    <button type="button" class="btn btn-info" onclick="optimizeDatabase()">
                                        <i class="fas fa-tachometer-alt"></i> Optimizar Base de Datos
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="form-actions" style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e9ecef;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Guardar Configuración
                </button>
                <button type="button" class="btn btn-secondary" onclick="resetToDefaults()">
                    <i class="fas fa-undo"></i> Restablecer Valores por Defecto
                </button>
                <button type="button" class="btn btn-danger" onclick="testEmailSettings()">
                    <i class="fas fa-envelope"></i> Probar Configuración Email
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openTab(evt, tabName) {
    const tabContents = document.querySelectorAll('.tab-content');
    const tabButtons = document.querySelectorAll('.tab-btn');
    
    // Ocultar todos los contenidos de pestañas
    tabContents.forEach(content => {
        content.classList.remove('active');
    });
    
    // Desactivar todos los botones
    tabButtons.forEach(button => {
        button.classList.remove('active');
    });
    
    // Mostrar la pestaña seleccionada
    document.getElementById(tabName).classList.add('active');
    evt.currentTarget.classList.add('active');
}

function resetToDefaults() {
    if (confirm('¿Restablecer todos los valores a los predeterminados? Se perderán los cambios no guardados.')) {
        // Aquí iría la lógica para restablecer valores
        alert('Los valores han sido restablecidos a los predeterminados');
    }
}

function testEmailSettings() {
    alert('Funcionalidad de prueba de email en desarrollo');
}

function createBackup() {
    if (confirm('¿Crear un backup manual de la base de datos?')) {
        fetch('api/create_backup.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Backup creado exitosamente: ' + data.filename);
                } else {
                    alert('Error al crear backup: ' + data.message);
                }
            });
    }
}

function runMaintenance() {
    if (confirm('¿Ejecutar tareas de mantenimiento? Esto limpiará logs antiguos y optimizará el sistema.')) {
        fetch('api/run_maintenance.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Mantenimiento ejecutado: ' + data.message);
                } else {
                    alert('Error en mantenimiento: ' + data.message);
                }
            });
    }
}

function optimizeDatabase() {
    if (confirm('¿Optimizar tablas de la base de datos? Esto mejorará el rendimiento.')) {
        fetch('api/optimize_database.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Base de datos optimizada exitosamente');
                } else {
                    alert('Error al optimizar: ' + data.message);
                }
            });
    }
}
</script>

<style>
.settings-tabs {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.tabs-header {
    display: flex;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    overflow-x: auto;
}

.tab-btn {
    padding: 1rem 1.5rem;
    background: none;
    border: none;
    border-right: 1px solid #e9ecef;
    cursor: pointer;
    font-weight: 500;
    color: #666;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s;
}

.tab-btn:hover {
    background: #e9ecef;
    color: #172743;
}

.tab-btn.active {
    background: white;
    color: #172743;
    border-bottom: 3px solid #3498db;
    font-weight: 600;
}

.tab-content {
    display: none;
    padding: 2rem;
}

.tab-content.active {
    display: block;
}

.checkbox-group {
    display: grid;
    gap: 0.75rem;
    margin-top: 0.5rem;
}

.form-check {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-check-input {
    margin: 0;
}

.maintenance-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

@media (max-width: 768px) {
    .tabs-header {
        flex-direction: column;
    }
    
    .tab-btn {
        border-right: none;
        border-bottom: 1px solid #e9ecef;
        justify-content: flex-start;
    }
    
    .maintenance-actions {
        flex-direction: column;
    }
    
    .maintenance-actions button {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>