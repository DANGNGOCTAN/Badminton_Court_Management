<?php
session_start();
require_once '../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Quản lý sân cầu lông';

$success = '';
$error = '';

// Xử lý các action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // Xử lý thay đổi trạng thái sân
    if ($action === 'update_status') {
        $courtId = $_POST['court_id'];
        $newStatus = $_POST['new_status'];
        
        $stmt = $pdo->prepare("UPDATE court SET status = ? WHERE court_id = ?");
        if ($stmt->execute([$newStatus, $courtId])) {
            $success = 'Đã cập nhật trạng thái sân thành công!';
        } else {
            $error = 'Có lỗi xảy ra khi cập nhật trạng thái sân!';
        }
    } 
    // Xử lý thêm sân mới
    elseif ($action === 'add_court') {
        $courtName = trim($_POST['court_name']);
        $location = trim($_POST['location']);
        $status = $_POST['status'];
        
        // Kiểm tra xem tên sân đã tồn tại chưa
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM court WHERE court_name = ?");
        $checkStmt->execute([$courtName]);
        if ($checkStmt->fetchColumn() > 0) {
            $error = 'Tên sân đã tồn tại trong hệ thống!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO court (court_name, location, status) VALUES (?, ?, ?)");
            if ($stmt->execute([$courtName, $location, $status])) {
                $success = 'Đã thêm sân mới thành công!';
                
                // Thêm bảng giá mặc định cho sân mới
                $newCourtId = $pdo->lastInsertId();
                $priceStmt = $pdo->prepare("INSERT INTO court_time_price (court_id, start_time, end_time, price_per_hour) VALUES (?, ?, ?, ?)");
                // Giá ban ngày
                $priceStmt->execute([$newCourtId, '05:00:00', '14:00:00', 60000.00]);
                // Giá buổi tối
                $priceStmt->execute([$newCourtId, '14:00:00', '22:00:00', 100000.00]);
            } else {
                $error = 'Có lỗi xảy ra khi thêm sân mới!';
            }
        }
    }
    // Xử lý xóa sân
    elseif ($action === 'delete_court') {
        $courtId = $_POST['court_id'];
        
        // Kiểm tra xem sân có đặt lịch nào không
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE court_id = ?");
        $checkStmt->execute([$courtId]);
        if ($checkStmt->fetchColumn() > 0) {
            $error = 'Không thể xóa sân này vì đã có lịch đặt sân!';
        } else {
            // Xóa bảng giá trước
            $deletePrice = $pdo->prepare("DELETE FROM court_time_price WHERE court_id = ?");
            $deletePrice->execute([$courtId]);
            
            // Xóa sân
            $deleteCourt = $pdo->prepare("DELETE FROM court WHERE court_id = ?");
            if ($deleteCourt->execute([$courtId])) {
                $success = 'Đã xóa sân thành công!';
            } else {
                $error = 'Có lỗi xảy ra khi xóa sân!';
            }
        }
    }
}

// Lấy tất cả sân
$stmt = $pdo->query("SELECT * FROM court ORDER BY court_id ASC");
$courts = $stmt->fetchAll();

// Thống kê
$stats = [
    'total_courts' => 0,
    'available_courts' => 0,
    'maintenance_courts' => 0
];

