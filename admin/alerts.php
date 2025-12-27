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
            // Verificar si el entrenador tiene clases asignadas
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE trainer_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                $error = "No se puede eliminar: El entrenador tiene clases asignadas";
            } else {
                // Cambiar estado del usuario a inactivo en lugar de eliminar
                $stmt = $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = ? AND role = 'trainer'");
                $stmt->execute([$id]);
                $message = "Entrenador desactivado";
            }
        } catch(PDOException $e) {
            $error = "Error al eliminar entrenador: " . $e->getMessage();
        }
    } elseif (isset($_POST['change_status'])) {
        $status = $_POST['status'];
        try {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'trainer'");
            $stmt->execute([$status, $id]);
            $message = "Estado del entrenador actualizado";
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        // Crear/Actualizar entrenador
        $data = [
            'username' => $_POST['username'],
            'email' => $_POST['email'],
            'full_name' => $_POST['full_name'],
            'phone' => $_POST['phone'],
            'specialty' => $_POST['specialty'],
            'experience_years' => $_POST['experience_years'] ?: null,
            'hourly_rate' => $_POST['hourly_rate'] ?: null,
            'status' => $_POST['status']
        ];
        
        try {
            if ($action == 'edit' && $id > 0) {
                // Actualizar usuario
                if (!empty($_POST['password'])) {
                    $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET username=:username, email=:email, full_name=:full_name, 
                            phone=:phone, password=:password, status=:status WHERE id = :id";
                } else {
                    $sql = "UPDATE users SET username=:username, email=:email, full_name=:full_name, 
                            phone=:phone, status=:status WHERE id = :id";
                }
                $data['id'] = $id;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);
                
                // Actualizar información específica del entrenador (si existe tabla trainers)
                if (isset($_POST['specialty'])) {
                    $stmt = $pdo->prepare("UPDATE trainers SET specialty=:specialty, experience_years=:experience_years, 
                                          hourly_rate=:hourly_rate WHERE user_id = :id");
                    $stmt->execute([
                        'specialty' => $data['specialty'],
                        'experience_years' => $data['experience_years'],
                        'hourly_rate' => $data['hourly_rate'],
                        'id' => $id
                    ]);
                }
                
                $message = "Entrenador actualizado";
            } else {
                // Crear nuevo entrenador
                if (empty($_POST['password'])) {
                    $error = "La contraseña es obligatoria para nuevos entrenadores";
                } else {
                    $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $data['role'] = 'trainer';
                    
                    // Crear usuario
                    $sql = "INSERT INTO users (username, email, full_name, phone, password, role, status) 
                            VALUES (:username, :email, :full_name, :phone, :password, :role, :status)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($data);
                    $new_user_id = $pdo->lastInsertId();
                    
                    // Crear registro en tabla trainers (si existe)
                    $stmt = $pdo->prepare("INSERT INTO trainers (user_id, specialty, experience_years, hourly_rate) 
                                          VALUES (?, ?, ?, ?)");
                    $stmt->execute([$new_user_id, $data['specialty'], $data['experience_years'], $data['hourly_rate']]);
                    
                    $message = "Entrenador creado correctamente";
                }
            }
        } catch(PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "El nombre de usuario o email ya existe";
            } else {
                $error = "Error al guardar entrenador: " . $e->getMessage();
            }
        }
    }
}

// Obtener datos del entrenador
$trainer = null;
if ($action == 'edit' || $action == 'view') {
    $stmt = $pdo->prepare("SELECT u.*, t.specialty, t.experience_years, t.hourly_rate 
        FROM users u 
        LEFT JOIN trainers t ON u.id = t.user_id 
        WHERE u.id = ? AND u.role = 'trainer'");
    $stmt->execute([$id]);
    $trainer = $stmt->fetch();
}

// Obtener lista de entrenadores
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$sql = "SELECT u.*, t.specialty, t.experience_years, 
        (SELECT COUNT(*) FROM classes WHERE trainer_id = u.id AND status = 'active') as active_classes,
        (SELECT COUNT(DISTINCT cs.day_of_week) FROM classes c 
         JOIN class_schedule cs ON c.id = cs.class_id 
         WHERE c.trainer_id = u.id AND cs.status = 'active') as days_working
        FROM users u 
        LEFT JOIN trainers t ON u.id = t.user_id 
        WHERE u.role = 'trainer'";
$params = [];

if ($search) {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR t.specialty LIKE ?)";
    $search_term = "%$search%";
    $params = array_fill(0, 3, $search_term);
}

