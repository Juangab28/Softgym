<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/header.php';

redirectIfNotLoggedIn();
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
        try {
            // No permitir eliminar al usuario actual
            if ($id == $_SESSION['user_id']) {
                $error = "No puedes eliminar tu propio usuario";
            } else {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $message = "Usuario eliminado correctamente";
            }
        } catch(PDOException $e) {
            $error = "Error al eliminar usuario: " . $e->getMessage();
        }
    } elseif (isset($_POST['change_status'])) {
        $status = $_POST['status'];
        try {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            $message = "Estado del usuario actualizado";
        } catch(PDOException $e) {
            $error = "Error al actualizar estado: " . $e->getMessage();
        }
    } else {
        // Crear/Actualizar usuario
        $data = [
            'username' => $_POST['username'],
            'email' => $_POST['email'],
            'full_name' => $_POST['full_name'],
            'phone' => $_POST['phone'],
            'role' => $_POST['role'],
            'status' => $_POST['status']
        ];
        
        try {
            if ($action == 'edit' && $id > 0) {
                // Actualizar usuario
                if (!empty($_POST['password'])) {
                    $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET username=:username, email=:email, full_name=:full_name, 
                            phone=:phone, role=:role, status=:status, password=:password WHERE id = :id";
                } else {
                    $sql = "UPDATE users SET username=:username, email=:email, full_name=:full_name, 
                            phone=:phone, role=:role, status=:status WHERE id = :id";
                }
                $data['id'] = $id;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);
                $message = "Usuario actualizado correctamente";
            } else {
                // Crear nuevo usuario
                if (empty($_POST['password'])) {
                    $error = "La contraseña es obligatoria para nuevos usuarios";
                } else {
                    $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    
                    $sql = "INSERT INTO users (username, email, full_name, phone, role, status, password) 
                            VALUES (:username, :email, :full_name, :phone, :role, :status, :password)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($data);
                    $id = $pdo->lastInsertId();
                    $message = "Usuario creado correctamente";
                }
            }
        } catch(PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "El nombre de usuario o email ya existe";
            } else {
                $error = "Error al guardar usuario: " . $e->getMessage();
            }
        }
    }
}

// Obtener datos del usuario para editar
$user = null;
if ($action == 'edit' || $action == 'view') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
}

// Obtener lista de usuarios
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $params = array_fill(0, 3, $search_term);
}

if ($role_filter) {
    $sql .= " AND role = ?";
    $params[] = $role_filter;
}

