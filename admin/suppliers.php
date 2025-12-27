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
            // Verificar si hay productos asociados
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM inventory WHERE supplier_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                $error = "No se puede eliminar: Hay productos asociados a este proveedor";
            } else {
                $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
                $stmt->execute([$id]);
                $message = "Proveedor eliminado";
            }
        } catch(PDOException $e) {
            $error = "Error al eliminar proveedor: " . $e->getMessage();
        }
    } else {
        $data = [
            'name' => $_POST['name'],
            'contact_person' => $_POST['contact_person'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'],
            'address' => $_POST['address'],
            'ruc' => $_POST['ruc'],
            'notes' => $_POST['notes'],
            'status' => $_POST['status']
        ];
        
        try {
            if ($action == 'edit' && $id > 0) {
                $stmt = $pdo->prepare("UPDATE suppliers SET name=:name, contact_person=:contact_person, 
                                      email=:email, phone=:phone, address=:address, ruc=:ruc, 
                                      notes=:notes, status=:status WHERE id = :id");
                $data['id'] = $id;
                $stmt->execute($data);
                $message = "Proveedor actualizado";
            } else {
                $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, email, phone, 
                                      address, ruc, notes, status) 
                                      VALUES (:name, :contact_person, :email, :phone, :address, 
                                      :ruc, :notes, :status)");
                $stmt->execute($data);
                $message = "Proveedor creado";
            }
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Obtener datos del proveedor
$supplier = null;
if ($action == 'edit' || $action == 'view') {
    $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->execute([$id]);
    $supplier = $stmt->fetch();
}

// Obtener lista de proveedores
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$sql = "SELECT s.*, 
        (SELECT COUNT(*) FROM inventory WHERE supplier_id = s.id) as product_count
        FROM suppliers s WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (s.name LIKE ? OR s.contact_person LIKE ? OR s.ruc LIKE ?)";
    $search_term = "%$search%";
    $params = array_fill(0, 3, $search_term);
}

if ($status_filter) {
    $sql .= " AND s.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY s.name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$suppliers = $stmt->fetchAll();
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-truck"></i> Proveedores</h1>
            <div class="header-info">
                <span><i class="fas fa-filter"></i> Total: <?php echo count($suppliers); ?> proveedores</span>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="?action=add" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> Nuevo Proveedor
            </a>
            <a href="inventory.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-boxes"></i> Inventario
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
        <!-- Formulario de Proveedor -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-building"></i> <?php echo $action == 'edit' ? 'Editar Proveedor' : 'Nuevo Proveedor'; ?></h3>
                <a href="suppliers.php" class="btn btn-sm btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
            
            <div class="card-body compact">
                <form method="POST" action="?action=<?php echo $action; ?>&id=<?php echo $id; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Nombre del Proveedor *</label>
                            <input type="text" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($supplier['name'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_person">Persona de Contacto</label>
                            <input type="text" id="contact_person" name="contact_person" 
                                   value="<?php echo htmlspecialchars($supplier['contact_person'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($supplier['email'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Teléfono</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($supplier['phone'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="ruc">RUC</label>
                            <input type="text" id="ruc" name="ruc" maxlength="11"
                                   value="<?php echo htmlspecialchars($supplier['ruc'] ?? ''); ?>" 
                                   class="form-control" placeholder="11 dígitos">
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Estado</label>
                            <select id="status" name="status" class="form-control">
                                <option value="active" <?php echo ($supplier['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactive" <?php echo ($supplier['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="address">Dirección</label>
                            <textarea id="address" name="address" class="form-control" rows="2"><?php echo htmlspecialchars($supplier['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="notes">Notas</label>
                            <textarea id="notes" name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($supplier['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                        <a href="suppliers.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
    <?php elseif ($action == 'view' && $supplier): ?>
        <!-- Vista detallada del proveedor -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-building"></i> Detalles del Proveedor</h3>
                <div>
                    <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-edit"></i> Editar
                    </a>
                    <a href="suppliers.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            
            <div class="card-body compact">
                <div class="supplier-header">
                    <div class="supplier-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="supplier-title">
                        <h2><?php echo htmlspecialchars($supplier['name']); ?></h2>
                        <div class="supplier-subtitle">
                            <span class="badge status-<?php echo $supplier['status']; ?>">
                                <?php echo $supplier['status']; ?>
                            </span>
                            <?php if ($supplier['ruc']): ?>
                                <span><i class="fas fa-id-card"></i> RUC: <?php echo $supplier['ruc']; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="supplier-info">
                    <div class="info-section">
                        <h4><i class="fas fa-info-circle"></i> Información de Contacto</h4>
                        <div class="info-grid">
                            <?php if ($supplier['contact_person']): ?>
                            <div class="info-item">
                                <label>Persona de Contacto:</label>
                                <span><?php echo htmlspecialchars($supplier['contact_person']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($supplier['email']): ?>
                            <div class="info-item">
                                <label>Email:</label>
                                <span><?php echo htmlspecialchars($supplier['email']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($supplier['phone']): ?>
                            <div class="info-item">
                                <label>Teléfono:</label>
                                <span><?php echo htmlspecialchars($supplier['phone']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($supplier['address']): ?>
                            <div class="info-item full-width">
                                <label>Dirección:</label>
                                <span><?php echo nl2br(htmlspecialchars($supplier['address'])); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if ($supplier['notes']): ?>
                    <div class="info-section">
                        <h4><i class="fas fa-sticky-note"></i> Notas</h4>
                        <div class="notes-content">
                            <?php echo nl2br(htmlspecialchars($supplier['notes'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Productos de este proveedor -->
                    <?php 
                    $stmt = $pdo->prepare("SELECT * FROM inventory WHERE supplier_id = ? ORDER BY item_name");
                    $stmt->execute([$id]);
                    $products = $stmt->fetchAll();
                    ?>
                    
                    <div class="info-section">
                        <h4><i class="fas fa-boxes"></i> Productos Asociados</h4>
                        <?php if (count($products) > 0): ?>
                            <div class="compact-list">
                                <?php foreach($products as $product): ?>
                                    <div class="list-item">
                                        <div class="item-icon">
                                            <i class="fas fa-box"></i>
                                        </div>
                                        <div class="item-content">
                                            <div class="item-title"><?php echo htmlspecialchars($product['item_name']); ?></div>
                                            <div class="item-subtitle">
                                                Stock: <?php echo $product['quantity']; ?> • 
                                                S/ <?php echo number_format($product['unit_price'], 2); ?>
                                            </div>
                                        </div>
                                        <div class="item-badge">
                                            <span class="badge badge-sm status-<?php echo $product['status']; ?>">
                                                <?php echo $product['status']; ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="card-footer compact">
                                <a href="inventory.php?supplier_id=<?php echo $id; ?>" class="link-btn">
                                    Ver todos los productos <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="empty-state compact">
                                <i class="fas fa-box-open"></i>
                                <p>No hay productos asociados a este proveedor</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
        .supplier-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .supplier-icon {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }
        
        .supplier-title h2 {
            margin: 0 0 0.5rem;
            color: #172743;
        }
        
        .supplier-subtitle {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            font-size: 0.9rem;
            color: #666;
        }
        
        .supplier-info {
            display: grid;
            gap: 1.5rem;
        }
        </style>
        
    <?php else: ?>
        <!-- Filtros -->
        <div class="card compact" style="margin-bottom: 1.5rem;">
            <div class="card-body compact">
                <form method="GET" action="suppliers.php" class="search-form">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Buscar proveedor..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        </div>
                        
                        <div class="filter-group">
                            <select name="status" class="form-control">
                                <option value="">Todos los estados</option>
                                <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filtrar
                            </button>
                            <a href="suppliers.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Lista de Proveedores -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-list"></i> Lista de Proveedores</h3>
                <span class="badge badge-primary"><?php echo count($suppliers); ?> proveedores</span>
            </div>
            
            <div class="card-body compact">
                <?php if (count($suppliers) > 0): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Proveedor</th>
                                    <th>Contacto</th>
                                    <th>Teléfono</th>
                                    <th>Email</th>
                                    <th>RUC</th>
                                    <th>Productos</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($suppliers as $s): ?>
                                <tr>
                                    <td>
                                        <div class="supplier-info-small">
                                            <div class="supplier-icon-small">
                                                <i class="fas fa-truck"></i>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($s['name']); ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $s['contact_person'] ? htmlspecialchars($s['contact_person']) : '-'; ?></td>
                                    <td><?php echo $s['phone'] ?: '-'; ?></td>
                                    <td><?php echo $s['email'] ?: '-'; ?></td>
                                    <td><?php echo $s['ruc'] ?: '-'; ?></td>
                                    <td>
                                        <span class="badge badge-sm <?php echo $s['product_count'] > 0 ? 'badge-primary' : 'badge-secondary'; ?>">
                                            <?php echo $s['product_count']; ?> productos
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge status-<?php echo $s['status']; ?>">
                                            <?php echo $s['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?action=view&id=<?php echo $s['id']; ?>" 
                                               class="btn-action btn-view" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?action=edit&id=<?php echo $s['id']; ?>" 
                                               class="btn-action btn-edit" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="?action=delete&id=<?php echo $s['id']; ?>" 
                                                  class="d-inline" onsubmit="return confirm('¿Eliminar este proveedor?');">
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
                        <i class="fas fa-truck"></i>
                        <p>No hay proveedores registrados</p>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Agregar Primer Proveedor
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
        .supplier-info-small {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .supplier-icon-small {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: #f39c12;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        </style>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>