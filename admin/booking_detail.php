<?php
session_start();
require_once '../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 1)) {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Chi tiết đặt sân';

$success = '';
$error = '';

// Kiểm tra ID đặt sân
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: bookings.php');
    exit();
}

$booking_id = $_GET['id'];

// Xử lý cập nhật trạng thái
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $admin_id = $_SESSION['user_id'];
    $current_time = date('Y-m-d H:i:s');
    
    if ($action == 'confirm') {
        $stmt = $pdo->prepare("UPDATE booking SET status = 'confirmed', updated_at = NOW(), confirmed_by = ?, confirmed_at = ? WHERE booking_id = ?");
        if ($stmt->execute([$admin_id, $current_time, $booking_id])) {
            $success = 'Đã xác nhận đặt sân thành công!';
        } else {
            $error = 'Có lỗi xảy ra!';
        }
    } elseif ($action == 'cancel') {
        $stmt = $pdo->prepare("UPDATE booking SET status = 'cancelled', updated_at = NOW(), cancelled_by = ?, cancelled_at = ? WHERE booking_id = ?");
        if ($stmt->execute([$admin_id, $current_time, $booking_id])) {
            $success = 'Đã hủy đặt sân thành công!';
        } else {
            $error = 'Có lỗi xảy ra!';
        }
    } elseif ($action == 'complete') {
        $stmt = $pdo->prepare("UPDATE booking SET status = 'completed', updated_at = NOW(), completed_by = ?, completed_at = ? WHERE booking_id = ?");
        if ($stmt->execute([$admin_id, $current_time, $booking_id])) {
            $success = 'Đã hoàn thành đặt sân!';
        } else {
            $error = 'Có lỗi xảy ra!';
        }
    } elseif ($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM booking WHERE booking_id = ?");
        if ($stmt->execute([$booking_id])) {
            header('Location: bookings.php?message=Đã xóa đặt sân thành công!');
            exit();
        } else {
            $error = 'Có lỗi xảy ra khi xóa!';
        }
    }
}

// Lấy thông tin chi tiết đặt sân - bao gồm thông tin thanh toán và admin tracking
$stmt = $pdo->prepare("
    SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, 
           b.total_price, b.status, b.payment_method, b.created_at, b.updated_at,
           b.payment_transaction_id, b.payment_bank_code, b.payment_date,
           b.confirmed_by, b.confirmed_at, b.cancelled_by, b.cancelled_at, 
           b.completed_by, b.completed_at,
           c.court_name, 
           a.username, a.email,
           admin_confirmed.username as confirmed_by_name,
           admin_cancelled.username as cancelled_by_name,
           admin_completed.username as completed_by_name
    FROM booking b 
    JOIN court c ON b.court_id = c.court_id 
    JOIN account a ON b.account_id = a.account_id
    LEFT JOIN account admin_confirmed ON b.confirmed_by = admin_confirmed.account_id
    LEFT JOIN account admin_cancelled ON b.cancelled_by = admin_cancelled.account_id
    LEFT JOIN account admin_completed ON b.completed_by = admin_completed.account_id
    WHERE b.booking_id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: bookings.php');
    exit();
}

ob_start();
?>

