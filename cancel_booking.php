<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Bạn chưa đăng nhập']);
    exit();
}

// Kiểm tra method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit();
}

// Lấy dữ liệu JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['booking_id'])) {
    echo json_encode(['success' => false, 'message' => 'Không có mã đặt sân']);
    exit();
}

$booking_id = $input['booking_id'];
$user_id = $_SESSION['user_id'];

try {
    // Kiểm tra booking có tồn tại và thuộc về user không
    $stmt = $pdo->prepare("
        SELECT booking_id, status, booking_date, start_time 
        FROM booking 
        WHERE booking_id = ? AND account_id = ?
    ");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy đặt sân']);
        exit();
    }

    // Kiểm tra trạng thái có thể hủy không - chỉ cho phép hủy khi status = 'pending'
    if ($booking['status'] !== 'pending') {
        echo json_encode(['success' => false, 'message' => 'Chỉ có thể hủy đặt sân đang chờ xác nhận']);
        exit();
    }

    // Kiểm tra thời gian có thể hủy không (ít nhất 1 tiếng trước giờ đặt)
    $booking_datetime = $booking['booking_date'] . ' ' . $booking['start_time'];
    $booking_timestamp = strtotime($booking_datetime);
    $current_timestamp = time();
    $time_diff = $booking_timestamp - $current_timestamp;

    if ($time_diff < 3600) { // 1 giờ = 3600 giây
        echo json_encode(['success' => false, 'message' => 'Chỉ có thể hủy đặt sân trước ít nhất 1 tiếng']);
        exit();
    }

    // Cập nhật trạng thái thành cancelled
    $stmt = $pdo->prepare("
        UPDATE booking 
        SET status = 'cancelled', updated_at = NOW() 
        WHERE booking_id = ? AND account_id = ?
    ");
    $result = $stmt->execute([$booking_id, $user_id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Hủy đặt sân thành công']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi hủy đặt sân']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>