if ($status_filter) {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Contar usuarios por rol
$role_counts = [
    'admin' => 0,
    'trainer' => 0,
    'receptionist' => 0
];
foreach ($users as $u) {
    if (isset($role_counts[$u['role']])) {
        $role_counts[$u['role']]++;
    }
}
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-users-cog"></i> Usuarios del Sistema</h1>
            <div class="header-info">
                <span><i class="fas fa-user-shield"></i> Administradores: <?php echo $role_counts['admin']; ?></span>
                <span><i class="fas fa-user-tie"></i> Entrenadores: <?php echo $role_counts['trainer']; ?></span>
                <span><i class="fas fa-concierge-bell"></i> Recepcionistas: <?php echo $role_counts['receptionist']; ?></span>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="?action=add" class="btn btn-sm btn-primary">
                <i class="fas fa-user-plus"></i> Nuevo Usuario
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
        <!-- Formulario de Usuario -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-user-edit"></i> <?php echo $action == 'edit' ? 'Editar Usuario' : 'Nuevo Usuario'; ?></h3>
                <a href="users.php" class="btn btn-sm btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
            
            <div class="card-body compact">
                <form method="POST" action="?action=<?php echo $action; ?>&id=<?php echo $id; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="username">Nombre de Usuario *</label>
                            <input type="text" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" 
                                   required class="form-control" <?php echo $action == 'edit' ? 'readonly' : ''; ?>>
                            <small class="text-muted">No se puede cambiar después de creado</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="full_name">Nombre Completo *</label>
                            <input type="text" id="full_name" name="full_name" 
                                   value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Teléfono</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="role">Rol *</label>
                            <select id="role" name="role" required class="form-control">
                                <option value="admin" <?php echo ($user['role'] ?? '') == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                <option value="trainer" <?php echo ($user['role'] ?? '') == 'trainer' ? 'selected' : ''; ?>>Entrenador</option>
                                <option value="receptionist" <?php echo ($user['role'] ?? '') == 'receptionist' ? 'selected' : ''; ?>>Recepcionista</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Estado *</label>
                            <select id="status" name="status" required class="form-control">
                                <option value="active" <?php echo ($user['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactive" <?php echo ($user['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                                <option value="suspended" <?php echo ($user['status'] ?? '') == 'suspended' ? 'selected' : ''; ?>>Suspendido</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="password"><?php echo $action == 'edit' ? 'Nueva Contraseña' : 'Contraseña *'; ?></label>
                            <input type="password" id="password" name="password" 
                                   class="form-control" <?php echo $action == 'add' ? 'required' : ''; ?>>
                            <small class="text-muted">
                                <?php echo $action == 'edit' ? 'Dejar en blanco para mantener la actual' : 'Mínimo 6 caracteres'; ?>
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirmar Contraseña</label>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                        <a href="users.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
                
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const password = document.getElementById('password');
                    const confirmPassword = document.getElementById('confirm_password');
                    
                    function validatePassword() {
                        if (password.value !== confirmPassword.value) {
                            confirmPassword.setCustomValidity("Las contraseñas no coinciden");
                        } else {
                            confirmPassword.setCustomValidity('');
                        }
                    }
                    
                    password.addEventListener('change', validatePassword);
                    confirmPassword.addEventListener('keyup', validatePassword);
                });
                </script>
            </div>
        </div>
        
    <?php elseif ($action == 'view' && $user): ?>
        <!-- Vista detallada del usuario -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-user-circle"></i> Perfil de Usuario</h3>
                <div>
                    <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-edit"></i> Editar
                    </a>
                    <a href="users.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            
            <div class="card-body compact">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <div class="avatar-large">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </div>
                    </div>
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                        <div class="profile-details">
                            <span class="badge role-<?php echo $user['role']; ?>">
                                <?php 
                                $role_names = [
                                    'admin' => 'Administrador',
                                    'trainer' => 'Entrenador', 
                                    'receptionist' => 'Recepcionista'
                                ];
                                echo $role_names[$user['role']] ?? ucfirst($user['role']);
                                ?>
                            </span>
                            <span class="badge status-<?php echo $user['status']; ?>">
                                <?php echo $user['status']; ?>
                            </span>
                            <span><i class="fas fa-user"></i> <?php echo $user['username']; ?></span>
                            <span><i class="fas fa-calendar"></i> Registro: <?php echo date('d/m/Y', strtotime($user['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="profile-grid">
                    <div class="info-section">
                        <h4><i class="fas fa-info-circle"></i> Información de Contacto</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Email:</label>
                                <span><?php echo htmlspecialchars($user['email']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Teléfono:</label>
                                <span><?php echo $user['phone'] ? htmlspecialchars($user['phone']) : '<em>No registrado</em>'; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Último Login:</label>
                                <span><?php echo $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : '<em>Nunca</em>'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="info-section">
                        <h4><i class="fas fa-shield-alt"></i> Información de Seguridad</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Contraseña:</label>
                                <span>••••••••</span>
                            </div>
                            <div class="info-item">
                                <label>ID de Usuario:</label>
                                <span><?php echo $user['id']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Acciones rápidas -->
                    <div class="info-section full-width">
                        <h4><i class="fas fa-bolt"></i> Acciones Rápidas</h4>
                        <div class="quick-actions">
                            <form method="POST" action="?action=change_status&id=<?php echo $user['id']; ?>" class="d-inline">
                                <select name="status" class="form-control-sm" onchange="this.form.submit()">
                                    <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Activar</option>
                                    <option value="inactive" <?php echo $user['status'] == 'inactive' ? 'selected' : ''; ?>>Inactivar</option>
                                    <option value="suspended" <?php echo $user['status'] == 'suspended' ? 'selected' : ''; ?>>Suspender</option>
                                </select>
                            </form>
                            <a href="reset_password.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">
                                <i class="fas fa-key"></i> Resetear Contraseña
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        <!-- Filtros -->
        <div class="card compact" style="margin-bottom: 1.5rem;">
            <div class="card-body compact">
                <form method="GET" action="users.php" class="search-form">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Buscar usuario..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        </div>
                        
                        <div class="filter-group">
                            <select name="role" class="form-control">
                                <option value="">Todos los roles</option>
                                <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                <option value="trainer" <?php echo $role_filter == 'trainer' ? 'selected' : ''; ?>>Entrenador</option>
                                <option value="receptionist" <?php echo $role_filter == 'receptionist' ? 'selected' : ''; ?>>Recepcionista</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <select name="status" class="form-control">
                                <option value="">Todos los estados</option>
                                <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                                <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>Suspendido</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filtrar
                            </button>
                            <a href="users.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Lista de Usuarios -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-list"></i> Lista de Usuarios</h3>
                <span class="badge badge-primary">Total: <?php echo count($users); ?></span>
            </div>
            
            <div class="card-body compact">
                <?php if (count($users) > 0): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Usuario</th>
                                    <th>Nombre Completo</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th>Email</th>
                                    <th>Último Login</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $u): ?>
                                <tr>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar-small">
                                                <?php echo strtoupper(substr($u['full_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                    <td>
                                        <span class="badge role-<?php echo $u['role']; ?>">
                                            <?php 
                                            $role_names = [
                                                'admin' => 'Admin',
                                                'trainer' => 'Entrenador',
                                                'receptionist' => 'Recepción'
                                            ];
                                            echo $role_names[$u['role']] ?? ucfirst($u['role']);
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge status-<?php echo $u['status']; ?>">
                                            <?php echo $u['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td>
                                        <?php if ($u['last_login']): ?>
                                            <?php echo date('d/m/Y', strtotime($u['last_login'])); ?><br>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($u['last_login'])); ?></small>
                                        <?php else: ?>
                                            <em class="text-muted">Nunca</em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?action=view&id=<?php echo $u['id']; ?>" 
                                               class="btn-action btn-view" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?action=edit&id=<?php echo $u['id']; ?>" 
                                               class="btn-action btn-edit" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                                <form method="POST" action="?action=delete&id=<?php echo $u['id']; ?>" 
                                                      class="d-inline" onsubmit="return confirm('¿Eliminar este usuario?');">
                                                    <button type="submit" name="delete" class="btn-action btn-delete" title="Eliminar">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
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
                        <p>No se encontraron usuarios</p>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Agregar Primer Usuario
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.filter-grid {
    display: grid;
    grid-template-columns: 1fr auto auto auto;
    gap: 1rem;
    align-items: center;
}

@media (max-width: 768px) {
    .filter-grid {
        grid-template-columns: 1fr;
    }
}

.role-admin {
    background: #3498db;
    color: white;
}

.role-trainer {
    background: #2ecc71;
    color: white;
}

.role-receptionist {
    background: #f39c12;
    color: white;
}

.quick-actions {
    display: flex;
    gap: 1rem;
    align-items: center;
    flex-wrap: wrap;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-avatar-small {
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
}
</style>

<?php include '../includes/footer.php'; ?>