foreach ($courts as $court) {
    $stats['total_courts']++;
    if ($court['status'] === 'available') {
        $stats['available_courts']++;
    } else {
        $stats['maintenance_courts']++;
    }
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

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <!-- Tổng số sân -->
    <div class="metric-card bg-white rounded-lg shadow-sm p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-sm text-gray-500 mb-1">Tổng số sân</div>
                <div class="text-2xl font-bold text-gray-800"><?php echo $stats['total_courts']; ?></div>
            </div>
            <div class="w-12 h-12 bg-gray-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-volleyball-ball text-white text-lg"></i>
            </div>
        </div>
    </div>
    
    <!-- Sân có sẵn -->
    <div class="metric-card bg-white rounded-lg shadow-sm p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-sm text-gray-500 mb-1">Sân có sẵn</div>
                <div class="text-2xl font-bold text-green-600"><?php echo $stats['available_courts']; ?></div>
            </div>
            <div class="w-12 h-12 bg-green-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-check-circle text-white text-lg"></i>
            </div>
        </div>
    </div>
    
    <!-- Sân bảo trì -->
    <div class="metric-card bg-white rounded-lg shadow-sm p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-sm text-gray-500 mb-1">Sân bảo trì</div>
                <div class="text-2xl font-bold text-red-600"><?php echo $stats['maintenance_courts']; ?></div>
            </div>
            <div class="w-12 h-12 bg-red-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-tools text-white text-lg"></i>
            </div>
        </div>
    </div>
</div>

<!-- Form thêm sân mới -->
<div class="bg-white rounded-lg shadow-sm mb-6">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-800">Thêm sân mới</h2>
        <p class="text-sm text-gray-600 mt-1">Tạo một sân cầu lông mới trong hệ thống</p>
    </div>
    <div class="p-6">
        <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tên sân</label>
                <input type="text" name="court_name" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Địa điểm</label>
                <input type="text" name="location" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Trạng thái</label>
                <select name="status" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="available">Có sẵn</option>
                    <option value="maintenance">Bảo trì</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <input type="hidden" name="action" value="add_court">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-plus"></i> Thêm sân mới
                </button>
            </div>
        </form>
    </div>
</div>

<div class="bg-white rounded-lg shadow-sm">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-800">Quản lý sân cầu lông</h2>
        <p class="text-sm text-gray-600 mt-1">Thay đổi trạng thái sân và quản lý thông tin</p>
    </div>
    <div class="p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200">
                        <th class="text-left py-3 px-2 font-medium text-gray-600">ID</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Tên sân</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Địa điểm</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Trạng thái</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach($courts as $court): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="py-3 px-2 font-medium">#<?php echo $court['court_id']; ?></td>
                        <td class="py-3 px-2"><?php echo htmlspecialchars($court['court_name']); ?></td>
                        <td class="py-3 px-2 text-gray-600"><?php echo htmlspecialchars($court['location']); ?></td>
                        <td class="py-3 px-2">
                            <?php
                            $status = $court['status'];
                            $statusMap = [
                                'available' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'label' => 'Có sẵn'],
                                'maintenance' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'label' => 'Bảo trì'],
                            ];
                            $cls = $statusMap[$status] ?? $statusMap['maintenance'];
                            ?>
                            <span class="px-2 py-1 text-xs font-medium <?php echo $cls['bg'] . ' ' . $cls['text']; ?> rounded-full">
                                <?php echo $cls['label']; ?>
                            </span>
                        </td>
                        <td class="py-3 px-2 flex flex-wrap gap-1">
                            <?php 
                            $oppositeStatus = $court['status'] === 'available' ? 'maintenance' : 'available';
                            $oppositeLabel = $court['status'] === 'available' ? 'Bảo trì' : 'Mở lại';
                            $buttonClass = $court['status'] === 'available' ? 'bg-yellow-500 hover:bg-yellow-600' : 'bg-green-500 hover:bg-green-600';
                            $iconClass = $court['status'] === 'available' ? 'fa-tools' : 'fa-check';
                            ?>
                            <!-- Nút thay đổi trạng thái -->
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="court_id" value="<?php echo $court['court_id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo $oppositeStatus; ?>">
                                <input type="hidden" name="action" value="update_status">
                                <button type="submit" class="px-3 py-1 text-xs <?php echo $buttonClass; ?> text-white rounded" onclick="return confirm('Bạn có chắc muốn thay đổi trạng thái sân này?')">
                                    <i class="fas <?php echo $iconClass; ?>"></i> <?php echo $oppositeLabel; ?>
                                </button>
                            </form>
                            
                            <!-- Nút chỉnh sửa bảng giá -->
                            <a href="court_prices.php?id=<?php echo $court['court_id']; ?>" class="px-3 py-1 text-xs bg-blue-500 hover:bg-blue-600 text-white rounded">
                                <i class="fas fa-dollar-sign"></i> Giá
                            </a>
                            
                            <!-- Nút xóa sân -->
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="court_id" value="<?php echo $court['court_id']; ?>">
                                <input type="hidden" name="action" value="delete_court">
                                <button type="submit" class="px-3 py-1 text-xs bg-red-500 hover:bg-red-600 text-white rounded" onclick="return confirm('CẢNH BÁO: Bạn có chắc chắn muốn xóa sân này? Hành động này không thể hoàn tác!')">
                                    <i class="fas fa-trash"></i> Xóa
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="bg-blue-50 p-4 mt-6 rounded-lg">
    <h3 class="font-semibold text-blue-800 mb-2"><i class="fas fa-info-circle"></i> Hướng dẫn:</h3>
    <ul class="text-sm text-gray-700 list-disc pl-5 space-y-1">
        <li><strong>Sân có sẵn (available):</strong> Khách hàng có thể đặt sân này</li>
        <li><strong>Sân bảo trì (maintenance):</strong> Khách hàng không thể đặt sân này</li>
        <li>Sân đang bảo trì sẽ không hiển thị trên trang đặt sân</li>
    </ul>
</div>

<?php
$content = ob_get_clean();
include 'template.php';
?>
