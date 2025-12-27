<?php
// Evitar que session_start() se ejecute múltiples veces
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Evitar redefinición de constantes
if (!defined('DB_HOST')) {
    // Configuración de la base de datos para SoftGym
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'softgym');
    define('SITE_NAME', 'SoftGym - Titanium Fitness');
    define('SITE_URL', 'http://localhost/softgym/');
}

// Conectar a la base de datos solo si no existe la conexión
if (!isset($pdo)) {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        die("ERROR: No se pudo conectar a la base de datos. " . $e->getMessage());
    }
}

// Configuración de uploads
if (!defined('UPLOAD_PATH')) {
    define('UPLOAD_PATH', __DIR__ . '/../uploads/');
}
?>