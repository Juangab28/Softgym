<?php
// Incluir config y auth solo si no están incluidos
if (!isset($pdo)) {
    include 'config.php';
}
if (!function_exists('isLoggedIn')) {
    include 'auth.php';
}

// Verificar que el usuario esté logueado
if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SoftGym - Titanium Fitness</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    /* Layout principal con sidebar */
    body {
        display: flex;
        min-height: 100vh;
        margin: 0;
        background: #f5f7fa;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    /* Sidebar */
    .sidebar {
        width: 260px;
        background: linear-gradient(180deg, #172743 0%, #1e3a5f 100%);
        color: white;
        display: flex;
        flex-direction: column;
        box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
        z-index: 1000;
        position: fixed;
        height: 100vh;
        overflow-y: auto;
    }
    
    /* Logo */
    .sidebar-logo {
        padding: 1.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        text-align: center;
    }
    
    .logo-img {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        background: white;
        padding: 8px;
        margin: 0 auto 1rem;
        display: block;
    }
    
    .sidebar-logo h1 {
        font-size: 1.2rem;
        margin: 0;
        font-weight: 600;
        color: white;
    }
    
    .sidebar-logo p {
        font-size: 0.8rem;
        opacity: 0.8;
        margin: 0.3rem 0 0;
    }
    
    /* Navegación */
    .sidebar-nav {
        flex: 1;
        padding: 1.5rem 0;
    }
    
    .nav-section {
        margin-bottom: 1.5rem;
    }
    
    .nav-section-title {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 0 1.5rem 0.5rem;
        color: rgba(255, 255, 255, 0.6);
        font-weight: 600;
    }
    
    .nav-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0.9rem 1.5rem;
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        transition: all 0.3s;
        border-left: 3px solid transparent;
        font-weight: 500;
    }
    
    .nav-link:hover {
        background: rgba(255, 255, 255, 0.1);
        color: white;
        border-left-color: #3498db;
    }
    
    .nav-link.active {
        background: rgba(255, 255, 255, 0.15);
        color: white;
        border-left-color: #2ecc71;
        font-weight: 600;
    }
    
    .nav-link i {
        width: 20px;
        text-align: center;
        font-size: 1.1rem;
    }
    
    /* Usuario */
    .sidebar-user {
        padding: 1.5rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        background: rgba(0, 0, 0, 0.1);
    }
    
    .user-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #3498db, #2ecc71);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    
    .user-details {
        flex: 1;
    }
    
    .user-name {
        font-weight: 600;
        font-size: 0.95rem;
        margin-bottom: 2px;
    }
    
    .user-role {
        font-size: 0.8rem;
        opacity: 0.8;
        display: block;
    }
    
    .logout-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 0.8rem 1.5rem;
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        transition: all 0.3s;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        font-weight: 500;
    }
    
    .logout-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        color: white;
    }
    
    .logout-btn i {
        font-size: 1.1rem;
    }
    
    /* Contenido principal */
    .main-content {
        flex: 1;
        margin-left: 260px;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }
    
    /* Header superior */
    .top-header {
        background: white;
        padding: 1rem 2rem;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
        z-index: 100;
    }
    
    .page-title {
        margin: 0;
        color: #172743;
        font-size: 1.5rem;
        font-weight: 600;
    }
    
    .page-title i {
        margin-right: 10px;
        color: #3498db;
    }
    
    .header-actions {
        display: flex;
        gap: 15px;
        align-items: center;
    }
    
    .quick-stats {
        display: flex;
        gap: 15px;
    }
    
    .stat-badge {
        background: #f8f9fa;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid #e9ecef;
    }
    
    .stat-badge i {
        color: #3498db;
    }
    
    /* Toggle para mobile */
    .sidebar-toggle {
        display: none;
        background: none;
        border: none;
        color: #172743;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 5px;
    }
    
    /* Responsive */
    @media (max-width: 992px) {
        .sidebar {
            transform: translateX(-100%);
            transition: transform 0.3s;
            width: 280px;
        }
        
        .sidebar.active {
            transform: translateX(0);
        }
        
        .main-content {
            margin-left: 0;
        }
        
        .sidebar-toggle {
            display: block;
        }
        
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }
        
        .overlay.active {
            display: block;
        }
    }
    
    @media (max-width: 768px) {
        .top-header {
            padding: 1rem;
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }
        
        .header-actions {
            width: 100%;
            justify-content: space-between;
        }
        
        .quick-stats {
            display: none;
        }
    }
    
    /* Scrollbar personalizado */
    .sidebar::-webkit-scrollbar {
        width: 5px;
    }
    
    .sidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.05);
    }
    
    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 3px;
    }
    
    .sidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.3);
    }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <!-- Logo -->
        <div class="sidebar-logo">
            <img src="../img/logo-gym.png" alt="Logo Titanium Fitness" class="logo-img" 
                 onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjYwIiBoZWlnaHQ9IjYwIiByeD0iMzAiIGZpbGw9IiMxNzI3NDMiLz4KPHBhdGggZD0iTTIwIDQwTDI4IDMyTDM2IDQwIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMyIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+CjxwYXRoIGQ9Ik00MCAyMEwzMiAyOEwyNCAyMCIgc3Ryb2tlPSIjZmZmZmZmIiBzdHJva2Utd2lkdGg9IjMiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPgo8Y2lyY2xlIGN4PSIzMCIgY3k9IjMwIiByPSI4IiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMyIgZmlsbD0idHJhbnNwYXJlbnQiLz4KPC9zdmc+Cg=='">
            <h1>SoftGym</h1>
            <p>Titanium Fitness</p>
        </div>
        
        <!-- Navegación -->
        <div class="sidebar-nav">
            <?php if ($_SESSION['user_role'] == 'admin'): ?>
                <div class="nav-section">
                    <div class="nav-section-title">Principal</div>
                    <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Administración</div>
                    <a href="users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users-cog"></i>
                        <span>Usuarios Sistema</span>
                    </a>
                    <a href="members.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'members.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Socios</span>
                    </a>
                    <a href="memberships.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'memberships.php' ? 'active' : ''; ?>">
                        <i class="fas fa-credit-card"></i>
                        <span>Membresías</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Operaciones</div>
                    <a href="payments.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'active' : ''; ?>">
                        <i class="fas fa-cash-register"></i>
                        <span>Pagos</span>
                    </a>
                    <a href="checkin.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'checkin.php' ? 'active' : ''; ?>">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Check-in</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Servicios</div>
                    <a href="classes.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'classes.php' ? 'active' : ''; ?>">
                        <i class="fas fa-dumbbell"></i>
                        <span>Clases</span>
                    </a>
                    <a href="trainers.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'trainers.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-tie"></i>
                        <span>Entrenadores</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Inventario</div>
                    <a href="inventory.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'active' : ''; ?>">
                        <i class="fas fa-boxes"></i>
                        <span>Inventario</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Reportes</div>
                    <a href="reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reportes</span>
                    </a>
                </div>
                
            <?php elseif ($_SESSION['user_role'] == 'trainer'): ?>
                <div class="nav-section">
                    <div class="nav-section-title">Principal</div>
                    <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Mis Clases</div>
                    <a href="my_classes.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'my_classes.php' ? 'active' : ''; ?>">
                        <i class="fas fa-dumbbell"></i>
                        <span>Mis Clases</span>
                    </a>
                    <a href="schedule.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'schedule.php' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Horario</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Mis Alumnos</div>
                    <a href="my_members.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'my_members.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Mis Alumnos</span>
                    </a>
                    <a href="progress.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'progress.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i>
                        <span>Progresos</span>
                    </a>
                </div>
                
            <?php elseif ($_SESSION['user_role'] == 'receptionist'): ?>
                <div class="nav-section">
                    <div class="nav-section-title">Principal</div>
                    <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Operaciones</div>
                    <a href="checkin.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'checkin.php' ? 'active' : ''; ?>">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Check-in</span>
                    </a>
                    <a href="payments.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'active' : ''; ?>">
                        <i class="fas fa-cash-register"></i>
                        <span>Pagos</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Consulta</div>
                    <a href="members.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'members.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Socios</span>
                    </a>
                    <a href="schedule.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'schedule.php' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Horario</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Información de usuario -->
        <div class="sidebar-user">
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <div class="user-name"><?php echo $_SESSION['full_name']; ?></div>
                    <span class="user-role">
                        <?php 
                        $role_names = [
                            'admin' => 'Administrador',
                            'trainer' => 'Entrenador',
                            'receptionist' => 'Recepcionista'
                        ];
                        echo $role_names[$_SESSION['user_role']] ?? ucfirst($_SESSION['user_role']);
                        ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Logout -->
        <a href="../logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Cerrar Sesión</span>
        </a>
    </div>
    
    <!-- Overlay para mobile -->
    <div class="overlay" id="overlay"></div>
    
    <!-- Contenido principal -->
    <div class="main-content">
        <!-- Header superior -->
        <div class="top-header">
            <div>
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title" id="pageTitle">
                    <?php 
                    // Título dinámico basado en la página actual
                    $page_titles = [
                        'dashboard.php' => '<i class="fas fa-tachometer-alt"></i> Dashboard',
                        'users.php' => '<i class="fas fa-users-cog"></i> Usuarios del Sistema',
                        'members.php' => '<i class="fas fa-users"></i> Gestión de Socios',
                        'memberships.php' => '<i class="fas fa-credit-card"></i> Membresías',
                        'payments.php' => '<i class="fas fa-cash-register"></i> Pagos',
                        'classes.php' => '<i class="fas fa-dumbbell"></i> Clases',
                        'trainers.php' => '<i class="fas fa-user-tie"></i> Entrenadores',
                        'inventory.php' => '<i class="fas fa-boxes"></i> Inventario',
                        'reports.php' => '<i class="fas fa-chart-bar"></i> Reportes',
                        'checkin.php' => '<i class="fas fa-sign-in-alt"></i> Check-in',
                        'my_classes.php' => '<i class="fas fa-dumbbell"></i> Mis Clases',
                        'my_members.php' => '<i class="fas fa-users"></i> Mis Alumnos',
                        'schedule.php' => '<i class="fas fa-calendar-alt"></i> Horario',
                        'progress.php' => '<i class="fas fa-chart-line"></i> Progresos'
                    ];
                    $current_page = basename($_SERVER['PHP_SELF']);
                    echo $page_titles[$current_page] ?? '<i class="fas fa-home"></i> SoftGym';
                    ?>
                </h1>
            </div>
            
            <div class="header-actions">
                <div class="quick-stats">
                    <?php if ($_SESSION['user_role'] == 'admin'): ?>
                        <div class="stat-badge">
                            <i class="fas fa-users"></i>
                            <span id="memberCount">Socios: 0</span>
                        </div>
                        <div class="stat-badge">
                            <i class="fas fa-dumbbell"></i>
                            <span id="classCount">Clases: 0</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="user-badge">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="font-size: 0.9rem; text-align: right;">
                            <div style="font-weight: 600;"><?php echo $_SESSION['full_name']; ?></div>
                            <div style="color: #666; font-size: 0.8rem;">
                                <?php echo date('d/m/Y'); ?> • <?php echo date('H:i'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Contenido de la página -->
        <div class="content-wrapper">
            <!-- Aquí va el contenido específico de cada página -->