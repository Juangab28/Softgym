<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';

redirectIfNotLoggedIn();
if (!hasPermission('teacher')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['material_id'])) {
    $material_id = $_POST['material_id'];
    $teacher_id = $_SESSION['user_id'];
    
    try {
        // Verificar que el material pertenece al profesor
        $stmt = $pdo->prepare("SELECT * FROM materials WHERE id = ? AND uploaded_by = ?");
        $stmt->execute([$material_id, $teacher_id]);
        $material = $stmt->fetch();
        
        if (!$material) {
            echo json_encode(['success' => false, 'message' => 'Material no encontrado o no tienes permisos']);
            exit();
        }
        
        // Eliminar el archivo físico
        $file_deleted = deleteFile($material['file_path'], 'materials');
        
        // Eliminar el registro de la base de datos
        $stmt = $pdo->prepare("DELETE FROM materials WHERE id = ? AND uploaded_by = ?");
        $stmt->execute([$material_id, $teacher_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Material eliminado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar el material']);
        }
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida']);
}
?>