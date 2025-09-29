<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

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
    <title>Lịch sử đặt sân - HP Badminton</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h1 class="text-center mb-4">📋 Lịch Sử Đặt Sân</h1>
                <div class="text-center mb-4">
                    <span class="badge bg-primary fs-6"><?php echo count($bookings); ?> đặt sân</span>
                </div>
            </div>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card text-center">
                        <div class="card-body p-5">
                            <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                            <h4>Không có đặt sân nào</h4>
                            <p class="text-muted">Bạn chưa có lịch sử đặt sân nào.</p>
                            <a href="index.php" class="btn btn-primary">Đặt sân ngay</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($bookings as $booking): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header bg-primary text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">🏸 <?php echo htmlspecialchars($booking['court_name']); ?></h5>
                                    <span class="badge 
                                        <?php 
                                        switch($booking['status']) {
                                            case 'confirmed': echo 'bg-success'; break;
                                            case 'pending': echo 'bg-warning'; break;
                                            case 'completed': echo 'bg-info'; break;
                                            case 'cancelled': echo 'bg-danger'; break;
                                            default: echo 'bg-secondary';
                                        }
                                        ?>">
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
                                <small>Mã đặt sân: #<?php echo $booking['booking_id']; ?></small>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-6">
                                        <strong>📅 Ngày đặt:</strong><br>
                                        <?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?>
                                    </div>
                                    <div class="col-6">
                                        <strong>⏰ Thời gian:</strong><br>
                                        <?php echo $booking['start_time']; ?> - <?php echo $booking['end_time']; ?>
                                    </div>
                                    <div class="col-6">
                                        <strong>💰 Tổng tiền:</strong><br>
                                        <span class="text-success fw-bold"><?php echo number_format($booking['total_price'], 0, ',', '.'); ?>đ</span>
                                    </div>
                                    <div class="col-6">
                                        <strong>💳 Thanh toán:</strong><br>
                                        <?php 
                                        $paymentLabels = [
                                            'cod' => '💵 Tiền mặt',
                                            'momo' => '📱 MoMo',
                                            'vnpay' => '💳 VNPay'
                                        ];
                                        echo $paymentLabels[$booking['payment_method']] ?? strtoupper($booking['payment_method']);
                                        ?>
                                    </div>
                                    <div class="col-12">
                                        <strong>🕒 Thời gian đặt:</strong><br>
                                        <?php echo date('d/m/Y H:i:s', strtotime($booking['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                            <?php if ($booking['status'] === 'pending' || $booking['status'] === 'confirmed'): ?>
                            <div class="card-footer">
                                <div class="d-flex gap-2">
                                    <button class="btn btn-danger btn-sm" onclick="cancelBooking(<?php echo $booking['booking_id']; ?>)">
                                        <i class="fas fa-times"></i> Hủy đặt sân
                                    </button>
                                    <button class="btn btn-info btn-sm" onclick="viewDetails(<?php echo $booking['booking_id']; ?>)">
                                        <i class="fas fa-eye"></i> Chi tiết
                                    </button>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/home.js"></script>
    <script>
        function cancelBooking(bookingId) {
            if (confirm('⚠️ Bạn có chắc chắn muốn hủy đặt sân này không?')) {
                fetch('cancel_booking.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ booking_id: bookingId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('✅ Hủy đặt sân thành công!');
                        location.reload();
                    } else {
                        alert('❌ Lỗi: ' + (data.message || 'Không thể hủy đặt sân!'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('❌ Có lỗi xảy ra!');
                });
            }
        }

        function viewDetails(bookingId) {
            alert('👁️ Xem chi tiết đặt sân #' + bookingId);
        }
    </script>
</body>
</html>