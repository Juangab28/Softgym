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

// Obtener entrenadores
$stmt = $pdo->query("SELECT id, full_name FROM users WHERE role = 'trainer' AND status = 'active'");
$trainers = $stmt->fetchAll();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Clase eliminada";
        } catch(PDOException $e) {
            $error = "Error: No se puede eliminar porque tiene horarios asignados";
        }
    } elseif (isset($_POST['save_schedule'])) {
        // Guardar horario
        $data = [
            'class_id' => $_POST['class_id'],
            'day_of_week' => $_POST['day_of_week'],
            'start_time' => $_POST['start_time'],
            'end_time' => $_POST['end_time'],
            'room' => $_POST['room'],
            'status' => $_POST['status']
        ];
        
        try {
            if (isset($_POST['schedule_id']) && $_POST['schedule_id'] > 0) {
                $stmt = $pdo->prepare("UPDATE class_schedule SET day_of_week=:day_of_week, 
                                      start_time=:start_time, end_time=:end_time, room=:room, 
                                      status=:status WHERE id = :id");
                $data['id'] = $_POST['schedule_id'];
            } else {
                $stmt = $pdo->prepare("INSERT INTO class_schedule (class_id, day_of_week, start_time, 
                                      end_time, room, status) 
                                      VALUES (:class_id, :day_of_week, :start_time, :end_time, 
                                      :room, :status)");
            }
            $stmt->execute($data);
            $message = "Horario guardado";
        } catch(PDOException $e) {
            $error = "Error al guardar horario: " . $e->getMessage();
        }
    } elseif (isset($_POST['delete_schedule'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM class_schedule WHERE id = ?");
            $stmt->execute([$_POST['schedule_id']]);
            $message = "Horario eliminado";
        } catch(PDOException $e) {
            $error = "Error al eliminar horario: " . $e->getMessage();
        }
    } else {
        // Crear/Actualizar clase
        $data = [
            'name' => $_POST['name'],
            'description' => $_POST['description'],
            'trainer_id' => $_POST['trainer_id'] ?: null,
            'max_capacity' => $_POST['max_capacity'],
            'duration_minutes' => $_POST['duration_minutes'],
            'color' => $_POST['color'],
            'status' => $_POST['status']
        ];
        
        try {
            if ($action == 'edit' && $id > 0) {
                $stmt = $pdo->prepare("UPDATE classes SET name=:name, description=:description, 
                                      trainer_id=:trainer_id, max_capacity=:max_capacity, 
                                      duration_minutes=:duration_minutes, color=:color, status=:status 
                                      WHERE id = :id");
                $data['id'] = $id;
                $stmt->execute($data);
                $message = "Clase actualizada";
            } else {
                $stmt = $pdo->prepare("INSERT INTO classes (name, description, trainer_id, max_capacity, 
                                      duration_minutes, color, status) 
                                      VALUES (:name, :description, :trainer_id, :max_capacity, 
                                      :duration_minutes, :color, :status)");
                $stmt->execute($data);
                $message = "Clase creada";
            }
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Obtener datos de la clase
$class = null;
if ($action == 'edit' || $action == 'view') {
    $stmt = $pdo->prepare("SELECT c.*, u.full_name as trainer_name 
        FROM classes c 
        LEFT JOIN users u ON c.trainer_id = u.id 
        WHERE c.id = ?");
    $stmt->execute([$id]);
    $class = $stmt->fetch();
}

// Obtener horarios de la clase
$schedules = [];
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM class_schedule WHERE class_id = ? ORDER BY 
        FIELD(day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'), 
        start_time");
    $stmt->execute([$id]);
    $schedules = $stmt->fetchAll();
}

// Obtener lista de clases
$search = $_GET['search'] ?? '';
$trainer_filter = $_GET['trainer'] ?? '';
$status_filter = $_GET['status'] ?? '';

$sql = "SELECT c.*, u.full_name as trainer_name, 
        (SELECT COUNT(*) FROM class_schedule WHERE class_id = c.id AND status = 'active') as schedule_count,
        (SELECT COUNT(*) FROM class_registrations cr JOIN class_schedule cs ON cr.class_schedule_id = cs.id 
         WHERE cs.class_id = c.id AND cr.registration_date = CURDATE()) as today_registrations
        FROM classes c 
        LEFT JOIN users u ON c.trainer_id = u.id 
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (c.name LIKE ? OR c.description LIKE ?)";
    $search_term = "%$search%";
    $params = array_fill(0, 2, $search_term);
}

if ($trainer_filter) {
    $sql .= " AND c.trainer_id = ?";
    $params[] = $trainer_filter;
}

if ($status_filter) {
    $sql .= " AND c.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY c.name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$classes = $stmt->fetchAll();
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-dumbbell"></i> Gestión de Clases</h1>
            <div class="header-info">
                <span><i class="fas fa-filter"></i> Total: <?php echo count($classes); ?> clases</span>
                <?php 
                $active_count = array_filter($classes, function($c) { return $c['status'] == 'active'; });
                ?>
                <span><i class="fas fa-check-circle"></i> Activas: <?php echo count($active_count); ?></span>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="?action=add" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> Nueva Clase
            </a>
            <a href="trainers.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-user-tie"></i> Entrenadores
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
        <!-- Formulario de Clase -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-dumbbell"></i> <?php echo $action == 'edit' ? 'Editar Clase' : 'Nueva Clase'; ?></h3>
                <a href="classes.php" class="btn btn-sm btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
            
            <div class="card-body compact">
                <form method="POST" action="?action=<?php echo $action; ?>&id=<?php echo $id; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Nombre de la Clase *</label>
                            <input type="text" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($class['name'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="trainer_id">Entrenador</label>
                            <select id="trainer_id" name="trainer_id" class="form-control">
                                <option value="">Sin asignar</option>
                                <?php foreach($trainers as $trainer): ?>
                                    <option value="<?php echo $trainer['id']; ?>" 
                                        <?php echo ($class['trainer_id'] ?? '') == $trainer['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($trainer['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="max_capacity">Capacidad Máxima *</label>
                            <input type="number" id="max_capacity" name="max_capacity" 
                                   value="<?php echo $class['max_capacity'] ?? 20; ?>" 
                                   required min="1" step="1" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="duration_minutes">Duración (minutos) *</label>
                            <input type="number" id="duration_minutes" name="duration_minutes" 
                                   value="<?php echo $class['duration_minutes'] ?? 60; ?>" 
                                   required min="15" step="15" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="color">Color</label>
                            <input type="color" id="color" name="color" 
                                   value="<?php echo $class['color'] ?? '#172743'; ?>" 
                                   class="form-control" style="height: 40px; padding: 0; width: 100%;">
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Estado</label>
                            <select id="status" name="status" class="form-control">
                                <option value="active" <?php echo ($class['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Activa</option>
                                <option value="inactive" <?php echo ($class['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactiva</option>
                            </select>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="description">Descripción</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars($class['description'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                        <a href="classes.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($action == 'edit'): ?>
            <!-- Horarios de la clase -->
            <div class="card compact" style="margin-top: 1.5rem;">
                <div class="card-header compact">
                    <h3><i class="fas fa-clock"></i> Horarios de la Clase</h3>
                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#scheduleModal">
                        <i class="fas fa-plus"></i> Agregar Horario
                    </button>
                </div>
                
                <div class="card-body compact">
                    <?php if (count($schedules) > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Día</th>
                                        <th>Hora Inicio</th>
                                        <th>Hora Fin</th>
                                        <th>Sala</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $days = [
                                        'monday' => 'Lunes',
                                        'tuesday' => 'Martes',
                                        'wednesday' => 'Miércoles',
                                        'thursday' => 'Jueves',
                                        'friday' => 'Viernes',
                                        'saturday' => 'Sábado',
                                        'sunday' => 'Domingo'
                                    ];
                                    ?>
                                    <?php foreach($schedules as $schedule): ?>
                                    <tr>
                                        <td><?php echo $days[$schedule['day_of_week']] ?? ucfirst($schedule['day_of_week']); ?></td>
                                        <td><?php echo date('H:i', strtotime($schedule['start_time'])); ?></td>
                                        <td><?php echo date('H:i', strtotime($schedule['end_time'])); ?></td>
                                        <td><?php echo htmlspecialchars($schedule['room']); ?></td>
                                        <td>
                                            <span class="badge status-<?php echo $schedule['status']; ?>">
                                                <?php echo $schedule['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button type="button" class="btn-action btn-edit" 
                                                        onclick="editSchedule(<?php echo htmlspecialchars(json_encode($schedule)); ?>)"
                                                        title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="POST" action="" class="d-inline">
                                                    <input type="hidden" name="schedule_id" value="<?php echo $schedule['id']; ?>">
                                                    <button type="submit" name="delete_schedule" 
                                                            class="btn-action btn-delete" 
                                                            title="Eliminar"
                                                            onclick="return confirm('¿Eliminar este horario?');">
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
                            <i class="fas fa-clock"></i>
                            <p>No hay horarios asignados a esta clase</p>
                            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#scheduleModal">
                                <i class="fas fa-plus"></i> Agregar Primer Horario
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
    <?php elseif ($action == 'view' && $class): ?>
        <!-- Vista detallada de la clase -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-dumbbell"></i> Detalles de la Clase</h3>
                <div>
                    <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-edit"></i> Editar
                    </a>
                    <a href="classes.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            
            <div class="card-body compact">
                <div class="class-header" style="background: <?php echo $class['color']; ?>; color: white; border-radius: 10px; padding: 1.5rem; margin-bottom: 1.5rem;">
                    <h2><?php echo htmlspecialchars($class['name']); ?></h2>
                    <div class="class-subtitle">
                        <?php if ($class['trainer_name']): ?>
                            <span><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($class['trainer_name']); ?></span>
                        <?php endif; ?>
                        <span><i class="fas fa-users"></i> Capacidad: <?php echo $class['max_capacity']; ?></span>
                        <span><i class="fas fa-clock"></i> Duración: <?php echo $class['duration_minutes']; ?> min</span>
                    </div>
                </div>
                
                <div class="class-info">
                    <?php if ($class['description']): ?>
                    <div class="info-section">
                        <h4><i class="fas fa-info-circle"></i> Descripción</h4>
                        <p><?php echo nl2br(htmlspecialchars($class['description'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="info-section">
                        <h4><i class="fas fa-clock"></i> Horarios</h4>
                        <?php if (count($schedules) > 0): ?>
                            <div class="schedule-grid">
                                <?php 
                                $days = [
                                    'monday' => 'Lunes',
                                    'tuesday' => 'Martes', 
                                    'wednesday' => 'Miércoles',
                                    'thursday' => 'Jueves',
                                    'friday' => 'Viernes',
                                    'saturday' => 'Sábado',
                                    'sunday' => 'Domingo'
                                ];
                                ?>
                                <?php foreach($schedules as $schedule): ?>
                                    <div class="schedule-card" style="border-left: 4px solid <?php echo $class['color']; ?>;">
                                        <div class="schedule-day"><?php echo $days[$schedule['day_of_week']] ?? ucfirst($schedule['day_of_week']); ?></div>
                                        <div class="schedule-time">
                                            <?php echo date('H:i', strtotime($schedule['start_time'])); ?> - 
                                            <?php echo date('H:i', strtotime($schedule['end_time'])); ?>
                                        </div>
                                        <div class="schedule-room">
                                            <i class="fas fa-door-open"></i> <?php echo htmlspecialchars($schedule['room']); ?>
                                        </div>
                                        <div class="schedule-status">
                                            <span class="badge status-<?php echo $schedule['status']; ?>">
                                                <?php echo $schedule['status']; ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state compact">
                                <i class="fas fa-clock"></i>
                                <p>No hay horarios asignados</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
        .class-subtitle {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
            font-size: 0.95rem;
        }
        
        .schedule-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .schedule-card {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
        }
        
        .schedule-day {
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #172743;
        }
        
        .schedule-time {
            font-size: 1.1rem;
            color: #3498db;
            margin-bottom: 0.5rem;
        }
        
        .schedule-room {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        </style>
        
    <?php else: ?>
        <!-- Filtros -->
        <div class="card compact" style="margin-bottom: 1.5rem;">
            <div class="card-body compact">
                <form method="GET" action="classes.php" class="search-form">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Buscar clase..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        </div>
                        
                        <div class="filter-group">
                            <select name="trainer" class="form-control">
                                <option value="">Todos los entrenadores</option>
                                <?php foreach($trainers as $trainer): ?>
                                    <option value="<?php echo $trainer['id']; ?>" 
                                        <?php echo $trainer_filter == $trainer['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($trainer['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <select name="status" class="form-control">
                                <option value="">Todos los estados</option>
                                <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Activa</option>
                                <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactiva</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filtrar
                            </button>
                            <a href="classes.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Lista de Clases -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-list"></i> Lista de Clases</h3>
                <span class="badge badge-primary"><?php echo count($classes); ?> clases</span>
            </div>
            
            <div class="card-body compact">
                <?php if (count($classes) > 0): ?>
                    <div class="classes-grid">
                        <?php foreach($classes as $c): ?>
                            <div class="class-card" style="border-left: 6px solid <?php echo $c['color']; ?>;">
                                <div class="class-card-header">
                                    <div class="class-icon">
                                        <i class="fas fa-dumbbell"></i>
                                    </div>
                                    <div class="class-title">
                                        <h4><?php echo htmlspecialchars($c['name']); ?></h4>
                                        <div class="class-subtitle">
                                            <?php if ($c['trainer_name']): ?>
                                                <span><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($c['trainer_name']); ?></span>
                                            <?php endif; ?>
                                            <span><i class="fas fa-clock"></i> <?php echo $c['duration_minutes']; ?> min</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="class-card-body">
                                    <?php if ($c['description']): ?>
                                        <p class="class-description"><?php echo htmlspecialchars(substr($c['description'], 0, 100)); ?>...</p>
                                    <?php endif; ?>
                                    
                                    <div class="class-stats">
                                        <div class="stat-item">
                                            <div class="stat-label">Capacidad</div>
                                            <div class="stat-value"><?php echo $c['max_capacity']; ?></div>
                                        </div>
                                        <div class="stat-item">
                                            <div class="stat-label">Horarios</div>
                                            <div class="stat-value"><?php echo $c['schedule_count']; ?></div>
                                        </div>
                                        <div class="stat-item">
                                            <div class="stat-label">Inscritos hoy</div>
                                            <div class="stat-value"><?php echo $c['today_registrations']; ?></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="class-card-footer">
                                    <span class="badge status-<?php echo $c['status']; ?>">
                                        <?php echo $c['status']; ?>
                                    </span>
                                    <div class="action-buttons">
                                        <a href="?action=view&id=<?php echo $c['id']; ?>" 
                                           class="btn-action btn-view" title="Ver">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?action=edit&id=<?php echo $c['id']; ?>" 
                                           class="btn-action btn-edit" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" action="?action=delete&id=<?php echo $c['id']; ?>" 
                                              class="d-inline" onsubmit="return confirm('¿Eliminar esta clase?');">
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
                        <i class="fas fa-dumbbell"></i>
                        <p>No hay clases registradas</p>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Crear Primera Clase
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
        .classes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
        }
        
        .class-card {
            background: white;
            border-radius: 10px;
            border: 1px solid #e9ecef;
            overflow: hidden;
            transition: transform 0.2s;
        }
        
        .class-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .class-card-header {
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .class-icon {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            background: <?php echo $c['color'] ?? '#3498db'; ?>;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .class-title h4 {
            margin: 0 0 0.25rem;
            color: #172743;
            font-size: 1.1rem;
        }
        
        .class-subtitle {
            font-size: 0.85rem;
            color: #666;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .class-card-body {
            padding: 0 1.25rem 1.25rem;
        }
        
        .class-description {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 1rem;
            line-height: 1.5;
        }
        
        .class-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.5rem;
            text-align: center;
        }
        
        .stat-item {
            background: #f8f9fa;
            padding: 0.5rem;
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
        
        .class-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.25rem;
            border-top: 1px solid #e9ecef;
            background: #f8f9fa;
        }
        </style>
    <?php endif; ?>
</div>

<!-- Modal para horarios -->
<div class="modal" id="scheduleModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="scheduleModalTitle">Agregar Horario</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" id="scheduleForm">
                    <input type="hidden" name="class_id" value="<?php echo $id; ?>">
                    <input type="hidden" name="schedule_id" id="schedule_id" value="">
                    
                    <div class="form-group">
                        <label for="modal_day_of_week">Día de la Semana</label>
                        <select id="modal_day_of_week" name="day_of_week" class="form-control" required>
                            <option value="monday">Lunes</option>
                            <option value="tuesday">Martes</option>
                            <option value="wednesday">Miércoles</option>
                            <option value="thursday">Jueves</option>
                            <option value="friday">Viernes</option>
                            <option value="saturday">Sábado</option>
                            <option value="sunday">Domingo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_start_time">Hora de Inicio</label>
                        <input type="time" id="modal_start_time" name="start_time" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_end_time">Hora de Fin</label>
                        <input type="time" id="modal_end_time" name="end_time" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_room">Sala</label>
                        <input type="text" id="modal_room" name="room" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_status">Estado</label>
                        <select id="modal_status" name="status" class="form-control">
                            <option value="active">Activo</option>
                            <option value="cancelled">Cancelado</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="submit" form="scheduleForm" name="save_schedule" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>

<script>
function editSchedule(schedule) {
    document.getElementById('scheduleModalTitle').textContent = 'Editar Horario';
    document.getElementById('schedule_id').value = schedule.id;
    document.getElementById('modal_day_of_week').value = schedule.day_of_week;
    document.getElementById('modal_start_time').value = schedule.start_time.substring(0, 5);
    document.getElementById('modal_end_time').value = schedule.end_time.substring(0, 5);
    document.getElementById('modal_room').value = schedule.room;
    document.getElementById('modal_status').value = schedule.status;
    
    $('#scheduleModal').modal('show');
}

// Reset modal cuando se cierra
$('#scheduleModal').on('hidden.bs.modal', function () {
    document.getElementById('scheduleModalTitle').textContent = 'Agregar Horario';
    document.getElementById('scheduleForm').reset();
    document.getElementById('schedule_id').value = '';
});
</script>

<style>
.modal {
    display: none;
    position: fixed;
    z-index: 1050;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.5);
}

.modal.show {
    display: block;
}

.modal-dialog {
    max-width: 500px;
    margin: 1.75rem auto;
}

.modal-content {
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
}

.modal-header {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    margin: 0;
    color: #172743;
}

.close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #666;
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid #e9ecef;
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
}
</style>

<?php include '../includes/footer.php'; ?>