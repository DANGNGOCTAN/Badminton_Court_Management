<?php
// Cấu hình session giống các trang khác
ini_set('session.cookie_lifetime', 86400); // 1 ngày
ini_set('session.gc_maxlifetime', 86400);  // 1 ngày 
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);

// Khởi tạo session sau khi đã cấu hình
session_start();

header('Content-Type: application/json');

// Lấy thông tin session hiện tại
$current_session = [
    'session_active' => isset($_SESSION['user_id']),
    'session_id' => session_id(),
    'user_id' => $_SESSION['user_id'] ?? null,
    'username' => $_SESSION['username'] ?? null,
    'role' => $_SESSION['role'] ?? null,
    'session_data' => [
        'keys' => array_keys($_SESSION),
        'data' => $_SESSION,
        'cookie_params' => session_get_cookie_params()
    ]
];

// Kiểm tra session storage trong database
$db_sessions = [];
try {
    require_once 'config/database.php';
    
    // Kiểm tra bảng session_data có tồn tại không
    $stmt = $pdo->query("SHOW TABLES LIKE 'session_data'");
    if ($stmt->rowCount() > 0) {
        // Lấy tất cả session đang lưu trong database
        $stmt = $pdo->query("SELECT session_id, session_data, expires FROM session_data WHERE expires > " . time());
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $data = json_decode($row['session_data'], true);
            $db_sessions[$row['session_id']] = [
                'expires' => date('Y-m-d H:i:s', $row['expires']),
                'user_id' => $data['user_id'] ?? null,
                'username' => $data['username'] ?? null
            ];
        }
    }
} catch (Exception $e) {
    $db_sessions['error'] = $e->getMessage();
}

// Kiểm tra booking
$recent_bookings = [];
try {
    if (isset($pdo)) {
        $stmt = $pdo->query("SELECT booking_id, account_id, court_id, booking_date, start_time, end_time, status, payment_method FROM booking ORDER BY booking_id DESC LIMIT 5");
        $recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $recent_bookings['error'] = $e->getMessage();
}

// Tạo response
$response = [
    'current_session' => $current_session,
    'db_sessions' => $db_sessions,
    'recent_bookings' => $recent_bookings,
    'server_info' => [
        'time' => date('Y-m-d H:i:s'),
        'php_version' => PHP_VERSION,
        'session_status' => session_status()
    ]
];

echo json_encode($response, JSON_PRETTY_PRINT);
?>
