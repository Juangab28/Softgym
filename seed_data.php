<?php
include 'includes/config.php';

// Insertar datos de prueba
try {
    // Insertar profesores adicionales
    $teachers = [
        ['username' => 'mgarcia', 'password' => password_hash('password', PASSWORD_DEFAULT), 'email' => 'mgarcia@uac.edu.pe', 'full_name' => 'María García', 'role' => 'teacher'],
        ['username' => 'jlopez', 'password' => password_hash('password', PASSWORD_DEFAULT), 'email' => 'jlopez@uac.edu.pe', 'full_name' => 'José López', 'role' => 'teacher']
    ];
    
    foreach ($teachers as $teacher) {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(array_values($teacher));
    }
    
    // Insertar estudiantes adicionales
    for ($i = 2; $i <= 10; $i++) {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            "estudiante$i",
            password_hash('password', PASSWORD_DEFAULT),
            "estudiante$i@uac.edu.pe",
            "Estudiante Ejemplo $i",
            "student"
        ]);
    }
    
    echo "Datos de prueba insertados correctamente!";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>