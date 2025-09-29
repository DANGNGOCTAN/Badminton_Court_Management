<?php
session_start();
require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Lấy danh sách đặt sân của người dùng
$stmt = $pdo->prepare("
    SELECT b.*, c.court_name 
    FROM booking b 
    JOIN court c ON b.court_id = c.court_id 
    WHERE b.account_id = ? 
    ORDER BY b.booking_date DESC, b.start_time DESC
");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Bookings - HP Badminton</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .booking-card { 
            border: 1px solid #ddd; 
            margin: 10px 0; 
            padding: 20px; 
            border-radius: 8px;
            background: #f9f9f9;
        }
        .status { 
            padding: 5px 10px; 
            border-radius: 15px; 
            font-size: 12px; 
            font-weight: bold;
        }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #cce7ff; color: #004085; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .debug { background: #f0f0f0; padding: 10px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🏸 Test Lịch Sử Đặt Sân</h1>
    
    <div class="debug">
        <h3>Debug Info:</h3>
        <p>User ID: <?php echo $_SESSION['user_id']; ?></p>
        <p>Number of bookings: <?php echo count($bookings); ?></p>
    </div>

    <div id="bookings-container">
        <?php if (empty($bookings)): ?>
            <div class="booking-card">
                <h3>❌ Không có đặt sân nào</h3>
                <p>Bạn chưa có lịch sử đặt sân.</p>
                <a href="create_sample_bookings.php">Tạo dữ liệu mẫu</a>
            </div>
        <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
                <div class="booking-card">
                    <h3>🏸 <?php echo htmlspecialchars($booking['court_name']); ?></h3>
                    <p><strong>Mã đặt sân:</strong> #<?php echo $booking['booking_id']; ?></p>
                    <p><strong>Ngày:</strong> <?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?></p>
                    <p><strong>Thời gian:</strong> <?php echo $booking['start_time']; ?> - <?php echo $booking['end_time']; ?></p>
                    <p><strong>Tổng tiền:</strong> <?php echo number_format($booking['total_price'], 0, ',', '.'); ?>đ</p>
                    <p><strong>Thanh toán:</strong> <?php echo strtoupper($booking['payment_method']); ?></p>
                    <span class="status status-<?php echo $booking['status']; ?>">
                        <?php 
                        $statusLabels = [
                            'pending' => 'Chờ xác nhận',
                            'confirmed' => 'Đã xác nhận', 
                            'completed' => 'Hoàn thành',
                            'cancelled' => 'Đã hủy'
                        ];
                        echo $statusLabels[$booking['status']] ?? $booking['status'];
                        ?>
                    </span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <hr>
    <p><a href="my_bookings.php">← Quay lại trang chính</a></p>
    <p><a href="create_sample_bookings.php">Tạo dữ liệu mẫu</a></p>

    <script>
        // Test JavaScript data
        const bookingsData = <?php echo json_encode($bookings, JSON_UNESCAPED_UNICODE); ?>;
        console.log('PHP Bookings Data:', bookingsData);
        console.log('Data type:', typeof bookingsData);
        console.log('Is array:', Array.isArray(bookingsData));
    </script>
</body>
</html>