<?php
// Script para crear la estructura de uploads
$upload_dirs = [
    'materials',
    'activities', 
    'submissions'
];

$base_path = __DIR__ . '/uploads/';

foreach ($upload_dirs as $dir) {
    $full_path = $base_path . $dir;
    if (!is_dir($full_path)) {
        mkdir($full_path, 0777, true);
        echo "Creada carpeta: $full_path<br>";
    } else {
        echo "La carpeta ya existe: $full_path<br>";
    }
}

// Crear archivo .htaccess para seguridad
$htaccess_content = "Order Deny,Allow\nDeny from all\n";
file_put_contents($base_path . '.htaccess', $htaccess_content);
echo "Archivo .htaccess creado para seguridad<br>";

echo "Estructura de uploads creada correctamente!";
?>