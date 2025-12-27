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
$member = null;

// Procesar check-in/check-out
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $member_code = trim($_POST['member_code']);
    $action = $_POST['action'];
    
    try {
        // Buscar socio por código
        $stmt = $pdo->prepare("SELECT * FROM members WHERE member_code = ? AND status = 'active'");
        $stmt->execute([$member_code]);
        $member = $stmt->fetch();
        
        if (!$member) {
            $error = "Socio no encontrado o inactivo";
        } else {
            // Verificar membresía activa
            $stmt = $pdo->prepare("SELECT * FROM memberships WHERE member_id = ? AND status = 'active' AND end_date >= CURDATE()");
            $stmt->execute([$member['id']]);
            $membership = $stmt->fetch();
            
            if (!$membership) {
                $error = "El socio no tiene membresía activa";
            } else {
                if ($action == 'checkin') {
                    // Verificar si ya tiene check-in sin check-out
                    $stmt = $pdo->prepare("SELECT * FROM check_ins WHERE member_id = ? AND check_out_time IS NULL");
                    $stmt->execute([$member['id']]);
                    $existing_checkin = $stmt->fetch();
                    
                    if ($existing_checkin) {
                        $error = "El socio ya tiene un check-in activo";
                    } else {
                        // Registrar check-in
                        $stmt = $pdo->prepare("INSERT INTO check_ins (member_id, recorded_by) VALUES (?, ?)");
                        $stmt->execute([$member['id'], $_SESSION['user_id']]);
                        $message = "Check-in registrado exitosamente";
                    }
                } elseif ($action == 'checkout') {
                    // Buscar check-in activo
                    $stmt = $pdo->prepare("SELECT * FROM check_ins WHERE member_id = ? AND check_out_time IS NULL ORDER BY check_in_time DESC LIMIT 1");
                    $stmt->execute([$member['id']]);
                    $active_checkin = $stmt->fetch();
                    
                    if (!$active_checkin) {
                        $error = "No hay check-in activo para este socio";
                    } else {
                        // Registrar check-out
                        $stmt = $pdo->prepare("UPDATE check_ins SET check_out_time = NOW() WHERE id = ?");
                        $stmt->execute([$active_checkin['id']]);
                        $message = "Check-out registrado exitosamente";
                    }
                }
            }
        }
    } catch(PDOException $e) {
        $error = "Error al procesar: " . $e->getMessage();
    }
}

