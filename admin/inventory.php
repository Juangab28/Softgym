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
            $stmt = $pdo->prepare("DELETE FROM inventory WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Producto eliminado del inventario";
        } catch(PDOException $e) {
            $error = "Error al eliminar producto: " . $e->getMessage();
        }
    } elseif (isset($_POST['adjust_stock'])) {
        // Ajustar stock
        $adjustment = $_POST['adjustment'];
        $quantity = $_POST['quantity'];
        $reason = $_POST['reason'];
        
        try {
            $pdo->beginTransaction();
            
            // Obtener stock actual
            $stmt = $pdo->prepare("SELECT quantity FROM inventory WHERE id = ?");
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            $current_qty = $current['quantity'];
            
            // Calcular nuevo stock
            if ($adjustment == 'add') {
                $new_qty = $current_qty + $quantity;
            } else {
                $new_qty = $current_qty - $quantity;
                if ($new_qty < 0) $new_qty = 0;
            }
            
            // Actualizar inventario
            $stmt = $pdo->prepare("UPDATE inventory SET quantity = ? WHERE id = ?");
            $stmt->execute([$new_qty, $id]);
            
            // Registrar movimiento (necesitarías crear tabla inventory_movements)
            // $stmt = $pdo->prepare("INSERT INTO inventory_movements ...");
            
            $pdo->commit();
            $message = "Stock ajustado correctamente. Nuevo stock: $new_qty";
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = "Error al ajustar stock: " . $e->getMessage();
        }
    } else {
        // Crear/Actualizar producto
        $data = [
            'item_name' => $_POST['item_name'],
            'category' => $_POST['category'],
            'quantity' => $_POST['quantity'],
            'min_quantity' => $_POST['min_quantity'],
            'unit_price' => $_POST['unit_price'],
            'supplier' => $_POST['supplier'],
            'supplier_id' => $_POST['supplier_id'] ?: null,
            'location' => $_POST['location'],
            'notes' => $_POST['notes']
        ];
        
        // Calcular estado según stock
        if ($data['quantity'] <= 0) {
            $data['status'] = 'out_of_stock';
        } elseif ($data['quantity'] <= $data['min_quantity']) {
            $data['status'] = 'low_stock';
        } else {
            $data['status'] = 'available';
        }
        
        try {
            if ($action == 'edit' && $id > 0) {
                $stmt = $pdo->prepare("UPDATE inventory SET item_name=:item_name, category=:category, 
                                      quantity=:quantity, min_quantity=:min_quantity, unit_price=:unit_price,
                                      supplier=:supplier, supplier_id=:supplier_id, location=:location,
                                      notes=:notes, status=:status WHERE id = :id");
                $data['id'] = $id;
                $stmt->execute($data);
                $message = "Producto actualizado";
            } else {
                $stmt = $pdo->prepare("INSERT INTO inventory (item_name, category, quantity, min_quantity, 
                                      unit_price, supplier, supplier_id, location, notes, status) 
                                      VALUES (:item_name, :category, :quantity, :min_quantity, :unit_price,
                                      :supplier, :supplier_id, :location, :notes, :status)");
                $stmt->execute($data);
                $message = "Producto agregado al inventario";
            }
        } catch(PDOException $e) {
            $error = "Error al guardar producto: " . $e->getMessage();
        }
    }
}

// Obtener datos del producto
$product = null;
if ($action == 'edit' || $action == 'view' || $action == 'adjust') {
    $stmt = $pdo->prepare("SELECT i.*, s.name as supplier_name FROM inventory i 
                          LEFT JOIN suppliers s ON i.supplier_id = s.id 
                          WHERE i.id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}

// Obtener proveedores
$stmt = $pdo->query("SELECT * FROM suppliers WHERE status = 'active' ORDER BY name");
$suppliers = $stmt->fetchAll();

// Obtener lista de inventario
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';

$sql = "SELECT i.*, s.name as supplier_name FROM inventory i 
        LEFT JOIN suppliers s ON i.supplier_id = s.id 
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (i.item_name LIKE ? OR i.supplier LIKE ?)";
    $search_term = "%$search%";
    $params = array_fill(0, 2, $search_term);
}

