<?php
session_start();
require_once '../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Thêm đặt sân';

$success = '';
$error = '';

// Xử lý form submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = trim($_POST['customer_name']);
    $court_id = $_POST['court_id'];
    $booking_date = $_POST['booking_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $payment_method = $_POST['payment_method'] ?? 'cod';
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (empty($customer_name) || empty($court_id) || empty($booking_date) || empty($start_time) || empty($end_time)) {
        $error = 'Vui lòng điền đầy đủ thông tin bắt buộc!';
    } elseif ($start_time >= $end_time) {
        $error = 'Thời gian kết thúc phải sau thời gian bắt đầu!';
    } else {
        try {
            // Kiểm tra trùng lịch
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM booking 
                WHERE court_id = ? AND booking_date = ? AND status != 'cancelled'
                AND ((start_time < ? AND end_time > ?) OR (start_time < ? AND end_time > ?) OR (start_time >= ? AND end_time <= ?))
            ");
            $stmt->execute([$court_id, $booking_date, $end_time, $start_time, $start_time, $start_time, $end_time, $end_time, $start_time, $end_time]);
            $conflict = $stmt->fetchColumn();
            
            if ($conflict > 0) {
                $error = 'Thời gian này đã có người đặt sân!';
            } else {
                // Lấy giá sân theo khung giờ
                $stmt = $pdo->prepare("
                    SELECT price_per_hour 
                    FROM court_time_price 
                    WHERE court_id = ? 
                    AND start_time <= ? 
                    AND end_time >= ? 
                    ORDER BY start_time 
                    LIMIT 1
                ");
                $stmt->execute([$court_id, $start_time, $end_time]);
                $price_per_hour = $stmt->fetchColumn();
                
                // Nếu không tìm thấy giá theo khung giờ, sử dụng giá mặc định
                if (!$price_per_hour) {
                    $price_per_hour = 60000; // Giá mặc định
                }
                
                // Tính thời gian và tổng tiền
                $start_timestamp = strtotime($start_time);
                $end_timestamp = strtotime($end_time);
                $duration_hours = ($end_timestamp - $start_timestamp) / 3600;
                $total_price = $price_per_hour * $duration_hours;
                
                // Tạo tài khoản khách vãng lai đơn giản
                $username = 'guest_' . preg_replace('/[^a-zA-Z0-9]/', '', $customer_name) . '_' . time();
                $phone = ''; // Không yêu cầu số điện thoại
                
                $stmt = $pdo->prepare("
                    INSERT INTO account (username, phone, full_name, role_id, created_at) 
                    VALUES (?, ?, ?, (SELECT role_id FROM role WHERE role_name = 'customer' LIMIT 1), NOW())
                ");
                $stmt->execute([$username, $phone, $customer_name]);
                $account_id = $pdo->lastInsertId();
                
                // Thêm booking
                $admin_id = $_SESSION['user_id'];
                $current_time = date('Y-m-d H:i:s');
                
                $stmt = $pdo->prepare("
                    INSERT INTO booking (account_id, court_id, booking_date, start_time, end_time, total_price, status, payment_method, notes, created_at, confirmed_by, confirmed_at) 
                    VALUES (?, ?, ?, ?, ?, ?, 'confirmed', ?, ?, NOW(), ?, ?)
                ");
                
                if ($stmt->execute([$account_id, $court_id, $booking_date, $start_time, $end_time, $total_price, $payment_method, $notes, $admin_id, $current_time])) {
                    $success = 'Đã thêm đặt sân thành công cho ' . htmlspecialchars($customer_name) . '! Mã đặt sân: #' . $pdo->lastInsertId();
                    // Reset form
                    $_POST = [];
                } else {
                    $error = 'Có lỗi xảy ra khi thêm đặt sân!';
                }
            }
        } catch (Exception $e) {
            $error = 'Có lỗi xảy ra: ' . $e->getMessage();
        }
    }
}

// Lấy danh sách sân với giá cơ bản
$stmt = $pdo->query("
    SELECT c.court_id, c.court_name, 
           COALESCE(MIN(ctp.price_per_hour), 60000) as min_price
    FROM court c 
    LEFT JOIN court_time_price ctp ON c.court_id = ctp.court_id 
    WHERE c.status = 'available' 
    GROUP BY c.court_id, c.court_name 
    ORDER BY c.court_name
");
$courts = $stmt->fetchAll();

ob_start();
?>

<?php if ($success): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        <?php echo $success; ?>
        <div class="mt-2">
            <a href="bookings.php" class="text-green-800 underline">← Quay lại danh sách đặt sân</a>
        </div>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-lg shadow-sm">
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800">Thêm đặt sân nhanh</h2>
            <a href="bookings.php" class="text-blue-600 hover:text-blue-800">
                <i class="fas fa-arrow-left"></i> Quay lại danh sách
            </a>
        </div>
    </div>
    
    <div class="p-6">
        <form method="POST" class="space-y-6">
            <!-- Thông tin cơ bản -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tên người đặt *</label>
                    <input type="text" name="customer_name" value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>" 
                           required placeholder="Ví dụ: Anh A" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-lg">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Chọn sân *</label>
                    <select name="court_id" required 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-lg"
                            onchange="updatePrice()">
                        <option value="">-- Chọn sân --</option>
                        <?php foreach($courts as $court): ?>
                            <option value="<?php echo $court['court_id']; ?>" 
                                    data-price="<?php echo $court['min_price']; ?>"
                                    <?php echo (isset($_POST['court_id']) && $_POST['court_id'] == $court['court_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($court['court_name']); ?> 
                                (từ <?php echo number_format($court['min_price']); ?> VNĐ/giờ)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Ngày đặt *</label>
                    <input type="date" name="booking_date" value="<?php echo $_POST['booking_date'] ?? date('Y-m-d'); ?>" 
                           required min="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-lg"
                           onchange="calculateTotal()">
                </div>
            </div>
            
            <!-- Thời gian chơi -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Giờ bắt đầu *</label>
                    <select name="start_time" required 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-lg"
                            onchange="calculateTotal()">
                        <option value="">-- Chọn giờ bắt đầu --</option>
                        <?php for($h = 5; $h <= 22; $h++): ?>
                            <option value="<?php echo sprintf('%02d:00', $h); ?>" 
                                    <?php echo (isset($_POST['start_time']) && $_POST['start_time'] == sprintf('%02d:00', $h)) ? 'selected' : ''; ?>>
                                <?php echo sprintf('%02d:00', $h); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Giờ kết thúc *</label>
                    <select name="end_time" required 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-lg"
                            onchange="calculateTotal()">
                        <option value="">-- Chọn giờ kết thúc --</option>
                        <?php for($h = 5; $h <= 22; $h++): ?>
                            <option value="<?php echo sprintf('%02d:00', $h); ?>" 
                                    <?php echo (isset($_POST['end_time']) && $_POST['end_time'] == sprintf('%02d:00', $h)) ? 'selected' : ''; ?>>
                                <?php echo sprintf('%02d:00', $h); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            
            <!-- Hiển thị tổng tiền -->
            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                <div class="flex justify-between items-center text-lg">
                    <span class="text-gray-700 font-medium">Thời gian:</span>
                    <span id="duration" class="font-bold text-blue-700">-- giờ</span>
                </div>
                <div class="flex justify-between items-center mt-2 text-xl">
                    <span class="text-gray-700 font-medium">Tổng tiền:</span>
                    <span id="total_price" class="text-2xl font-bold text-green-600">0 VNĐ</span>
                </div>
            </div>
            
            <!-- Thông tin bổ sung (ẩn mặc định) -->
            <div class="border-t pt-4">
                <button type="button" onclick="toggleAdvanced()" class="text-blue-600 hover:text-blue-800 text-sm">
                    <i class="fas fa-cog"></i> Tùy chọn nâng cao
                </button>
                
                <div id="advanced_options" class="hidden mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phương thức thanh toán</label>
                        <select name="payment_method" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="cod" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cod') ? 'selected' : 'selected'; ?>>Tiền mặt</option>
                            <option value="transfer" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'transfer') ? 'selected' : ''; ?>>Chuyển khoản</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Ghi chú</label>
                        <input type="text" name="notes" value="<?php echo htmlspecialchars($_POST['notes'] ?? ''); ?>"
                               placeholder="Ghi chú thêm..."
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end space-x-4 pt-6 border-t">
                <a href="bookings.php" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition">
                    Hủy
                </a>
                <button type="submit" class="px-6 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition">
                    <i class="fas fa-plus"></i> Thêm đặt sân
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function calculateTotal() {
    const courtSelect = document.querySelector('select[name="court_id"]');
    const startTime = document.querySelector('input[name="start_time"]').value;
    const endTime = document.querySelector('input[name="end_time"]').value;
    
    if (courtSelect.value && startTime && endTime) {
        const pricePerHour = parseFloat(courtSelect.selectedOptions[0].dataset.price || 0);
        
        const start = new Date('2000-01-01 ' + startTime);
        const end = new Date('2000-01-01 ' + endTime);
        
        if (end > start) {
            const diffHours = (end - start) / (1000 * 60 * 60);
            const totalPrice = pricePerHour * diffHours;
            
            document.getElementById('duration').textContent = diffHours + ' giờ';
            document.getElementById('total_price').textContent = totalPrice.toLocaleString('vi-VN') + ' VNĐ';
        } else {
            document.getElementById('duration').textContent = '-- giờ';
            document.getElementById('total_price').textContent = '0 VNĐ';
        }
    }
}

function updatePrice() {
    calculateTotal();
}

function toggleAdvanced() {
    const advancedOptions = document.getElementById('advanced_options');
    if (advancedOptions.classList.contains('hidden')) {
        advancedOptions.classList.remove('hidden');
    } else {
        advancedOptions.classList.add('hidden');
    }
}

// Auto calculate when page loads
document.addEventListener('DOMContentLoaded', function() {
    calculateTotal();
});
</script>

<?php
$content = ob_get_clean();
include 'template.php';
?>
