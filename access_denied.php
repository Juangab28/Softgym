<?php include 'includes/header.php'; ?>
<div class="main-content">
    <div class="container">
        <div class="card text-center" style="max-width: 500px; margin: 5rem auto;">
            <div class="card-body">
                <div class="mb-4">
                    <i class="fas fa-lock fa-4x" style="color: #e74c3c;"></i>
                </div>
                <h2>Acceso Restringido</h2>
                <p class="text-muted">No tienes los permisos necesarios para acceder a esta sección del sistema.</p>
                <div class="mt-4">
                    <a href="dashboard.php" class="btn gym-btn"><i class="fas fa-home"></i> Volver al Dashboard</a>
                    <a href="javascript:history.back()" class="btn" style="background: #6c757d; color: white;"><i class="fas fa-arrow-left"></i> Volver Atrás</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>