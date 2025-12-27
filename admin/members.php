<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/header.php';

// Agrega esta función
function calculateAge($birth_date) {
    if (empty($birth_date)) {
        return 0;
    }
    
    $birthDate = new DateTime($birth_date);
    $today = new DateTime('today');
    $age = $birthDate->diff($today)->y;
    
    return $age;
}

redirectIfNotLoggedIn();

    // ... resto del código
if (!hasPermission('admin')) {
    header("Location: ../access_denied.php");
    exit();
}

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;
$message = '';
$error = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete'])) {
        // Eliminar socio
        try {
            $stmt = $pdo->prepare("DELETE FROM members WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Socio eliminado correctamente";
        } catch(PDOException $e) {
            $error = "Error al eliminar socio: " . $e->getMessage();
        }
    } else {
        // Crear/Actualizar socio
        $data = [
            'first_name' => $_POST['first_name'],
            'last_name' => $_POST['last_name'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'],
            'birth_date' => $_POST['birth_date'],
            'gender' => $_POST['gender'],
            'address' => $_POST['address'],
            'emergency_contact' => $_POST['emergency_contact'],
            'emergency_phone' => $_POST['emergency_phone'],
            'join_date' => $_POST['join_date'],
            'status' => $_POST['status'],
            'notes' => $_POST['notes'],
            'created_by' => $_SESSION['user_id']
        ];
        
        try {
            if ($action == 'edit' && $id > 0) {
                $data['updated_at'] = date('Y-m-d H:i:s');
                $sql = "UPDATE members SET first_name=:first_name, last_name=:last_name, email=:email, 
                        phone=:phone, birth_date=:birth_date, gender=:gender, address=:address, 
                        emergency_contact=:emergency_contact, emergency_phone=:emergency_phone, 
                        join_date=:join_date, status=:status, notes=:notes, updated_at=:updated_at 
                        WHERE id = :id";
                $data['id'] = $id;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);
                $message = "Socio actualizado correctamente";
            } else {
                // Generar código de miembro
                $member_code = generateMemberCode($pdo);
                $data['member_code'] = $member_code;
                
                $sql = "INSERT INTO members (member_code, first_name, last_name, email, phone, 
                        birth_date, gender, address, emergency_contact, emergency_phone, 
                        join_date, status, notes, created_by) 
                        VALUES (:member_code, :first_name, :last_name, :email, :phone, 
                        :birth_date, :gender, :address, :emergency_contact, :emergency_phone, 
                        :join_date, :status, :notes, :created_by)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);
                $id = $pdo->lastInsertId();
                $message = "Socio creado correctamente con código: $member_code";
            }
        } catch(PDOException $e) {
            $error = "Error al guardar socio: " . $e->getMessage();
        }
    }
}

// Obtener datos del socio para editar
$member = null;
if ($action == 'edit' || $action == 'view') {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$id]);
    $member = $stmt->fetch();
}

