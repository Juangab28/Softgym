<?php
include '../includes/config.php';
include '../includes/auth.php';

redirectIfNotLoggedIn();
if (!hasPermission('student')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submission_id'])) {
    $submission_id = $_POST['submission_id'];
    $student_id = $_SESSION['user_id'];
    
    try {
        // Verificar que la entrega pertenece al estudiante
        $stmt = $pdo->prepare("SELECT * FROM activity_submissions WHERE id = ? AND student_id = ?");
        $stmt->execute([$submission_id, $student_id]);
        $submission = $stmt->fetch();
        
        if (!$submission) {
            echo json_encode(['success' => false, 'message' => 'Entrega no encontrada']);
            exit();
        }
        
        // Eliminar respuestas del cuestionario
        $stmt = $pdo->prepare("DELETE FROM quiz_answers WHERE submission_id = ?");
        $stmt->execute([$submission_id]);
        
        // Eliminar la entrega
        $stmt = $pdo->prepare("DELETE FROM activity_submissions WHERE id = ?");
        $stmt->execute([$submission_id]);
        
        echo json_encode(['success' => true, 'message' => 'Intento eliminado correctamente']);
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida']);
}
?>