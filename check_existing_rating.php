<?php
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['court_id'])) {
    $court_id = (int)$_POST['court_id'];
    $user_id = $_SESSION['user_id'];
    
    try {
        // Kiểm tra đánh giá trong 30 ngày qua
        $stmt = $pdo->prepare("
            SELECT feedback_id, rating, comment, created_at,
                   DATEDIFF(NOW(), created_at) as days_ago
            FROM feedback 
            WHERE account_id = ? AND court_id = ? 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$user_id, $court_id]);
        $existing_rating = $stmt->fetch();
        
        $response = [
            'has_recent_rating' => !empty($existing_rating),
            'existing_rating' => $existing_rating ?: null
        ];
        
        header('Content-Type: application/json');
        echo json_encode($response);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
}
?>
