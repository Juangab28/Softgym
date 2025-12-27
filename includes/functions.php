<?php
// FUNCIONES DE SEGURIDAD
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    // Validar teléfono peruano (9 dígitos)
    return preg_match('/^9[0-9]{8}$/', $phone);
}

function validateDNI($dni) {
    // Validar DNI peruano (8 dígitos)
    return preg_match('/^[0-9]{8}$/', $dni);
}

function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// FUNCIONES DE ARCHIVOS
function uploadFile($file, $directory, $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf']) {
    $target_dir = UPLOADS_PATH . $directory . '/';
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $fileExtension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
    $target_file = $target_dir . $fileName;
    
    // Validar tipo de archivo
    if (!in_array($fileExtension, $allowed_types)) {
        return [
            'success' => false, 
            'message' => 'Tipo de archivo no permitido. Solo se permiten: ' . implode(', ', $allowed_types)
        ];
    }
    
    // Validar tamaño (10MB máximo)
    if ($file["size"] > 10000000) {
        return ['success' => false, 'message' => 'Archivo demasiado grande (máx. 10MB)'];
    }
    
    // Validar si es imagen
    if (in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif'])) {
        $check = getimagesize($file["tmp_name"]);
        if ($check === false) {
            return ['success' => false, 'message' => 'El archivo no es una imagen válida'];
        }
    }
    
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return [
            'success' => true, 
            'file_path' => $directory . '/' . $fileName,
            'file_name' => $fileName
        ];
    } else {
        return ['success' => false, 'message' => 'Error al subir archivo'];
    }
}

function deleteFile($file_path) {
    $full_path = UPLOADS_PATH . $file_path;
    if (file_exists($full_path) && is_file($full_path)) {
        return unlink($full_path);
    }
    return false;
}

// FUNCIONES DE FECHAS
function formatDate($date, $format = null) {
    if (empty($date)) return '';
    
    if ($format === null) {
        $format = defined('DATE_FORMAT') ? DATE_FORMAT : 'd/m/Y';
    }
    
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = null) {
    if (empty($datetime)) return '';
    
    if ($format === null) {
        $time_format = (defined('TIME_FORMAT') && TIME_FORMAT == '12') ? 'h:i A' : 'H:i';
        $format = defined('DATE_FORMAT') ? DATE_FORMAT . ' ' . $time_format : 'd/m/Y H:i';
    }
    
    return date($format, strtotime($datetime));
}

function calculateAge($birth_date) {
    if (empty($birth_date)) return '';
    $birth = new DateTime($birth_date);
    $today = new DateTime();
    $age = $today->diff($birth);
    return $age->y;
}

function daysBetweenDates($start_date, $end_date) {
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $interval = $start->diff($end);
    return $interval->days;
}

// FUNCIONES DE FORMATO
function formatCurrency($amount, $currency = null) {
    if ($currency === null) {
        $currency = defined('CURRENCY') ? CURRENCY : 'PEN';
    }
    
    $symbols = [
        'PEN' => 'S/ ',
        'USD' => '$',
        'EUR' => '€'
    ];
    
    $symbol = $symbols[$currency] ?? '';
    
    return $symbol . number_format($amount, 2);
}

function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    $text = substr($text, 0, $length);
    $text = substr($text, 0, strrpos($text, ' '));
    return $text . $suffix;
}

// FUNCIONES DE SISTEMA
function generateMemberCode($pdo) {
    $prefix = 'MEM';
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(member_code, 4) AS UNSIGNED)) as max_num 
                         FROM members WHERE member_code LIKE '$prefix%'");
    $result = $stmt->fetch();
    $next_num = ($result['max_num'] ?? 0) + 1;
    return $prefix . str_pad($next_num, 4, '0', STR_PAD_LEFT);
}

function generateInvoiceNumber($pdo) {
    $prefix = defined('INVOICE_PREFIX') ? INVOICE_PREFIX : 'FAC-';
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(transaction_code, " . (strlen($prefix) + 1) . ") AS UNSIGNED)) as max_num 
                         FROM payments WHERE transaction_code LIKE '$prefix%'");
    $result = $stmt->fetch();
    $next_num = ($result['max_num'] ?? 0) + 1;
    return $prefix . str_pad($next_num, 6, '0', STR_PAD_LEFT);
}

function addNotification($pdo, $user_id, $title, $message, $type = 'info', $link = null) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, link) 
                          VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$user_id, $title, $message, $type, $link]);
}

function logActivity($pdo, $user_id, $action, $details = null) {
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent) 
                          VALUES (?, ?, ?, ?, ?)");
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    return $stmt->execute([$user_id, $action, $details, $ip, $user_agent]);
}

// FUNCIONES DE VALIDACIÓN DE NEGOCIO
function isMembershipActive($membership_end_date) {
    if (empty($membership_end_date)) return false;
    
    $end_date = new DateTime($membership_end_date);
    $today = new DateTime();
    
    return $end_date >= $today;
}

function canCheckIn($member_id, $pdo) {
    // Verificar si ya tiene un check-in activo
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM check_ins 
                          WHERE member_id = ? AND check_out_time IS NULL");
    $stmt->execute([$member_id]);
    $result = $stmt->fetch();
    
    return $result['count'] == 0;
}

function calculateMembershipPrice($membership_type_id, $pdo) {
    $stmt = $pdo->prepare("SELECT price FROM membership_types WHERE id = ?");
    $stmt->execute([$membership_type_id]);
    $result = $stmt->fetch();
    
    return $result['price'] ?? 0;
}

// FUNCIONES DE PAGINACIÓN
function paginate($total_items, $current_page = 1, $items_per_page = null) {
    if ($items_per_page === null) {
        $items_per_page = defined('ITEMS_PER_PAGE') ? ITEMS_PER_PAGE : 25;
    }
    
    $total_pages = ceil($total_items / $items_per_page);
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $items_per_page;
    
    return [
        'current_page' => $current_page,
        'items_per_page' => $items_per_page,
        'total_items' => $total_items,
        'total_pages' => $total_pages,
        'offset' => $offset,
        'has_previous' => $current_page > 1,
        'has_next' => $current_page < $total_pages
    ];
}

function generatePaginationLinks($pagination_data, $base_url) {
    if ($pagination_data['total_pages'] <= 1) {
        return '';
    }
    
    $current = $pagination_data['current_page'];
    $total = $pagination_data['total_pages'];
    
    $links = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Botón anterior
    if ($pagination_data['has_previous']) {
        $links .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current - 1) . '">&laquo; Anterior</a></li>';
    }
    
    // Números de página
    $start = max(1, $current - 2);
    $end = min($total, $current + 2);
    
    if ($start > 1) {
        $links .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=1">1</a></li>';
        if ($start > 2) {
            $links .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i == $current ? ' active' : '';
        $links .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $base_url . '?page=' . $i . '">' . $i . '</a></li>';
    }
    
    if ($end < $total) {
        if ($end < $total - 1) {
            $links .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $links .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . $total . '">' . $total . '</a></li>';
    }
    
    // Botón siguiente
    if ($pagination_data['has_next']) {
        $links .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current + 1) . '">Siguiente &raquo;</a></li>';
    }
    
    $links .= '</ul></nav>';
    
    return $links;
}
?>