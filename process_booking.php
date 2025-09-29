<?php
session_start();
require_once 'config/database.php';

// Kiểm tra xem user đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=index.php');
    exit();
}

// Kiểm tra method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// Lấy dữ liệu từ form
$account_id = $_SESSION['user_id'];
$court_id = $_POST['court_id'] ?? '';
$booking_date = $_POST['booking_date'] ?? '';
$start_time = $_POST['start_time'] ?? '';
$end_time = $_POST['end_time'] ?? '';
$notes = $_POST['notes'] ?? '';
$payment_method = $_POST['payment_method'] ?? 'cod';

// Validation
$errors = [];

if (empty($court_id)) {
    $errors[] = 'Vui lòng chọn sân';
}

if (empty($booking_date)) {
    $errors[] = 'Vui lòng chọn ngày đặt sân';
}

if (empty($start_time)) {
    $errors[] = 'Vui lòng chọn giờ bắt đầu';
}

if (empty($end_time)) {
    $errors[] = 'Vui lòng chọn giờ kết thúc';
}

// Kiểm tra thời gian hợp lệ
if (!empty($start_time) && !empty($end_time)) {
    $start = new DateTime($start_time);
    $end = new DateTime($end_time);
    
    if ($end <= $start) {
        $errors[] = 'Giờ kết thúc phải sau giờ bắt đầu';
    }
    
    // Kiểm tra thời gian trong giờ mở cửa (5h-22h)
    $openTime = new DateTime('05:00');
    $closeTime = new DateTime('22:00');
    
    if ($start < $openTime || $end > $closeTime) {
        $errors[] = 'Thời gian đặt sân phải trong giờ mở cửa (5h-22h)';
    }
}

// Kiểm tra ngày đặt sân không được trong quá khứ
if ($booking_date < date('Y-m-d')) {
    $errors[] = 'Không thể đặt sân trong quá khứ';
}

// Nếu có lỗi, redirect về trang chủ với thông báo
if (!empty($errors)) {
    $_SESSION['booking_errors'] = $errors;
    header('Location: index.php#booking-section');
    exit();
}

try {
    // Lấy thông tin sân
    $stmt = $pdo->prepare("SELECT court_name FROM court WHERE court_id = ? AND status = 'available'");
    $stmt->execute([$court_id]);
    $court = $stmt->fetch();
    
    if (!$court) {
        throw new Exception('Sân không tồn tại hoặc đang bảo trì');
    }
    
    // Tính tổng tiền dựa trên bảng court_time_price theo từng giờ
    $start = new DateTime($start_time);
    $end = new DateTime($end_time);
    $total_price = 0;
    $cursor = clone $start;
    while ($cursor < $end) {
        $hourStr = $cursor->format('H:i:00');
        $stmtPrice = $pdo->prepare("SELECT price_per_hour FROM court_time_price WHERE court_id = ? AND start_time <= ? AND end_time > ? LIMIT 1");
        $stmtPrice->execute([$court_id, $hourStr, $hourStr]);
        $priceRow = $stmtPrice->fetch();
        if ($priceRow && isset($priceRow['price_per_hour'])) {
            $total_price += (float)$priceRow['price_per_hour'];
        }
        // tăng 1 giờ
        $cursor->modify('+1 hour');
    }
    
    // Kiểm tra xem sân đã được đặt trong thời gian này chưa
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM booking 
        WHERE court_id = ? AND booking_date = ? 
        AND status IN ('pending', 'confirmed')
        AND (
            (start_time <= ? AND end_time > ?) OR
            (start_time < ? AND end_time >= ?) OR
            (start_time >= ? AND end_time <= ?)
        )
    ");
    $stmt->execute([$court_id, $booking_date, $start_time, $start_time, $end_time, $end_time, $start_time, $end_time]);
    $conflicting_bookings = $stmt->fetchColumn();
    
    if ($conflicting_bookings > 0) {
        throw new Exception('Sân đã được đặt trong thời gian này. Vui lòng chọn thời gian khác.');
    }
    
    // Thêm booking vào database
    $stmt = $pdo->prepare("
        INSERT INTO booking (account_id, court_id, booking_date, start_time, end_time, total_price, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->execute([
        $account_id,
        $court_id,
        $booking_date,
        $start_time,
        $end_time,
        $total_price
    ]);
    
    $booking_id = $pdo->lastInsertId();
    
    // Nếu chọn VNPay, chuyển hướng sang tạo giao dịch VNPay
    if ($payment_method === 'vnpay') {
        // Lưu thông tin thanh toán vào session
        $_SESSION['pending_payment'] = [
            'booking_id' => (int)$booking_id,
            'court_name' => $court['court_name'],
            'booking_date' => $booking_date,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'total_price' => (int)$total_price,
        ];
        
        // Lưu thông tin user vào session một lần nữa để đảm bảo
        if (isset($_SESSION['user_id'])) {
            // Lưu thông tin vào database để có thể khôi phục
            require_once 'session_bridge.php';
            save_session_data();
            
            error_log("Đã lưu session trước khi chuyển đến VNPay: " . json_encode($_SESSION));
        }
        
        header('Location: vnpay_create.php');
        exit();
    }

    // Mặc định: thanh toán tại sân
    $_SESSION['booking_success'] = [
        'message' => 'Đặt sân thành công!',
        'booking_id' => $booking_id,
        'court_name' => $court['court_name'],
        'booking_date' => $booking_date,
        'start_time' => $start_time,
        'end_time' => $end_time,
        'total_price' => $total_price,
        'payment_method' => 'cod',
        'show_popup' => true
    ];
    
    // Kiểm tra xem yêu cầu có phải là AJAX không
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    
    if ($isAjax) {
        // Trả về phản hồi JSON cho AJAX
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Đặt sân thành công! Đặt sân của bạn đang chờ admin xác nhận.',
            'booking_id' => $booking_id,
            'court_name' => $court['court_name'],
            'booking_date' => $booking_date,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'total_price' => $total_price,
            'payment_method' => 'cod'
        ]);
        exit();
    } else {
        // Chuyển hướng như bình thường nếu không phải AJAX
        header('Location: index.php#booking-section');
        exit();
    }
    
} catch (Exception $e) {
    $_SESSION['booking_errors'] = [$e->getMessage()];
    header('Location: index.php#booking-section');
    exit();
}
?>