// Obtener check-ins activos (sin check-out)
$stmt = $pdo->query("SELECT ci.*, m.first_name, m.last_name, m.member_code 
    FROM check_ins ci
    JOIN members m ON ci.member_id = m.id
    WHERE ci.check_out_time IS NULL
    ORDER BY ci.check_in_time DESC");
$active_checkins = $stmt->fetchAll();

// Obtener check-ins de hoy
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT ci.*, m.first_name, m.last_name, m.member_code 
    FROM check_ins ci
    JOIN members m ON ci.member_id = m.id
    WHERE DATE(ci.check_in_time) = ?
    ORDER BY ci.check_in_time DESC");
$stmt->execute([$today]);
$today_checkins = $stmt->fetchAll();
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-sign-in-alt"></i> Sistema de Check-in</h1>
            <div class="header-info">
                <span><i class="fas fa-user-clock"></i> En gimnasio: <?php echo count($active_checkins); ?></span>
                <span><i class="fas fa-calendar-day"></i> Hoy: <?php echo count($today_checkins); ?></span>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="members.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-users"></i> Ver Socios
            </a>
        </div>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success compact"><?php echo $message; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error compact"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="main-grid">
        <!-- Columna izquierda: Scanner/Formulario -->
        <div class="main-col">
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-qrcode"></i> Check-in/Check-out</h3>
                </div>
                <div class="card-body compact">
                    <form method="POST" action="" id="checkinForm" autocomplete="off">
                        <div class="form-group">
                            <label for="member_code">Código del Socio</label>
                            <div class="input-group">
                                <input type="text" id="member_code" name="member_code" 
                                       class="form-control" placeholder="MEM001 o código QR" 
                                       required autofocus>
                                <button type="button" class="btn btn-primary" onclick="startScanner()">
                                    <i class="fas fa-camera"></i> Escanear QR
                                </button>
                            </div>
                            <small class="text-muted">Ingresa el código del socio o escanea su código QR</small>
                        </div>
                        
                        <div class="action-buttons" style="margin-top: 1.5rem;">
                            <button type="submit" name="action" value="checkin" class="btn btn-success btn-lg">
                                <i class="fas fa-sign-in-alt"></i> Check-in
                            </button>
                            <button type="submit" name="action" value="checkout" class="btn btn-warning btn-lg">
                                <i class="fas fa-sign-out-alt"></i> Check-out
                            </button>
                        </div>
                    </form>
                    
                    <!-- Información del socio (se llena dinámicamente) -->
                    <div id="memberInfo" style="margin-top: 2rem; display: none;">
                        <h4><i class="fas fa-user"></i> Información del Socio</h4>
                        <div class="member-card" id="memberCard">
                            <!-- Se llena con JavaScript -->
                        </div>
                    </div>
                    
                    <!-- Lector QR (oculto por defecto) -->
                    <div id="qrScanner" style="margin-top: 1rem; display: none;">
                        <div id="reader" style="width: 100%;"></div>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="stopScanner()">
                            <i class="fas fa-times"></i> Cerrar scanner
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Check-ins de hoy -->
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-history"></i> Check-ins de Hoy</h3>
                    <span class="badge badge-primary"><?php echo count($today_checkins); ?></span>
                </div>
                <div class="card-body compact">
                    <?php if (count($today_checkins) > 0): ?>
                        <div class="compact-list">
                            <?php foreach($today_checkins as $checkin): ?>
                                <div class="list-item">
                                    <div class="item-avatar">
                                        <?php echo strtoupper(substr($checkin['first_name'], 0, 1)); ?>
                                    </div>
                                    <div class="item-content">
                                        <div class="item-title"><?php echo htmlspecialchars($checkin['first_name'] . ' ' . $checkin['last_name']); ?></div>
                                        <div class="item-subtitle">
                                            <?php echo $checkin['member_code']; ?> • 
                                            <?php echo date('H:i', strtotime($checkin['check_in_time'])); ?>
                                            <?php if ($checkin['check_out_time']): ?>
                                                - <?php echo date('H:i', strtotime($checkin['check_out_time'])); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="item-badge">
                                        <?php if (!$checkin['check_out_time']): ?>
                                            <span class="badge badge-sm badge-success">
                                                <i class="fas fa-circle"></i> Activo
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-sm badge-secondary">
                                                Finalizado
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state compact">
                            <i class="fas fa-sign-in-alt"></i>
                            <p>No hay check-ins hoy</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Columna derecha: Check-ins activos -->
        <div class="main-col">
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-user-clock"></i> Socios en el Gimnasio</h3>
                    <span class="badge badge-warning"><?php echo count($active_checkins); ?></span>
                </div>
                <div class="card-body compact">
                    <?php if (count($active_checkins) > 0): ?>
                        <div class="compact-list">
                            <?php foreach($active_checkins as $checkin): 
                                $duration = '';
                                $start = new DateTime($checkin['check_in_time']);
                                $now = new DateTime();
                                $interval = $start->diff($now);
                                $duration = $interval->format('%H:%I');
                            ?>
                                <div class="list-item">
                                    <div class="item-avatar">
                                        <?php echo strtoupper(substr($checkin['first_name'], 0, 1)); ?>
                                    </div>
                                    <div class="item-content">
                                        <div class="item-title"><?php echo htmlspecialchars($checkin['first_name'] . ' ' . $checkin['last_name']); ?></div>
                                        <div class="item-subtitle">
                                            <?php echo $checkin['member_code']; ?> • 
                                            Entrada: <?php echo date('H:i', strtotime($checkin['check_in_time'])); ?>
                                        </div>
                                        <div class="item-time">
                                            <small class="text-muted">
                                                <i class="fas fa-clock"></i> Tiempo: <?php echo $duration; ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="item-actions">
                                        <form method="POST" action="" class="d-inline">
                                            <input type="hidden" name="member_code" value="<?php echo $checkin['member_code']; ?>">
                                            <button type="submit" name="action" value="checkout" class="btn btn-sm btn-warning">
                                                <i class="fas fa-sign-out-alt"></i> Check-out
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state compact">
                            <i class="fas fa-users-slash"></i>
                            <p>No hay socios en el gimnasio</p>
                            <small class="text-muted">Los socios aparecerán aquí cuando hagan check-in</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Estadísticas rápidas -->
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-chart-bar"></i> Estadísticas de Asistencia</h3>
                </div>
                <div class="card-body compact">
                    <div class="stats-mini">
                        <?php 
                        // Obtener estadísticas
                        $stmt = $pdo->prepare("SELECT 
                            COUNT(DISTINCT member_id) as unique_members,
                            COUNT(*) as total_checkins
                            FROM check_ins 
                            WHERE DATE(check_in_time) = ?");
                        $stmt->execute([$today]);
                        $stats = $stmt->fetch();
                        
                        // Promedio de tiempo
                        $stmt = $pdo->query("SELECT AVG(TIMESTAMPDIFF(MINUTE, check_in_time, check_out_time)) as avg_time 
                            FROM check_ins 
                            WHERE check_out_time IS NOT NULL 
                            AND DATE(check_in_time) = CURDATE()");
                        $avg_time = $stmt->fetch();
                        ?>
                        
                        <div class="stat-mini">
                            <div class="stat-mini-icon" style="background: #3498db;">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-mini-content">
                                <div class="stat-mini-value"><?php echo $stats['unique_members'] ?? 0; ?></div>
                                <div class="stat-mini-label">Socios únicos hoy</div>
                            </div>
                        </div>
                        
                        <div class="stat-mini">
                            <div class="stat-mini-icon" style="background: #2ecc71;">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                            <div class="stat-mini-content">
                                <div class="stat-mini-value"><?php echo $stats['total_checkins'] ?? 0; ?></div>
                                <div class="stat-mini-label">Total check-ins</div>
                            </div>
                        </div>
                        
                        <div class="stat-mini">
                            <div class="stat-mini-icon" style="background: #f39c12;">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-mini-content">
                                <div class="stat-mini-value"><?php echo round($avg_time['avg_time'] ?? 0); ?> min</div>
                                <div class="stat-mini-label">Tiempo promedio</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Check-in rápido por nombre -->
            <div class="card compact">
                <div class="card-header compact">
                    <h3><i class="fas fa-search"></i> Búsqueda Rápida</h3>
                </div>
                <div class="card-body compact">
                    <div class="form-group">
                        <input type="text" id="quickSearch" class="form-control" 
                               placeholder="Buscar socio por nombre..." 
                               onkeyup="quickSearchMembers(this.value)">
                    </div>
                    
                    <div id="searchResults" class="search-results" style="display: none;">
                        <!-- Resultados de búsqueda -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Incluir HTML5 QR Code Scanner -->
<script src="https://unpkg.com/html5-qrcode"></script>

<script>
let html5QrCode = null;

function startScanner() {
    const scannerDiv = document.getElementById('qrScanner');
    scannerDiv.style.display = 'block';
    
    html5QrCode = new Html5Qrcode("reader");
    
    const qrCodeSuccessCallback = (decodedText, decodedResult) => {
        // Detener scanner
        html5QrCode.stop().then(() => {
            scannerDiv.style.display = 'none';
        });
        
        // Llenar el campo de código
        document.getElementById('member_code').value = decodedText;
        
        // Buscar información del socio
        fetchMemberInfo(decodedText);
        
        // Enfocar el botón de check-in
        document.querySelector('button[value="checkin"]').focus();
    };
    
    const config = { fps: 10, qrbox: { width: 250, height: 250 } };
    
    html5QrCode.start({ facingMode: "environment" }, config, qrCodeSuccessCallback);
}

function stopScanner() {
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            document.getElementById('qrScanner').style.display = 'none';
        });
    }
}

