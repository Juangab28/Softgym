<?php
// Incluir config solo si no está incluido
if (!isset($pdo)) {
    include 'config.php';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

function redirectBasedOnRole() {
    if (isLoggedIn()) {
        $role = getUserRole();
        switch($role) {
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
    }
}

function hasPermission($requiredRole) {
    $userRole = getUserRole();
    $rolesHierarchy = ['receptionist' => 1, 'trainer' => 2, 'admin' => 3];
    
    return isset($rolesHierarchy[$userRole]) && 
           $rolesHierarchy[$userRole] >= $rolesHierarchy[$requiredRole];
}
?>