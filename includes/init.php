<?php
// Definir rutas base
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/');
define('INCLUDES_PATH', APP_PATH . 'includes/');
define('ADMIN_PATH', APP_PATH . 'admin/');
define('UPLOADS_PATH', APP_PATH . 'uploads/');

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cargar configuración
require_once INCLUDES_PATH . 'config.php';

// Cargar funciones
require_once INCLUDES_PATH . 'functions.php';

// Cargar autenticación
require_once INCLUDES_PATH . 'auth.php';

// Verificar instalación del sistema
function checkSystemInstallation() {
    try {
        $pdo = getDB();
        
        // Verificar tablas esenciales
        $required_tables = ['users', 'members', 'membership_types', 'memberships'];
        foreach ($required_tables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() == 0) {
                return false;
            }
        }
        
        // Verificar usuario admin
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin' AND status = 'active'");
        $result = $stmt->fetch();
        if ($result['count'] == 0) {
            return false;
        }
        
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

// Cargar configuración del sistema desde la base de datos
function loadSystemSettings() {
    try {
        $pdo = getDB();
        $stmt = $pdo->query("SELECT `key`, `value` FROM settings");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Definir constantes de configuración
        foreach ($settings as $key => $value) {
            if (!defined(strtoupper($key))) {
                define(strtoupper($key), $value);
            }
        }
        
        return $settings;
    } catch(PDOException $e) {
        return [];
    }
}

// Inicializar configuración
if (checkSystemInstallation()) {
    $system_settings = loadSystemSettings();
    
    // Establecer zona horaria
    if (defined('TIMEZONE')) {
        date_default_timezone_set(TIMEZONE);
    } else {
        date_default_timezone_set('America/Lima');
    }
    
    // Establecer locale para fechas
    setlocale(LC_TIME, 'es_ES.UTF-8');
}

// Manejo de errores personalizado
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $error_types = [
        E_ERROR => 'Error',
        E_WARNING => 'Warning',
        E_PARSE => 'Parse Error',
        E_NOTICE => 'Notice',
        E_USER_ERROR => 'User Error',
        E_USER_WARNING => 'User Warning',
        E_USER_NOTICE => 'User Notice'
    ];
    
    $error_type = $error_types[$errno] ?? 'Unknown Error';
    
    // Log del error
    error_log("[$error_type] $errstr in $errfile on line $errline");
    
    // Mostrar error solo en desarrollo
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 1rem; margin: 1rem; border-radius: 5px; border: 1px solid #f5c6cb;'>
                <strong>$error_type:</strong> $errstr<br>
                <small>File: $errfile (Line: $errline)</small>
              </div>";
    }
    
    return true;
}

set_error_handler("customErrorHandler");

// Manejo de excepciones
function customExceptionHandler($exception) {
    error_log("Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . ":" . $exception->getLine());
    
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 1rem; margin: 1rem; border-radius: 5px; border: 1px solid #f5c6cb;'>
                <strong>Exception:</strong> " . $exception->getMessage() . "<br>
                <small>File: " . $exception->getFile() . " (Line: " . $exception->getLine() . ")</small>
              </div>";
    } else {
        // En producción, mostrar mensaje genérico
        header("Location: error.php?code=500");
    }
}

set_exception_handler("customExceptionHandler");

// Función de autoload para clases
spl_autoload_register(function ($class_name) {
    $directories = [
        INCLUDES_PATH . 'classes/',
        ADMIN_PATH . 'classes/',
        APP_PATH . 'models/',
        APP_PATH . 'controllers/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});
?>