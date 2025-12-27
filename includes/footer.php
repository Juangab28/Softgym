<?php
// Cerrar divs abiertos en header.php
?>
        </div> <!-- Cierre de content-wrapper -->
        
        <footer class="footer">
            <div class="footer-content">
                <div class="footer-logo">
                    <i class="fas fa-dumbbell"></i>
                    <span>SoftGym</span>
                </div>
                <p>Titanium Fitness &copy; <?php echo date('Y'); ?> - Sistema de Gestión de Gimnasio</p>
                <div class="footer-links">
                    <span><i class="fas fa-server"></i> v1.0.0</span>
                    <span><i class="fas fa-user"></i> <?php echo $_SESSION['full_name']; ?></span>
                </div>
            </div>
        </footer>
    </div> <!-- Cierre de main-content -->
    
    <script>
    // Toggle sidebar en mobile
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('overlay');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });
    }
    
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    }
    
    // Cargar estadísticas rápidas (para admin)
    <?php if ($_SESSION['user_role'] == 'admin'): ?>
    document.addEventListener('DOMContentLoaded', function() {
        // Aquí puedes hacer una llamada AJAX para obtener estadísticas en tiempo real
        // Por ahora usaremos datos estáticos o podemos cargarlos del dashboard
        
        // Simulación de carga
        setTimeout(() => {
            document.getElementById('memberCount').textContent = 'Socios: 150';
            document.getElementById('classCount').textContent = 'Clases: 12';
        }, 500);
    });
    <?php endif; ?>
    
    // Detectar página actual y actualizar título
    document.addEventListener('DOMContentLoaded', function() {
        const pageTitle = document.getElementById('pageTitle');
        const currentPath = window.location.pathname;
        const pageName = currentPath.split('/').pop();
        
        // Actualizar título si no está definido
        if (pageTitle && pageTitle.textContent.includes('SoftGym')) {
            const pageNames = {
                'dashboard.php': 'Dashboard',
                'users.php': 'Usuarios del Sistema',
                'members.php': 'Gestión de Socios',
                'payments.php': 'Pagos',
                'classes.php': 'Clases',
                'trainers.php': 'Entrenadores',
                'inventory.php': 'Inventario',
                'reports.php': 'Reportes',
                'checkin.php': 'Check-in'
            };
            
            if (pageNames[pageName]) {
                const icon = pageTitle.querySelector('i')?.className || 'fas fa-home';
                pageTitle.innerHTML = `<i class="${icon}"></i> ${pageNames[pageName]}`;
            }
        }
    });
    </script>
    
    <!-- Agregar estilos para el footer -->
    <style>
    .content-wrapper {
        flex: 1;
        padding: 2rem;
    }
    
    .footer {
        background: white;
        padding: 1.5rem 2rem;
        border-top: 1px solid #e9ecef;
        margin-top: auto;
    }
    
    .footer-content {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .footer-logo {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: bold;
        color: #172743;
        font-size: 1.2rem;
    }
    
    .footer p {
        margin: 0;
        color: #6c757d;
        font-size: 0.9rem;
    }
    
    .footer-links {
        display: flex;
        gap: 20px;
        font-size: 0.85rem;
        color: #6c757d;
    }
    
    .footer-links span {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    @media (max-width: 768px) {
        .content-wrapper {
            padding: 1rem;
        }
        
        .footer-content {
            flex-direction: column;
            text-align: center;
            gap: 0.5rem;
        }
        
        .footer-links {
            justify-content: center;
        }
    }
    </style>
</body>
</html>