<?php if ($success): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-lg shadow-sm">
    <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
        <h2 class="text-xl font-semibold text-gray-800">Chi tiết đặt sân #<?php echo $booking['booking_id']; ?></h2>
        <a href="bookings.php" class="text-blue-600 hover:text-blue-800">
            <i class="fas fa-arrow-left"></i> Quay lại danh sách
        </a>
    </div>
    
    <div class="p-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Thông tin khách hàng -->
            <div class="bg-gray-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-800 mb-4">
                    <i class="fas fa-user text-blue-500"></i> Thông tin khách hàng
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Tên đăng nhập:</span>
                        <span class="font-medium"><?php echo htmlspecialchars($booking['username']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Email:</span>
                        <span class="font-medium"><?php echo htmlspecialchars($booking['email']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Thông tin sân -->
            <div class="bg-gray-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-800 mb-4">
                    <i class="fas fa-table-tennis text-green-500"></i> Thông tin sân
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Tên sân:</span>
                        <span class="font-medium"><?php echo htmlspecialchars($booking['court_name']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Thông tin đặt sân -->
            <div class="bg-gray-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-800 mb-4">
                    <i class="fas fa-calendar text-purple-500"></i> Thông tin đặt sân
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Ngày đặt:</span>
                        <span class="font-medium"><?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Thời gian:</span>
                        <span class="font-medium"><?php echo $booking['start_time'] . ' - ' . $booking['end_time']; ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Tổng tiền:</span>
                        <span class="font-medium text-green-600"><?php echo number_format($booking['total_price']); ?> VNĐ</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Phương thức thanh toán:</span>
                        <span class="font-medium">
                            <?php 
                            $payment_methods = [
                                'cod' => 'Tiền mặt',
                                'momo' => 'MoMo',
                                'vnpay' => 'VNPay'
                            ];
                            echo $payment_methods[$booking['payment_method']] ?? 'Không xác định';
                            ?>
                        </span>
                    </div>
                    
                    <?php if ($booking['payment_method'] == 'vnpay' && $booking['payment_transaction_id']): ?>
                    <div class="border-t pt-3 mt-3">
                        <h4 class="text-sm font-medium text-gray-700 mb-2">Thông tin thanh toán VNPay:</h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Mã giao dịch:</span>
                                <span class="font-mono text-blue-600"><?php echo htmlspecialchars($booking['payment_transaction_id']); ?></span>
                            </div>
                            <?php if ($booking['payment_bank_code']): ?>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Ngân hàng:</span>
                                <span class="font-medium"><?php echo htmlspecialchars($booking['payment_bank_code']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($booking['payment_date']): ?>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Thời gian thanh toán:</span>
                                <span class="font-medium"><?php echo date('d/m/Y H:i:s', strtotime($booking['payment_date'])); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Trạng thái thanh toán:</span>
                                <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Đã thanh toán</span>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Trạng thái và thời gian -->
            <div class="bg-gray-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-800 mb-4">
                    <i class="fas fa-info-circle text-orange-500"></i> Trạng thái
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Trạng thái hiện tại:</span>
                        <span>
                            <?php
                            $status = $booking['status'];
                            $map = [
                                'confirmed' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'label' => 'Đã xác nhận'],
                                'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-800', 'label' => 'Chờ xác nhận'],
                                'cancelled' => ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'label' => 'Đã hủy'],
                                'completed' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => 'Hoàn thành'],
                            ];
                            $cls = $map[$status] ?? $map['pending'];
                            ?>
                            <span class="px-3 py-1 text-sm font-medium <?php echo $cls['bg'] . ' ' . $cls['text']; ?> rounded-full">
                                <?php echo $cls['label']; ?>
                            </span>
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Thời gian đặt:</span>
                        <span class="font-medium"><?php echo date('d/m/Y H:i:s', strtotime($booking['created_at'])); ?></span>
                    </div>
                    <?php if ($booking['updated_at'] && $booking['updated_at'] != $booking['created_at']): ?>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Cập nhật lần cuối:</span>
                        <span class="font-medium"><?php echo date('d/m/Y H:i:s', strtotime($booking['updated_at'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Lịch sử Admin Actions -->
            <?php if ($booking['confirmed_by'] || $booking['cancelled_by'] || $booking['completed_by']): ?>
            <div class="bg-blue-50 rounded-lg p-4 lg:col-span-2">
                <h3 class="text-lg font-medium text-gray-800 mb-4">
                    <i class="fas fa-history text-blue-500"></i> Lịch sử thao tác admin
                </h3>
                <div class="space-y-3">
                    <?php if ($booking['confirmed_by'] && $booking['confirmed_at']): ?>
                    <div class="flex justify-between items-center p-3 bg-green-50 rounded border-l-4 border-green-400">
                        <div>
                            <span class="text-sm text-gray-600">Xác nhận bởi:</span>
                            <span class="font-medium text-green-700"><?php echo htmlspecialchars($booking['confirmed_by_name']); ?></span>
                        </div>
                        <span class="text-sm text-gray-500"><?php echo date('d/m/Y H:i:s', strtotime($booking['confirmed_at'])); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($booking['cancelled_by'] && $booking['cancelled_at']): ?>
                    <div class="flex justify-between items-center p-3 bg-red-50 rounded border-l-4 border-red-400">
                        <div>
                            <span class="text-sm text-gray-600">Hủy bởi:</span>
                            <span class="font-medium text-red-700"><?php echo htmlspecialchars($booking['cancelled_by_name']); ?></span>
                        </div>
                        <span class="text-sm text-gray-500"><?php echo date('d/m/Y H:i:s', strtotime($booking['cancelled_at'])); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($booking['completed_by'] && $booking['completed_at']): ?>
                    <div class="flex justify-between items-center p-3 bg-blue-50 rounded border-l-4 border-blue-400">
                        <div>
                            <span class="text-sm text-gray-600">Hoàn thành bởi:</span>
                            <span class="font-medium text-blue-700"><?php echo htmlspecialchars($booking['completed_by_name']); ?></span>
                        </div>
                        <span class="text-sm text-gray-500"><?php echo date('d/m/Y H:i:s', strtotime($booking['completed_at'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Thao tác -->
        <div class="mt-8 pt-6 border-t border-gray-200">
            <h3 class="text-lg font-medium text-gray-800 mb-4">
                <i class="fas fa-cogs text-gray-500"></i> Thao tác
            </h3>
            <div class="flex flex-wrap gap-3">
                <?php if($booking['status'] == 'pending'): ?>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="confirm">
                        <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition" onclick="return confirm('Xác nhận đặt sân này?')">
                            <i class="fas fa-check"></i> Xác nhận đặt sân
                        </button>
                    </form>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600 transition" onclick="return confirm('Hủy đặt sân này?')">
                            <i class="fas fa-times"></i> Hủy đặt sân
                        </button>
                    </form>
                <?php elseif($booking['status'] == 'confirmed'): ?>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="complete">
                        <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 transition" onclick="return confirm('Hoàn thành đặt sân này?')">
                            <i class="fas fa-check-double"></i> Hoàn thành
                        </button>
                    </form>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600 transition" onclick="return confirm('Hủy đặt sân này?')">
                            <i class="fas fa-times"></i> Hủy đặt sân
                        </button>
                    </form>
                <?php endif; ?>
                
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition" onclick="return confirm('Bạn có chắc chắn muốn xóa đặt sân này? Hành động này không thể hoàn tác!')">
                        <i class="fas fa-trash"></i> Xóa đặt sân
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'template.php';
?>