if ($category_filter) {
    $sql .= " AND i.category = ?";
    $params[] = $category_filter;
}

if ($status_filter) {
    $sql .= " AND i.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY i.status, i.quantity ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inventory = $stmt->fetchAll();

// Estadísticas
$total_items = count($inventory);
$low_stock_count = 0;
$out_of_stock_count = 0;
$total_value = 0;

foreach ($inventory as $item) {
    $total_value += $item['quantity'] * ($item['unit_price'] ?? 0);
    if ($item['status'] == 'low_stock') $low_stock_count++;
    if ($item['status'] == 'out_of_stock') $out_of_stock_count++;
}
?>

<div class="dashboard-container compact">
    <div class="dashboard-header compact">
        <div class="header-main">
            <h1><i class="fas fa-boxes"></i> Gestión de Inventario</h1>
            <div class="header-info">
                <span><i class="fas fa-cube"></i> Productos: <?php echo $total_items; ?></span>
                <span><i class="fas fa-exclamation-triangle"></i> Stock bajo: <?php echo $low_stock_count; ?></span>
                <span><i class="fas fa-times-circle"></i> Sin stock: <?php echo $out_of_stock_count; ?></span>
                <span><i class="fas fa-dollar-sign"></i> Valor total: S/ <?php echo number_format($total_value, 2); ?></span>
            </div>
        </div>
        
        <div class="header-actions">
            <a href="?action=add" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> Nuevo Producto
            </a>
            <a href="suppliers.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-truck"></i> Proveedores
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
        <!-- Formulario de Producto -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-box"></i> <?php echo $action == 'edit' ? 'Editar Producto' : 'Nuevo Producto'; ?></h3>
                <a href="inventory.php" class="btn btn-sm btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
            
            <div class="card-body compact">
                <form method="POST" action="?action=<?php echo $action; ?>&id=<?php echo $id; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="item_name">Nombre del Producto *</label>
                            <input type="text" id="item_name" name="item_name" 
                                   value="<?php echo htmlspecialchars($product['item_name'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="category">Categoría *</label>
                            <select id="category" name="category" required class="form-control">
                                <option value="equipment" <?php echo ($product['category'] ?? '') == 'equipment' ? 'selected' : ''; ?>>Equipo</option>
                                <option value="supplement" <?php echo ($product['category'] ?? '') == 'supplement' ? 'selected' : ''; ?>>Suplemento</option>
                                <option value="clothing" <?php echo ($product['category'] ?? '') == 'clothing' ? 'selected' : ''; ?>>Ropa</option>
                                <option value="other" <?php echo ($product['category'] ?? '') == 'other' ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="quantity">Cantidad en Stock *</label>
                            <input type="number" id="quantity" name="quantity" 
                                   value="<?php echo $product['quantity'] ?? 0; ?>" 
                                   required min="0" step="1" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="min_quantity">Stock Mínimo *</label>
                            <input type="number" id="min_quantity" name="min_quantity" 
                                   value="<?php echo $product['min_quantity'] ?? 5; ?>" 
                                   required min="1" step="1" class="form-control">
                            <small class="text-muted">Se generará alerta cuando el stock sea menor o igual</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="unit_price">Precio Unitario (S/)</label>
                            <input type="number" id="unit_price" name="unit_price" step="0.01"
                                   value="<?php echo $product['unit_price'] ?? ''; ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="supplier_id">Proveedor Principal</label>
                            <select id="supplier_id" name="supplier_id" class="form-control">
                                <option value="">Seleccionar proveedor</option>
                                <?php foreach($suppliers as $supplier): ?>
                                    <option value="<?php echo $supplier['id']; ?>" 
                                        <?php echo ($product['supplier_id'] ?? '') == $supplier['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($supplier['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="supplier">Otro Proveedor</label>
                            <input type="text" id="supplier" name="supplier" 
                                   value="<?php echo htmlspecialchars($product['supplier'] ?? ''); ?>" 
                                   class="form-control" placeholder="Si no está en la lista">
                        </div>
                        
                        <div class="form-group">
                            <label for="location">Ubicación/Almacén</label>
                            <input type="text" id="location" name="location" 
                                   value="<?php echo htmlspecialchars($product['location'] ?? ''); ?>" 
                                   class="form-control" placeholder="Ej: Almacén A, Estante 3">
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="notes">Notas</label>
                            <textarea id="notes" name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($product['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                        <a href="inventory.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
    <?php elseif ($action == 'adjust' && $product): ?>
        <!-- Ajustar stock -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-exchange-alt"></i> Ajustar Stock</h3>
                <a href="inventory.php" class="btn btn-sm btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
            
            <div class="card-body compact">
                <div class="product-info" style="margin-bottom: 2rem;">
                    <h4><?php echo htmlspecialchars($product['item_name']); ?></h4>
                    <div class="stock-info">
                        <div class="stock-current">
                            <span>Stock actual:</span>
                            <span class="stock-value"><?php echo $product['quantity']; ?></span>
                        </div>
                        <div class="stock-min">
                            <span>Stock mínimo:</span>
                            <span class="stock-value"><?php echo $product['min_quantity']; ?></span>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="?action=adjust&id=<?php echo $id; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="adjustment">Tipo de Ajuste *</label>
                            <select id="adjustment" name="adjustment" required class="form-control">
                                <option value="add">Agregar al stock</option>
                                <option value="remove">Retirar del stock</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="quantity">Cantidad *</label>
                            <input type="number" id="quantity" name="quantity" 
                                   required min="1" step="1" class="form-control">
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="reason">Motivo del Ajuste</label>
                            <textarea id="reason" name="reason" class="form-control" rows="3" 
                                      placeholder="Ej: Compra nueva, Daño, Pérdida, Venta..."></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="adjust_stock" class="btn btn-primary">
                            <i class="fas fa-check"></i> Aplicar Ajuste
                        </button>
                        <a href="inventory.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <style>
        .stock-info {
            display: flex;
            gap: 2rem;
            margin-top: 1rem;
        }
        
        .stock-current, .stock-min {
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            min-width: 150px;
        }
        
        .stock-current span, .stock-min span {
            display: block;
        }
        
        .stock-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #172743;
        }
        </style>
        
    <?php elseif ($action == 'view' && $product): ?>
        <!-- Vista detallada del producto -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-box-open"></i> Detalles del Producto</h3>
                <div>
                    <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-edit"></i> Editar
                    </a>
                    <a href="inventory.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            
            <div class="card-body compact">
                <div class="product-header">
                    <div class="product-icon">
                        <?php 
                        $icons = [
                            'equipment' => 'fas fa-dumbbell',
                            'supplement' => 'fas fa-capsules',
                            'clothing' => 'fas fa-tshirt',
                            'other' => 'fas fa-box'
                        ];
                        $icon = $icons[$product['category']] ?? 'fas fa-box';
                        ?>
                        <i class="<?php echo $icon; ?>"></i>
                    </div>
                    <div class="product-title">
                        <h2><?php echo htmlspecialchars($product['item_name']); ?></h2>
                        <div class="product-subtitle">
                            <span class="badge category-<?php echo $product['category']; ?>">
                                <?php echo ucfirst($product['category']); ?>
                            </span>
                            <span class="badge status-<?php echo $product['status']; ?>">
                                <?php echo $product['status'] == 'available' ? 'Disponible' : 
                                       ($product['status'] == 'low_stock' ? 'Stock Bajo' : 'Sin Stock'); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="product-stats">
                    <div class="stat-card small">
                        <div class="stat-label">Stock Actual</div>
                        <div class="stat-value <?php echo $product['quantity'] <= $product['min_quantity'] ? 'text-danger' : ''; ?>">
                            <?php echo $product['quantity']; ?>
                        </div>
                    </div>
                    
                    <div class="stat-card small">
                        <div class="stat-label">Stock Mínimo</div>
                        <div class="stat-value"><?php echo $product['min_quantity']; ?></div>
                    </div>
                    
                    <div class="stat-card small">
                        <div class="stat-label">Precio Unitario</div>
                        <div class="stat-value">S/ <?php echo number_format($product['unit_price'] ?? 0, 2); ?></div>
                    </div>
                    
                    <div class="stat-card small">
                        <div class="stat-label">Valor Total</div>
                        <div class="stat-value">S/ <?php echo number_format(($product['quantity'] * ($product['unit_price'] ?? 0)), 2); ?></div>
                    </div>
                </div>
                
                <div class="product-details">
                    <div class="detail-section">
                        <h4><i class="fas fa-info-circle"></i> Información General</h4>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Proveedor:</label>
                                <span><?php echo $product['supplier_name'] ? htmlspecialchars($product['supplier_name']) : 
                                       ($product['supplier'] ? htmlspecialchars($product['supplier']) : '<em>No especificado</em>'); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Ubicación:</label>
                                <span><?php echo $product['location'] ? htmlspecialchars($product['location']) : '<em>No especificada</em>'; ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Última Reposición:</label>
                                <span><?php echo $product['last_restock_date'] ? date('d/m/Y', strtotime($product['last_restock_date'])) : '<em>Nunca</em>'; ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Registrado:</label>
                                <span><?php echo date('d/m/Y H:i', strtotime($product['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($product['notes']): ?>
                    <div class="detail-section">
                        <h4><i class="fas fa-sticky-note"></i> Notas</h4>
                        <div class="notes-content">
                            <?php echo nl2br(htmlspecialchars($product['notes'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="product-actions">
                    <a href="?action=adjust&id=<?php echo $id; ?>" class="btn btn-warning">
                        <i class="fas fa-exchange-alt"></i> Ajustar Stock
                    </a>
                </div>
            </div>
        </div>
        
        <style>
        .product-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .product-icon {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            background: linear-gradient(135deg, #3498db, #2ecc71);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }
        
        .product-title h2 {
            margin: 0 0 0.5rem;
            color: #172743;
        }
        
        .product-subtitle {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .category-equipment { background: #3498db; color: white; }
        .category-supplement { background: #2ecc71; color: white; }
        .category-clothing { background: #e74c3c; color: white; }
        .category-other { background: #95a5a6; color: white; }
        
        .product-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card.small {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-card.small .stat-label {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .stat-card.small .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #172743;
        }
        
        .text-danger {
            color: #e74c3c !important;
        }
        
        .product-details {
            display: grid;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .detail-section h4 {
            margin: 0 0 1rem;
            color: #172743;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .detail-item label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #666;
        }
        
        .detail-item span {
            color: #172743;
        }
        
        .product-actions {
            display: flex;
            gap: 1rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e9ecef;
        }
        </style>
        
    <?php else: ?>
        <!-- Filtros -->
        <div class="card compact" style="margin-bottom: 1.5rem;">
            <div class="card-body compact">
                <form method="GET" action="inventory.php" class="search-form">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Buscar producto..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        </div>
                        
                        <div class="filter-group">
                            <select name="category" class="form-control">
                                <option value="">Todas las categorías</option>
                                <option value="equipment" <?php echo $category_filter == 'equipment' ? 'selected' : ''; ?>>Equipo</option>
                                <option value="supplement" <?php echo $category_filter == 'supplement' ? 'selected' : ''; ?>>Suplemento</option>
                                <option value="clothing" <?php echo $category_filter == 'clothing' ? 'selected' : ''; ?>>Ropa</option>
                                <option value="other" <?php echo $category_filter == 'other' ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <select name="status" class="form-control">
                                <option value="">Todos los estados</option>
                                <option value="available" <?php echo $status_filter == 'available' ? 'selected' : ''; ?>>Disponible</option>
                                <option value="low_stock" <?php echo $status_filter == 'low_stock' ? 'selected' : ''; ?>>Stock Bajo</option>
                                <option value="out_of_stock" <?php echo $status_filter == 'out_of_stock' ? 'selected' : ''; ?>>Sin Stock</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filtrar
                            </button>
                            <a href="inventory.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Alertas de stock bajo -->
        <?php if ($low_stock_count > 0 || $out_of_stock_count > 0): ?>
        <div class="alert alert-warning compact" style="margin-bottom: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <i class="fas fa-exclamation-triangle" style="font-size: 1.5rem;"></i>
                <div>
                    <strong>Atención:</strong> 
                    <?php if ($out_of_stock_count > 0): ?>
                        <span><?php echo $out_of_stock_count; ?> producto(s) sin stock</span>
                    <?php endif; ?>
                    <?php if ($low_stock_count > 0): ?>
                        <span><?php echo $low_stock_count; ?> producto(s) con stock bajo</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Lista de Inventario -->
        <div class="card compact">
            <div class="card-header compact">
                <h3><i class="fas fa-list"></i> Inventario</h3>
                <span class="badge badge-primary"><?php echo count($inventory); ?> productos</span>
            </div>
            
            <div class="card-body compact">
                <?php if (count($inventory) > 0): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Categoría</th>
                                    <th>Stock</th>
                                    <th>Estado</th>
                                    <th>Precio Unit.</th>
                                    <th>Valor Total</th>
                                    <th>Proveedor</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($inventory as $item): 
                                    $total_value = $item['quantity'] * ($item['unit_price'] ?? 0);
                                ?>
                                <tr>
                                    <td>
                                        <div class="product-info-small">
                                            <?php 
                                            $icons = [
                                                'equipment' => 'fas fa-dumbbell',
                                                'supplement' => 'fas fa-capsules',
                                                'clothing' => 'fas fa-tshirt',
                                                'other' => 'fas fa-box'
                                            ];
                                            $icon = $icons[$item['category']] ?? 'fas fa-box';
                                            ?>
                                            <div class="product-icon-small" style="background: <?php echo $item['quantity'] <= $item['min_quantity'] ? '#e74c3c' : '#3498db'; ?>;">
                                                <i class="<?php echo $icon; ?>"></i>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                                <?php if ($item['location']): ?>
                                                    <div class="text-muted" style="font-size: 0.85rem;">
                                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location']); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge category-<?php echo $item['category']; ?>">
                                            <?php echo ucfirst($item['category']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="stock-display">
                                            <span class="stock-quantity <?php echo $item['quantity'] <= $item['min_quantity'] ? 'text-danger' : ''; ?>">
                                                <?php echo $item['quantity']; ?>
                                            </span>
                                            <small class="text-muted">/ <?php echo $item['min_quantity']; ?> min</small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge status-<?php echo $item['status']; ?>">
                                            <?php echo $item['status'] == 'available' ? 'Disponible' : 
                                                   ($item['status'] == 'low_stock' ? 'Bajo' : 'Agotado'); ?>
                                        </span>
                                    </td>
                                    <td>S/ <?php echo number_format($item['unit_price'] ?? 0, 2); ?></td>
                                    <td>S/ <?php echo number_format($total_value, 2); ?></td>
                                    <td>
                                        <?php echo $item['supplier_name'] ? htmlspecialchars($item['supplier_name']) : 
                                               ($item['supplier'] ? htmlspecialchars(substr($item['supplier'], 0, 20)) . '...' : '-'); ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?action=view&id=<?php echo $item['id']; ?>" 
                                               class="btn-action btn-view" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?action=edit&id=<?php echo $item['id']; ?>" 
                                               class="btn-action btn-edit" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?action=adjust&id=<?php echo $item['id']; ?>" 
                                               class="btn-action btn-warning" title="Ajustar Stock" style="background: #f39c12;">
                                                <i class="fas fa-exchange-alt"></i>
                                            </a>
                                            <form method="POST" action="?action=delete&id=<?php echo $item['id']; ?>" 
                                                  class="d-inline" onsubmit="return confirm('¿Eliminar este producto?');">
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
                        <i class="fas fa-boxes"></i>
                        <p>No hay productos en el inventario</p>
                        <a href="?action=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Agregar Primer Producto
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
        .product-info-small {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .product-icon-small {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        
        .stock-display {
            display: flex;
            align-items: baseline;
            gap: 5px;
        }
        
        .stock-quantity {
            font-size: 1.1rem;
            font-weight: 600;
        }
        </style>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>