if ($status_filter) {
    $sql .= " AND u.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY u.full_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trainers = $stmt->fetchAll();

// Obtener clases de cada entrenador
foreach ($trainers as &$trainer_item) {
    $stmt = $pdo->prepare("SELECT c.name, cs.day_of_week, cs.start_time, cs.end_time 
        FROM classes c 
        JOIN class_schedule cs ON c.id = cs.class_id 
        WHERE c.trainer_id = ? AND cs.status = 'active'
        ORDER BY FIELD(cs.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'),
        cs.start_time");
    $stmt->execute([$trainer_item['id']]);
    $trainer_item['classes'] = $stmt->fetchAll();
}
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-user-tie"></i> Gestión de Entrenadores</h1>
            <div class="header-info">
                <span><i class="fas fa-filter"></i> Total: <?php echo count($trainers); ?> entrenadores</span>
                <?php 
                $active_trainers = array_filter($trainers, function($t) { return $t['status'] == 'active'; });
                ?>
                <span><i class="fas fa-check-circle"></i> Activos: <?php echo count($active_trainers); ?></span>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="?action=add" class="btn btn-sm btn-primary">
                <i class="fas fa-user-plus"></i> Nuevo Entrenador
            </a>
            <a href="classes.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-dumbbell"></i> Clases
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
        <!-- Formulario de Entrenador -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-user-tie"></i> <?php echo $action == 'edit' ? 'Editar Entrenador' : 'Nuevo Entrenador'; ?></h3>
                <a href="trainers.php" class="btn btn-sm btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
            
            <div class="card-body compact">
                <form method="POST" action="?action=<?php echo $action; ?>&id=<?php echo $id; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="username">Nombre de Usuario *</label>
                            <input type="text" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($trainer['username'] ?? ''); ?>" 
                                   required class="form-control" <?php echo $action == 'edit' ? 'readonly' : ''; ?>>
                            <small class="text-muted">No se puede cambiar después de creado</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($trainer['email'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="full_name">Nombre Completo *</label>
                            <input type="text" id="full_name" name="full_name" 
                                   value="<?php echo htmlspecialchars($trainer['full_name'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Teléfono</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($trainer['phone'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="specialty">Especialidad</label>
                            <input type="text" id="specialty" name="specialty" 
                                   value="<?php echo htmlspecialchars($trainer['specialty'] ?? ''); ?>" 
                                   class="form-control" placeholder="Ej: CrossFit, Yoga, Pesas">
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_years">Años de Experiencia</label>
                            <input type="number" id="experience_years" name="experience_years" 
                                   value="<?php echo $trainer['experience_years'] ?? ''; ?>" 
                                   min="0" max="50" step="1" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="hourly_rate">Tarifa por Hora (S/)</label>
                            <input type="number" id="hourly_rate" name="hourly_rate" step="0.01"
                                   value="<?php echo $trainer['hourly_rate'] ?? ''; ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Estado *</label>
                            <select id="status" name="status" required class="form-control">
                                <option value="active" <?php echo ($trainer['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactive" <?php echo ($trainer['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                                <option value="suspended" <?php echo ($trainer['status'] ?? '') == 'suspended' ? 'selected' : ''; ?>>Suspendido</option>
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
                        <a href="trainers.php" class="btn btn-secondary">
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
        
    <?php elseif ($action == 'view' && $trainer): ?>
        <!-- Vista detallada del entrenador -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-user-tie"></i> Perfil del Entrenador</h3>
                <div>
                    <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-edit"></i> Editar
                    </a>
                    <a href="trainers.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            
            <div class="card-body compact">
                <div class="trainer-header">
                    <div class="trainer-avatar">
                        <div class="avatar-large">
                            <?php echo strtoupper(substr($trainer['full_name'], 0, 1)); ?>
                        </div>
                    </div>
                    <div class="trainer-info">
                        <h2><?php echo htmlspecialchars($trainer['full_name']); ?></h2>
                        <div class="trainer-meta">
                            <span class="badge status-<?php echo $trainer['status']; ?>">
                                <?php echo $trainer['status']; ?>
                            </span>
                            <?php if ($trainer['specialty']): ?>
                                <span class="badge badge-primary"><?php echo htmlspecialchars($trainer['specialty']); ?></span>
                            <?php endif; ?>
                            <?php if ($trainer['experience_years']): ?>
                                <span><i class="fas fa-award"></i> <?php echo $trainer['experience_years']; ?> años exp.</span>
                            <?php endif; ?>
                            <?php if ($trainer['hourly_rate']): ?>
                                <span><i class="fas fa-money-bill-wave"></i> S/ <?php echo number_format($trainer['hourly_rate'], 2); ?>/hora</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="trainer-details">
                    <div class="info-section">
                        <h4><i class="fas fa-info-circle"></i> Información de Contacto</h4>
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Usuario:</label>
                                <span><?php echo htmlspecialchars($trainer['username']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Email:</label>
                                <span><?php echo htmlspecialchars($trainer['email']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Teléfono:</label>
                                <span><?php echo $trainer['phone'] ? htmlspecialchars($trainer['phone']) : '<em>No registrado</em>'; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Registrado:</label>
                                <span><?php echo date('d/m/Y', strtotime($trainer['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Clases asignadas -->
                    <?php 
                    $stmt = $pdo->prepare("SELECT c.*, COUNT(cs.id) as schedule_count 
                        FROM classes c 
                        LEFT JOIN class_schedule cs ON c.id = cs.class_id AND cs.status = 'active'
                        WHERE c.trainer_id = ? AND c.status = 'active'
                        GROUP BY c.id
                        ORDER BY c.name");
                    $stmt->execute([$id]);
                    $trainer_classes = $stmt->fetchAll();
                    ?>
                    
                    <div class="info-section">
                        <h4><i class="fas fa-dumbbell"></i> Clases Asignadas</h4>
                        <?php if (count($trainer_classes) > 0): ?>
                            <div class="classes-list">
                                <?php foreach($trainer_classes as $class): ?>
                                    <div class="class-item">
                                        <div class="class-item-header">
                                            <div class="class-color" style="background: <?php echo $class['color']; ?>;"></div>
                                            <div class="class-name">
                                                <strong><?php echo htmlspecialchars($class['name']); ?></strong>
                                                <small><?php echo $class['schedule_count']; ?> horario(s)</small>
                                            </div>
                                        </div>
                                        <div class="class-item-actions">
                                            <a href="classes.php?action=view&id=<?php echo $class['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> Ver
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state compact">
                                <i class="fas fa-dumbbell"></i>
                                <p>No tiene clases asignadas</p>
                                <a href="classes.php?action=add" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus"></i> Asignar Clase
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
        .trainer-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .trainer-info h2 {
            margin: 0 0 0.5rem;
            color: #172743;
        }
        
        .trainer-meta {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            font-size: 0.9rem;
            color: #666;
        }
        
        .classes-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .class-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }
        
        .class-item-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .class-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
        }
        
        .class-name {
            display: flex;
            flex-direction: column;
        }
        
        .class-name small {
            font-size: 0.85rem;
            color: #666;
        }
        </style>
        
    <?php else: ?>
        <!-- Filtros -->
        <div class="card compact" style="margin-bottom: 1.5rem;">
            <div class="card-body compact">
                <form method="GET" action="trainers.php" class="search-form">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Buscar entrenador..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-control">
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
                            <a href="trainers.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Lista de Entrenadores -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-list"></i> Lista de Entrenadores</h3>
                <span class="badge badge-primary"><?php echo count($trainers); ?> entrenadores</span>
            </div>
            
            <div class="card-body compact">
                <?php if (count($trainers) > 0): ?>
                    <div class="trainers-grid">
                        <?php foreach($trainers as $t): ?>
                            <div class="trainer-card">
                                <div class="trainer-card-header">
                                    <div class="trainer-avatar-small">
                                        <?php echo strtoupper(substr($t['full_name'], 0, 1)); ?>
                                    </div>
                                    <div class="trainer-card-info">
                                        <h4><?php echo htmlspecialchars($t['full_name']); ?></h4>
                                        <div class="trainer-card-meta">
                                            <span class="badge status-<?php echo $t['status']; ?>">
                                                <?php echo $t['status']; ?>
                                            </span>
                                            <?php if ($t['specialty']): ?>
                                                <span class="badge badge-primary"><?php echo htmlspecialchars($t['specialty']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="trainer-card-body">
                                    <div class="trainer-stats">
                                        <div class="stat-item">
                                            <div class="stat-label">Clases Activas</div>
                                            <div class="stat-value"><?php echo $t['active_classes']; ?></div>
                                        </div>
                                        <div class="stat-item">
                                            <div class="stat-label">Días Trabajando</div>
                                            <div class="stat-value"><?php echo $t['days_working']; ?></div>
                                        </div>
                                        <?php if ($t['experience_years']): ?>
                                        <div class="stat-item">
                                            <div class="stat-label">Experiencia</div>
                                            <div class="stat-value"><?php echo $t['experience_years']; ?> años</div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (!empty($t['classes'])): ?>
                                    <div class="trainer-schedule">
                                        <small class="text-muted">Horarios de esta semana:</small>
                                        <div class="schedule-tags">
                                            <?php 
                                            $days_display = [];
                                            foreach ($t['classes'] as $class) {
                                                $day = ucfirst(substr($class['day_of_week'], 0, 3));
                                                $time = date('H:i', strtotime($class['start_time']));
                                                $days_display[] = "$day $time";
                                            }
                                            $unique_days = array_unique($days_display);
                                            foreach (array_slice($unique_days, 0, 3) as $day_display):
                                            ?>
                                                <span class="badge badge-sm badge-secondary"><?php echo $day_display; ?></span>
                                            <?php endforeach; ?>
                                            <?php if (count($unique_days) > 3): ?>
                                                <span class="badge badge-sm badge-light">+<?php echo count($unique_days) - 3; ?> más</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="trainer-card-footer">
                                    <div class="action-buttons">
                                        <a href="?action=view&id=<?php echo $t['id']; ?>" 
                                           class="btn-action btn-view" title="Ver">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?action=edit&id=<?php echo $t['id']; ?>" 
                                           class="btn-action btn-edit" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" action="?action=delete&id=<?php echo $t['id']; ?>" 
                                              class="d-inline" onsubmit="return confirm('¿Desactivar este entrenador?');">
                                            <button type="submit" name="delete" class="btn-action btn-delete" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state compact">
                        <i class="fas fa-user-tie"></i>
                        <p>No hay entrenadores registrados</p>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Agregar Primer Entrenador
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
        .trainers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
        }
        
        .trainer-card {
            background: white;
            border-radius: 10px;
            border: 1px solid #e9ecef;
            overflow: hidden;
            transition: transform 0.2s;
        }
        
        .trainer-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .trainer-card-header {
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .trainer-avatar-small {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2ecc71);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        
        .trainer-card-info h4 {
            margin: 0 0 0.5rem;
            color: #172743;
            font-size: 1.1rem;
        }
        
        .trainer-card-meta {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .trainer-card-body {
            padding: 1.25rem;
        }
        
        .trainer-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(80px, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .stat-item {
            text-align: center;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 6px;
        }
        
        .stat-label {
            font-size: 0.75rem;
            color: #666;
            margin-bottom: 0.25rem;
        }
        
        .stat-value {
            font-weight: bold;
            color: #172743;
            font-size: 1rem;
        }
        
        .trainer-schedule {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px dashed #e9ecef;
        }
        
        .schedule-tags {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }
        
        .trainer-card-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid #e9ecef;
            background: #f8f9fa;
            display: flex;
            justify-content: flex-end;
        }
        </style>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>