<?php
session_start();

// Si el usuario ya está logueado, redirigir según su rol
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
    switch($_SESSION['user_role']) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'trainer':
            header("Location: trainer/dashboard.php");
            break;
        case 'receptionist':
            header("Location: receptionist/dashboard.php");
            break;
        default:
            header("Location: login.php");
    }
    exit();
} else {
    // Si no está logueado, ir al login
    header("Location: login.php");
    exit();
}
?>