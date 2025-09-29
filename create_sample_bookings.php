<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    die('Vui lòng đăng nhập trước');
}

echo "<h2>Tạo dữ liệu mẫu cho đặt sân</h2>";

try {
    // Kiểm tra xem đã có sân chưa
    $courtCheck = $pdo->query("SELECT COUNT(*) as count FROM court");
    $courtCount = $courtCheck->fetch()['count'];
    
    if ($courtCount == 0) {
        echo "<p>Tạo dữ liệu sân mẫu...</p>";
        $courts = [
            ['Sân 1', 80000],
            ['Sân 2', 85000],
            ['Sân VIP', 100000],
            ['Sân thường', 75000]
        ];
        
        foreach ($courts as $court) {
            $stmt = $pdo->prepare("INSERT INTO court (court_name, hourly_rate, status) VALUES (?, ?, 'available')");
            $stmt->execute([$court[0], $court[1]]);
        }
        echo "<p>Đã tạo " . count($courts) . " sân!</p>";
    }
    
    // Lấy court_id đầu tiên
    $courtQuery = $pdo->query("SELECT court_id FROM court LIMIT 1");
    $court = $courtQuery->fetch();
    
    if ($court) {
        echo "<p>Tạo đặt sân mẫu...</p>";
        
        $bookings = [
            ['2025-09-25', '08:00:00', '09:00:00', 80000, 'confirmed', 'cod'],
            ['2025-09-26', '14:00:00', '15:00:00', 80000, 'pending', 'vnpay'],
            ['2025-09-24', '19:00:00', '20:00:00', 80000, 'completed', 'momo'],
            ['2025-09-23', '10:00:00', '11:00:00', 80000, 'cancelled', 'cod']
        ];
        
        foreach ($bookings as $booking) {
            $stmt = $pdo->prepare("
                INSERT INTO booking 
                (account_id, court_id, booking_date, start_time, end_time, total_price, status, payment_method) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $court['court_id'],
                $booking[0],
                $booking[1],
                $booking[2],
                $booking[3],
                $booking[4],
                $booking[5]
            ]);
        }
        echo "<p>Đã tạo " . count($bookings) . " đặt sân mẫu!</p>";
        
        // Kiểm tra lại số lượng
        $countCheck = $pdo->prepare("SELECT COUNT(*) as count FROM booking WHERE account_id = ?");
        $countCheck->execute([$_SESSION['user_id']]);
        $count = $countCheck->fetch()['count'];
        
        echo "<p>Tổng số đặt sân của bạn: " . $count . "</p>";
        
    } else {
        echo "<p>Không thể tạo đặt sân - không có sân nào!</p>";
    }
    
} catch (Exception $e) {
    echo "<p>Lỗi: " . $e->getMessage() . "</p>";
}
?>

<hr>
<a href="my_bookings.php" class="btn btn-primary">Xem lịch sử đặt sân</a>
<a href="index.php" class="btn btn-secondary">Về trang chủ</a>

<style>
.btn { padding: 10px 15px; margin: 5px; text-decoration: none; border-radius: 5px; display: inline-block; }
.btn-primary { background: #007bff; color: white; }
.btn-secondary { background: #6c757d; color: white; }
</style>