// Buscar información del socio mientras se escribe
document.getElementById('member_code').addEventListener('input', function(e) {
    const code = e.target.value.trim();
    if (code.length >= 3) {
        fetchMemberInfo(code);
    } else {
        document.getElementById('memberInfo').style.display = 'none';
    }
});

function fetchMemberInfo(memberCode) {
    if (!memberCode) return;
    
    fetch(`api/get_member_info.php?code=${encodeURIComponent(memberCode)}`)
        .then(response => response.json())
        .then(data => {
            const memberInfo = document.getElementById('memberInfo');
            const memberCard = document.getElementById('memberCard');
            
            if (data.success && data.member) {
                memberInfo.style.display = 'block';
                
                const membershipStatus = data.membership ? 
                    `<span class="badge status-active">Membresía activa</span>` :
                    `<span class="badge status-inactive">Sin membresía activa</span>`;
                
                memberCard.innerHTML = `
                    <div class="member-info-header">
                        <div class="member-avatar">
                            ${data.member.first_name.charAt(0)}${data.member.last_name.charAt(0)}
                        </div>
                        <div class="member-details">
                            <h5>${data.member.first_name} ${data.member.last_name}</h5>
                            <div class="member-meta">
                                <span>Código: ${data.member.member_code}</span>
                                ${membershipStatus}
                            </div>
                        </div>
                    </div>
                    ${data.membership ? `
                    <div class="membership-info">
                        <small>Membresía: ${data.membership.type_name}</small><br>
                        <small>Vence: ${data.membership.end_date}</small>
                    </div>
                    ` : ''}
                `;
            } else {
                memberInfo.style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Búsqueda rápida de socios
function quickSearchMembers(query) {
    const resultsDiv = document.getElementById('searchResults');
    
    if (query.length < 2) {
        resultsDiv.style.display = 'none';
        return;
    }
    
    fetch(`api/search_members.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.members.length > 0) {
                let html = '<div class="compact-list">';
                
                data.members.forEach(member => {
                    html += `
                    <div class="list-item clickable" onclick="selectMember('${member.member_code}')">
                        <div class="item-avatar">
                            ${member.first_name.charAt(0)}
                        </div>
                        <div class="item-content">
                            <div class="item-title">${member.first_name} ${member.last_name}</div>
                            <div class="item-subtitle">
                                ${member.member_code}
                            </div>
                        </div>
                    </div>
                    `;
                });
                
                html += '</div>';
                resultsDiv.innerHTML = html;
                resultsDiv.style.display = 'block';
            } else {
                resultsDiv.innerHTML = '<div class="empty-state small"><p>No se encontraron socios</p></div>';
                resultsDiv.style.display = 'block';
            }
        });
}

function selectMember(memberCode) {
    document.getElementById('member_code').value = memberCode;
    document.getElementById('searchResults').style.display = 'none';
    fetchMemberInfo(memberCode);
    document.getElementById('member_code').focus();
}

// Enfocar campo de código al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('member_code').focus();
});

// Prevenir recarga del formulario
document.getElementById('checkinForm').addEventListener('submit', function(e) {
    e.preventDefault();
    this.submit();
});
</script>

<style>
.action-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
}

.btn-lg {
    padding: 1rem 2rem;
    font-size: 1.1rem;
    min-width: 150px;
}

.member-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1.25rem;
    margin-top: 1rem;
}

.member-info-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.member-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #3498db, #2ecc71);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.2rem;
}

.member-details h5 {
    margin: 0 0 0.5rem;
    color: #172743;
}

.member-meta {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    font-size: 0.9rem;
}

.membership-info {
    border-top: 1px solid #e9ecef;
    padding-top: 1rem;
    margin-top: 1rem;
    font-size: 0.9rem;
    color: #666;
}

.stats-mini {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
}

.stat-mini {
    text-align: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.stat-mini-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    margin: 0 auto 0.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    color: white;
}

.stat-mini-value {
    font-size: 1.5rem;
    font-weight: bold;
    color: #172743;
    margin-bottom: 0.25rem;
}

.stat-mini-label {
    font-size: 0.8rem;
    color: #666;
}

.search-results {
    position: absolute;
    z-index: 1000;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    margin-top: 0.5rem;
    max-height: 300px;
    overflow-y: auto;
    width: calc(100% - 2rem);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.clickable {
    cursor: pointer;
}

.clickable:hover {
    background: #e9ecef;
}

.item-time {
    margin-top: 0.25rem;
    font-size: 0.85rem;
}

.item-actions {
    flex-shrink: 0;
}

.input-group {
    display: flex;
    gap: 0.5rem;
}

.input-group .form-control {
    flex: 1;
}

.empty-state.small {
    padding: 1rem;
    font-size: 0.9rem;
}

.empty-state.small i {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
}

@media (max-width: 768px) {
    .stats-mini {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .btn-lg {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>