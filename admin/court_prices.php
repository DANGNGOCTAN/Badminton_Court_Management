<?php
session_start();
require_once '../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$success = '';
$error = '';

// Kiểm tra ID sân
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: courts.php');
    exit();
}

$courtId = $_GET['id'];

// Lấy thông tin sân
$courtStmt = $pdo->prepare("SELECT * FROM court WHERE court_id = ?");
$courtStmt->execute([$courtId]);
$court = $courtStmt->fetch();

if (!$court) {
    header('Location: courts.php');
    exit();
}

$success = '';
$error = '';

// Xử lý cập nhật giá
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_court') {
        $courtName = trim($_POST['court_name']);
        $location = trim($_POST['location']);
        $status = $_POST['status'];
        
        if (empty($courtName)) {
            $error = 'Tên sân không được để trống!';
        } elseif (empty($location)) {
            $error = 'Địa điểm không được để trống!';
        } else {
            // Kiểm tra trùng tên sân (trừ sân hiện tại)
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM court WHERE court_name = ? AND court_id != ?");
            $checkStmt->execute([$courtName, $courtId]);
            
            if ($checkStmt->fetchColumn() > 0) {
                $error = 'Tên sân đã tồn tại!';
            } else {
                $stmt = $pdo->prepare("UPDATE court SET court_name = ?, location = ?, status = ? WHERE court_id = ?");
                if ($stmt->execute([$courtName, $location, $status, $courtId])) {
                    $success = 'Đã cập nhật thông tin sân thành công!';
                    // Cập nhật lại thông tin sân sau khi update
                    $courtStmt = $pdo->prepare("SELECT * FROM court WHERE court_id = ?");
                    $courtStmt->execute([$courtId]);
                    $court = $courtStmt->fetch();
                } else {
                    $error = 'Có lỗi xảy ra khi cập nhật thông tin sân!';
                }
            }
        }
    } elseif ($_POST['action'] === 'update_price') {
        $priceId = $_POST['price_id'];
        $startTime = $_POST['start_time'];
        $endTime = $_POST['end_time'];
        $price = $_POST['price'];
        
        // Kiểm tra thời gian hợp lệ
        if ($startTime >= $endTime) {
            $error = 'Thời gian bắt đầu phải trước thời gian kết thúc!';
        } else {
            $stmt = $pdo->prepare("UPDATE court_time_price SET start_time = ?, end_time = ?, price_per_hour = ? WHERE court_time_price_id = ?");
            if ($stmt->execute([$startTime, $endTime, $price, $priceId])) {
                $success = 'Đã cập nhật giá thành công!';
            } else {
                $error = 'Có lỗi xảy ra khi cập nhật giá!';
            }
        }
    } elseif ($_POST['action'] === 'add_price') {
        $startTime = $_POST['start_time'];
        $endTime = $_POST['end_time'];
        $price = $_POST['price'];
        
        // Kiểm tra thời gian hợp lệ
        if ($startTime >= $endTime) {
            $error = 'Thời gian bắt đầu phải trước thời gian kết thúc!';
        } else {
            // Kiểm tra xung đột thời gian
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM court_time_price WHERE court_id = ? AND 
                                      ((start_time <= ? AND end_time > ?) OR 
                                       (start_time < ? AND end_time >= ?) OR
                                       (start_time >= ? AND end_time <= ?))");
            $checkStmt->execute([$courtId, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime]);
            
            if ($checkStmt->fetchColumn() > 0) {
                $error = 'Khung giờ bị trùng lặp với một khung giờ khác!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO court_time_price (court_id, start_time, end_time, price_per_hour) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$courtId, $startTime, $endTime, $price])) {
                    $success = 'Đã thêm khung giờ và giá mới thành công!';
                } else {
                    $error = 'Có lỗi xảy ra khi thêm khung giờ và giá!';
                }
            }
        }
    } elseif ($_POST['action'] === 'delete_price') {
        $priceId = $_POST['price_id'];
        
        // Kiểm tra xem có phải là khung giờ duy nhất không
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM court_time_price WHERE court_id = ?");
        $countStmt->execute([$courtId]);
        
        if ($countStmt->fetchColumn() <= 1) {
            $error = 'Không thể xóa khung giờ duy nhất. Mỗi sân phải có ít nhất một khung giờ!';
        } else {
            $stmt = $pdo->prepare("DELETE FROM court_time_price WHERE court_time_price_id = ? AND court_id = ?");
            if ($stmt->execute([$priceId, $courtId])) {
                $success = 'Đã xóa khung giờ thành công!';
            } else {
                $error = 'Có lỗi xảy ra khi xóa khung giờ!';
            }
        }
    }
}

// Thiết lập page title sau khi xử lý cập nhật
$page_title = 'Quản lý giá: ' . $court['court_name'];

// Lấy danh sách giá theo khung giờ
$priceStmt = $pdo->prepare("SELECT * FROM court_time_price WHERE court_id = ? ORDER BY start_time ASC");
$priceStmt->execute([$courtId]);
$prices = $priceStmt->fetchAll();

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

<div class="mb-4">
    <a href="courts.php" class="text-blue-500 hover:underline">
        <i class="fas fa-arrow-left"></i> Quay lại danh sách sân
    </a>
</div>

