<?php
include '../../includes/config.php';

header('Content-Type: application/json');

// Solo permitir acceso desde checkin.php
$allowed_referer = '/softgym/admin/checkin.php';
if (!isset($_SERVER['HTTP_REFERER']) || strpos($_SERVER['HTTP_REFERER'], $allowed_referer) === false) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso no autorizado']);
    exit();
}

$query = $_GET['q'] ?? '';

if (empty($query) || strlen($query) < 2) {
    echo json_encode(['success' => false, 'message' => 'Mínimo 2 caracteres']);
    exit();
}

try {
    // Buscar socios activos
    $stmt = $pdo->prepare("SELECT id, member_code, first_name, last_name, status 
        FROM members 
        WHERE (first_name LIKE ? OR last_name LIKE ? OR member_code LIKE ?) 
        AND status = 'active'
        ORDER BY first_name, last_name 
        LIMIT 10");
    $search_term = "%$query%";
    $stmt->execute([$search_term, $search_term, $search_term]);
    $members = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'members' => $members
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}