// Obtener lista de socios
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$sql = "SELECT * FROM members WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR member_code LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $params = array_fill(0, 4, $search_term);
}
if ($status_filter) {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-users"></i> Gestión de Socios</h1>
            <div class="header-info">
                <span><i class="fas fa-filter"></i> Total: <?php echo count($members); ?> socios</span>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="?action=add" class="btn btn-sm btn-primary">
                <i class="fas fa-user-plus"></i> Nuevo Socio
            </a>
            <a href="members.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-list"></i> Ver Todos
            </a>
        </div>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success compact"><?php echo $message; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error compact"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($action == 'add' || $action == 'edit'): ?>
        <!-- Formulario de Socio -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-user"></i> <?php echo $action == 'edit' ? 'Editar Socio' : 'Nuevo Socio'; ?></h3>
                <a href="members.php" class="btn btn-sm btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
            
            <div class="card-body compact">
                <form method="POST" action="?action=<?php echo $action; ?>&id=<?php echo $id; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="first_name">Nombre *</label>
                            <input type="text" id="first_name" name="first_name" 
                                   value="<?php echo htmlspecialchars($member['first_name'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name">Apellido *</label>
                            <input type="text" id="last_name" name="last_name" 
                                   value="<?php echo htmlspecialchars($member['last_name'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Teléfono *</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($member['phone'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="birth_date">Fecha de Nacimiento</label>
                            <input type="date" id="birth_date" name="birth_date" 
                                   value="<?php echo $member['birth_date'] ?? ''; ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="gender">Género</label>
                            <select id="gender" name="gender" class="form-control">
                                <option value="male" <?php echo ($member['gender'] ?? 'male') == 'male' ? 'selected' : ''; ?>>Masculino</option>
                                <option value="female" <?php echo ($member['gender'] ?? '') == 'female' ? 'selected' : ''; ?>>Femenino</option>
                                <option value="other" <?php echo ($member['gender'] ?? '') == 'other' ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="address">Dirección</label>
                            <textarea id="address" name="address" class="form-control" rows="2"><?php echo htmlspecialchars($member['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="emergency_contact">Contacto de Emergencia</label>
                            <input type="text" id="emergency_contact" name="emergency_contact" 
                                   value="<?php echo htmlspecialchars($member['emergency_contact'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="emergency_phone">Teléfono Emergencia</label>
                            <input type="tel" id="emergency_phone" name="emergency_phone" 
                                   value="<?php echo htmlspecialchars($member['emergency_phone'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="join_date">Fecha de Ingreso *</label>
                            <input type="date" id="join_date" name="join_date" 
                                   value="<?php echo $member['join_date'] ?? date('Y-m-d'); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Estado *</label>
                            <select id="status" name="status" required class="form-control">
                                <option value="active" <?php echo ($member['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactive" <?php echo ($member['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                                <option value="frozen" <?php echo ($member['status'] ?? '') == 'frozen' ? 'selected' : ''; ?>>Congelado</option>
                                <option value="cancelled" <?php echo ($member['status'] ?? '') == 'cancelled' ? 'selected' : ''; ?>>Cancelado</option>
                            </select>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="notes">Notas</label>
                            <textarea id="notes" name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($member['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                        <a href="members.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
    <?php elseif ($action == 'view' && $member): ?>
        <!-- Vista detallada del socio -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-id-card"></i> Perfil del Socio</h3>
                <div>
                    <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-edit"></i> Editar
                    </a>
                    <a href="members.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            
            <div class="card-body compact">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <div class="avatar-large">
                            <?php echo strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1)); ?>
                        </div>
                    </div>
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></h2>
                        <div class="profile-details">
                            <span class="badge status-<?php echo $member['status']; ?>"><?php echo $member['status']; ?></span>
                            <span><i class="fas fa-id-badge"></i> Código: <?php echo $member['member_code']; ?></span>
                            <span><i class="fas fa-calendar"></i> Ingreso: <?php echo date('d/m/Y', strtotime($member['join_date'])); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="profile-grid">
                    <div class="info-section">
                        <h4><i class="fas fa-info-circle"></i> Información Personal</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Email:</label>
                                <span><?php echo $member['email'] ? htmlspecialchars($member['email']) : '<em>No registrado</em>'; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Teléfono:</label>
                                <span><?php echo htmlspecialchars($member['phone']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Fecha Nacimiento:</label>
                                <span><?php echo $member['birth_date'] ? date('d/m/Y', strtotime($member['birth_date'])) : '<em>No registrada</em>'; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Género:</label>
                                <span><?php echo ucfirst($member['gender']); ?></span>
                            </div>
                            <div class="info-item full-width">
                                <label>Dirección:</label>
                                <span><?php echo $member['address'] ? nl2br(htmlspecialchars($member['address'])) : '<em>No registrada</em>'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="info-section">
                        <h4><i class="fas fa-exclamation-triangle"></i> Contacto de Emergencia</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Nombre:</label>
                                <span><?php echo $member['emergency_contact'] ? htmlspecialchars($member['emergency_contact']) : '<em>No registrado</em>'; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Teléfono:</label>
                                <span><?php echo $member['emergency_phone'] ? htmlspecialchars($member['emergency_phone']) : '<em>No registrado</em>'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($member['notes']): ?>
                    <div class="info-section full-width">
                        <h4><i class="fas fa-sticky-note"></i> Notas</h4>
                        <div class="notes-content">
                            <?php echo nl2br(htmlspecialchars($member['notes'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        <!-- Lista de Socios -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-list"></i> Lista de Socios</h3>
                
                <form method="GET" action="members.php" class="search-form">
                    <div class="search-group">
                        <input type="text" name="search" placeholder="Buscar socio..." 
                               value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        <select name="status" class="form-control">
                            <option value="">Todos los estados</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Activo</option>
                            <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                            <option value="frozen" <?php echo $status_filter == 'frozen' ? 'selected' : ''; ?>>Congelado</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelado</option>
                        </select>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="card-body compact">
                <?php if (count($members) > 0): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Nombre Completo</th>
                                    <th>Email</th>
                                    <th>Teléfono</th>
                                    <th>Fecha Ingreso</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($members as $m): ?>
                                <tr>
                                    <td><strong><?php echo $m['member_code']; ?></strong></td>
                                    <td>
                                        <div class="member-info">
                                            <div class="member-avatar-small">
                                                <?php echo strtoupper(substr($m['first_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div><?php echo htmlspecialchars($m['first_name'] . ' ' . $m['last_name']); ?></div>
                                                <small class="text-muted"><?php echo calculateAge($m['birth_date']) ? calculateAge($m['birth_date']) . ' años' : ''; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $m['email'] ?: '<em>N/A</em>'; ?></td>
                                    <td><?php echo htmlspecialchars($m['phone']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($m['join_date'])); ?></td>
                                    <td>
                                        <span class="badge status-<?php echo $m['status']; ?>">
                                            <?php echo $m['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?action=view&id=<?php echo $m['id']; ?>" 
                                               class="btn-action btn-view" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?action=edit&id=<?php echo $m['id']; ?>" 
                                               class="btn-action btn-edit" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="?action=delete&id=<?php echo $m['id']; ?>" 
                                                  class="d-inline" onsubmit="return confirm('¿Eliminar este socio?');">
                                                <button type="submit" name="delete" class="btn-action btn-delete" title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state compact">
                        <i class="fas fa-users-slash"></i>
                        <p>No se encontraron socios</p>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Agregar Primer Socio
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
/* Estilos para miembros */
.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-control {
    width: 100%;
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 0.95rem;
}

.form-control:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 1.5rem;
    padding-top: 1rem;
    border-top: 1px solid #e9ecef;
}

/* Perfil */
.profile-header {
    display: flex;
    align-items: center;
    gap: 2rem;
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: 1px solid #e9ecef;
}

.avatar-large {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, #3498db, #2ecc71);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: bold;
}

.profile-info h2 {
    margin: 0 0 0.5rem;
    color: #172743;
}

.profile-details {
    display: flex;
    gap: 1.5rem;
    flex-wrap: wrap;
    font-size: 0.9rem;
    color: #666;
}

.profile-grid {
    display: grid;
    gap: 1.5rem;
}

.info-section {
    background: #f8f9fa;
    padding: 1.25rem;
    border-radius: 8px;
}

.info-section h4 {
    margin: 0 0 1rem;
    color: #172743;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1rem;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-item label {
    font-weight: 600;
    font-size: 0.85rem;
    color: #666;
}

.info-item span {
    color: #172743;
    font-size: 0.95rem;
}

.info-item.full-width {
    grid-column: 1 / -1;
}

.notes-content {
    background: white;
    padding: 1rem;
    border-radius: 6px;
    border: 1px solid #e9ecef;
    font-size: 0.95rem;
    line-height: 1.6;
}

/* Tabla */
.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}

.data-table th {
    background: #f8f9fa;
    padding: 0.75rem;
    text-align: left;
    font-weight: 600;
    color: #172743;
    border-bottom: 2px solid #e9ecef;
}

.data-table td {
    padding: 0.75rem;
    border-bottom: 1px solid #e9ecef;
}

.data-table tr:hover {
    background: #f8f9fa;
}

.member-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.member-avatar-small {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #3498db;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 0.9rem;
    flex-shrink: 0;
}

.action-buttons {
    display: flex;
    gap: 5px;
}

.btn-action {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    color: white;
    border: none;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-view { background: #3498db; }
.btn-edit { background: #f39c12; }
.btn-delete { background: #e74c3c; }

.btn-action:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

/* Busqueda */
.search-form {
    flex: 1;
    max-width: 600px;
}

.search-group {
    display: flex;
    gap: 10px;
    align-items: center;
}

.search-group input,
.search-group select {
    flex: 1;
    min-width: 150px;
}
</style>

<?php include '../includes/footer.php'; ?>