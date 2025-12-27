<?php
include 'includes/config.php';
include 'includes/auth.php';
redirectIfNotLoggedIn();

if (isset($_GET['file']) && isset($_GET['type'])) {
    $file = basename($_GET['file']);
    $type = $_GET['type'];
    
    $valid_types = ['material', 'activity', 'submission'];
    if (!in_array($type, $valid_types)) {
        die("Tipo de archivo no válido");
    }
    
    $file_path = UPLOAD_PATH . $type . 's/' . $file;
    
    if (file_exists($file_path)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
        exit;
    } else {
        die("Archivo no encontrado");
    }
} else {
    die("Parámetros incorrectos");
}
?>