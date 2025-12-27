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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM membership_types WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Tipo de membresía eliminado";
        } catch(PDOException $e) {
            $error = "Error: No se puede eliminar porque hay membresías activas";
        }
    } else {
        $data = [
            'name' => $_POST['name'],
            'description' => $_POST['description'],
            'duration_days' => $_POST['duration_days'],
            'price' => $_POST['price'],
            'features' => json_encode(explode("\n", $_POST['features'])),
            'status' => $_POST['status']
        ];
        
        try {
            if ($action == 'edit' && $id > 0) {
                $stmt = $pdo->prepare("UPDATE membership_types SET name=:name, description=:description, 
                                      duration_days=:duration_days, price=:price, features=:features, 
                                      status=:status WHERE id = :id");
                $data['id'] = $id;
                $stmt->execute($data);
                $message = "Membresía actualizada";
            } else {
                $stmt = $pdo->prepare("INSERT INTO membership_types (name, description, duration_days, 
                                      price, features, status) VALUES (:name, :description, :duration_days, 
                                      :price, :features, :status)");
                $stmt->execute($data);
                $message = "Membresía creada";
            }
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Obtener tipo de membresía
$membership_type = null;
if ($action == 'edit' || $action == 'view') {
    $stmt = $pdo->prepare("SELECT * FROM membership_types WHERE id = ?");
    $stmt->execute([$id]);
    $membership_type = $stmt->fetch();
    if ($membership_type && $membership_type['features']) {
        $membership_type['features'] = implode("\n", json_decode($membership_type['features'], true));
    }
}

// Lista de tipos de membresía
$stmt = $pdo->query("SELECT * FROM membership_types ORDER BY price ASC");
$membership_types = $stmt->fetchAll();

// Obtener membresías activas por tipo
$membership_stats = [];
foreach ($membership_types as $type) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM memberships WHERE membership_type_id = ? AND status = 'active'");
    $stmt->execute([$type['id']]);
    $stats = $stmt->fetch();
    $membership_stats[$type['id']] = $stats['count'];
}
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-credit-card"></i> Tipos de Membresía</h1>
            <div class="header-info">
                <span><i class="fas fa-filter"></i> Total: <?php echo count($membership_types); ?> tipos</span>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="?action=add" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> Nueva Membresía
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
        <!-- Formulario -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-credit-card"></i> <?php echo $action == 'edit' ? 'Editar Membresía' : 'Nueva Membresía'; ?></h3>
                <a href="memberships.php" class="btn btn-sm btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
            
            <div class="card-body compact">
                <form method="POST" action="?action=<?php echo $action; ?>&id=<?php echo $id; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Nombre *</label>
                            <input type="text" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($membership_type['name'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="duration_days">Duración (días) *</label>
                            <input type="number" id="duration_days" name="duration_days" 
                                   value="<?php echo $membership_type['duration_days'] ?? 30; ?>" 
                                   required min="1" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Precio (S/) *</label>
                            <input type="number" id="price" name="price" step="0.01"
                                   value="<?php echo $membership_type['price'] ?? ''; ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Estado</label>
                            <select id="status" name="status" class="form-control">
                                <option value="active" <?php echo ($membership_type['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactive" <?php echo ($membership_type['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="description">Descripción</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars($membership_type['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="features">Beneficios (uno por línea)</label>
                            <textarea id="features" name="features" class="form-control" rows="5" 
                                      placeholder="Acceso 24/7
Clases grupales
Lockers
Estacionamiento"><?php echo htmlspecialchars($membership_type['features'] ?? ''); ?></textarea>
                            <small class="text-muted">Escribe cada beneficio en una nueva línea</small>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                        <a href="memberships.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
    <?php else: ?>
        <!-- Lista de Tipos de Membresía -->
        <div class="stats-grid compact" style="margin-bottom: 1.5rem;">
            <?php foreach($membership_types as $type): ?>
                <div class="stat-card compact">
                    <div class="stat-icon" style="background: <?php echo $type['color'] ?? '#3498db'; ?>;">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-main">
                            <span class="stat-number">S/ <?php echo number_format($type['price'], 2); ?></span>
                            <span class="stat-label"><?php echo htmlspecialchars($type['name']); ?></span>
                        </div>
                        <div class="stat-sub">
                            <span class="stat-detail"><?php echo $type['duration_days']; ?> días • <?php echo $membership_stats[$type['id']] ?? 0; ?> activos</span>
                        </div>
                    </div>
                    <div class="stat-actions">
                        <a href="?action=edit&id=<?php echo $type['id']; ?>" class="btn-action btn-edit">
                            <i class="fas fa-edit"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Tabla detallada -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-list"></i> Detalles de Membresías</h3>
            </div>
            
            <div class="card-body compact">
                <?php if (count($membership_types) > 0): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Duración</th>
                                    <th>Precio</th>
                                    <th>Estado</th>
                                    <th>Membresías Activas</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($membership_types as $type): 
                                    $features = $type['features'] ? json_decode($type['features'], true) : [];
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($type['name']); ?></strong>
                                        <?php if ($type['description']): ?>
                                            <div class="text-muted" style="font-size: 0.85rem;">
                                                <?php echo htmlspecialchars(substr($type['description'], 0, 100)); ?>...
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $type['duration_days']; ?> días</td>
                                    <td><strong>S/ <?php echo number_format($type['price'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge status-<?php echo $type['status']; ?>">
                                            <?php echo $type['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $membership_stats[$type['id']] ?? 0; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?action=edit&id=<?php echo $type['id']; ?>" 
                                               class="btn-action btn-edit" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="?action=delete&id=<?php echo $type['id']; ?>" 
                                                  class="d-inline" onsubmit="return confirm('¿Eliminar este tipo de membresía?');">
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
                        <i class="fas fa-credit-card"></i>
                        <p>No hay tipos de membresía definidos</p>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Crear Primera Membresía
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.stat-actions {
    display: flex;
    gap: 5px;
}

.stat-card.compact {
    position: relative;
}

.stat-actions {
    position: absolute;
    top: 10px;
    right: 10px;
}
</style>

<?php include '../includes/footer.php'; ?>