<div class="bg-white rounded-lg shadow-sm mb-6">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-800">Thông tin sân</h2>
    </div>
    <div class="p-6">
        <form method="POST" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tên sân *</label>
                    <input type="text" name="court_name" value="<?php echo htmlspecialchars($court['court_name']); ?>" 
                           required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Địa điểm *</label>
                    <input type="text" name="location" value="<?php echo htmlspecialchars($court['location']); ?>" 
                           required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Trạng thái *</label>
                    <select name="status" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="available" <?php echo ($court['status'] == 'available') ? 'selected' : ''; ?>>Có sẵn</option>
                        <option value="maintenance" <?php echo ($court['status'] == 'maintenance') ? 'selected' : ''; ?>>Bảo trì</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end">
                <input type="hidden" name="action" value="update_court">
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500">
                    <i class="fas fa-save"></i> Cập nhật thông tin sân
                </button>
            </div>
        </form>
    </div>
</div>

<div class="bg-white rounded-lg shadow-sm mb-6">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-800">Thêm khung giờ và giá mới</h2>
    </div>
    <div class="p-6">
        <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Giờ bắt đầu</label>
                <select name="start_time" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Chọn giờ bắt đầu --</option>
                    <?php for($h = 5; $h <= 22; $h++): ?>
                        <option value="<?php echo sprintf('%02d:00', $h); ?>"><?php echo sprintf('%02d:00', $h); ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Giờ kết thúc</label>
                <select name="end_time" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Chọn giờ kết thúc --</option>
                    <?php for($h = 5; $h <= 22; $h++): ?>
                        <option value="<?php echo sprintf('%02d:00', $h); ?>"><?php echo sprintf('%02d:00', $h); ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Giá mỗi giờ (VNĐ)</label>
                <input type="number" name="price" required min="0" step="1000" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="md:col-span-3">
                <input type="hidden" name="action" value="add_price">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-plus"></i> Thêm khung giờ mới
                </button>
            </div>
        </form>
    </div>
</div>

<div class="bg-white rounded-lg shadow-sm">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-800">Bảng giá theo khung giờ</h2>
        <p class="text-sm text-gray-600 mt-1">Quản lý giá cho sân: <?php echo htmlspecialchars($court['court_name']); ?></p>
    </div>
    <div class="p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200">
                        <th class="text-left py-3 px-2 font-medium text-gray-600">ID</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Giờ bắt đầu</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Giờ kết thúc</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Giá mỗi giờ</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach($prices as $price): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="py-3 px-2 font-medium">#<?php echo $price['court_time_price_id']; ?></td>
                        <td class="py-3 px-2">
                            <form method="POST" id="form_<?php echo $price['court_time_price_id']; ?>">
                                <select name="start_time" class="px-2 py-1 border border-gray-300 rounded">
                                    <?php for($h = 5; $h <= 22; $h++): ?>
                                        <?php 
                                        $timeValue = sprintf('%02d:00', $h);
                                        $dbTime = substr($price['start_time'], 0, 5); // Cắt từ "HH:MM:SS" thành "HH:MM"
                                        ?>
                                        <option value="<?php echo $timeValue; ?>" <?php echo ($dbTime == $timeValue) ? 'selected' : ''; ?>><?php echo $timeValue; ?></option>
                                    <?php endfor; ?>
                                </select>
                        </td>
                        <td class="py-3 px-2">
                                <select name="end_time" class="px-2 py-1 border border-gray-300 rounded">
                                    <?php for($h = 5; $h <= 22; $h++): ?>
                                        <?php 
                                        $timeValue = sprintf('%02d:00', $h);
                                        $dbTime = substr($price['end_time'], 0, 5); // Cắt từ "HH:MM:SS" thành "HH:MM"
                                        ?>
                                        <option value="<?php echo $timeValue; ?>" <?php echo ($dbTime == $timeValue) ? 'selected' : ''; ?>><?php echo $timeValue; ?></option>
                                    <?php endfor; ?>
                                </select>
                        </td>
                        <td class="py-3 px-2">
                                <input type="number" name="price" value="<?php echo $price['price_per_hour']; ?>" min="0" step="1000" class="px-2 py-1 border border-gray-300 rounded w-32">
                                <input type="hidden" name="price_id" value="<?php echo $price['court_time_price_id']; ?>">
                                <input type="hidden" name="action" value="update_price">
                            </form>
                        </td>
                        <td class="py-3 px-2 flex flex-wrap gap-1">
                            <!-- Nút lưu -->
                            <button type="button" onclick="document.getElementById('form_<?php echo $price['court_time_price_id']; ?>').submit();" class="px-3 py-1 text-xs bg-green-500 hover:bg-green-600 text-white rounded">
                                <i class="fas fa-save"></i> Lưu
                            </button>
                            
                            <!-- Nút xóa -->
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="price_id" value="<?php echo $price['court_time_price_id']; ?>">
                                <input type="hidden" name="action" value="delete_price">
                                <button type="submit" class="px-3 py-1 text-xs bg-red-500 hover:bg-red-600 text-white rounded" onclick="return confirm('Bạn có chắc muốn xóa khung giờ này?')">
                                    <i class="fas fa-trash"></i> Xóa
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($prices) === 0): ?>
                    <tr>
                        <td colspan="5" class="py-4 text-center text-gray-500">Chưa có khung giờ và giá nào được thiết lập</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="bg-blue-50 p-4 mt-6 rounded-lg">
    <h3 class="font-semibold text-blue-800 mb-2"><i class="fas fa-info-circle"></i> Hướng dẫn thiết lập giá:</h3>
    <ul class="text-sm text-gray-700 list-disc pl-5 space-y-1">
        <li>Mỗi sân phải có ít nhất một khung giờ và giá</li>
        <li>Các khung giờ không được trùng lặp</li>
        <li>Hệ thống sẽ tự động tính giá theo khung giờ khi khách đặt sân</li>
    </ul>
</div>

<?php
$content = ob_get_clean();
include 'template.php';
?>
