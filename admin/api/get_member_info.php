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

$member_code = $_GET['code'] ?? '';

if (empty($member_code)) {
    echo json_encode(['success' => false, 'message' => 'Código de socio requerido']);
    exit();
}

try {
    // Buscar socio
    $stmt = $pdo->prepare("SELECT * FROM members WHERE member_code = ? AND status = 'active'");
    $stmt->execute([$member_code]);
    $member = $stmt->fetch();
    
    if (!$member) {
        echo json_encode(['success' => false, 'message' => 'Socio no encontrado o inactivo']);
        exit();
    }
    
    // Buscar membresía activa
    $stmt = $pdo->prepare("SELECT m.*, mt.name as type_name 
        FROM memberships m 
        JOIN membership_types mt ON m.membership_type_id = mt.id 
        WHERE m.member_id = ? AND m.status = 'active' AND m.end_date >= CURDATE()
        ORDER BY m.end_date DESC LIMIT 1");
    $stmt->execute([$member['id']]);
    $membership = $stmt->fetch();
    
    // Formatear fecha para mostrar
    if ($membership) {
        $membership['end_date'] = date('d/m/Y', strtotime($membership['end_date']));
    }
    
    echo json_encode([
        'success' => true,
        'member' => $member,
        'membership' => $membership
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}