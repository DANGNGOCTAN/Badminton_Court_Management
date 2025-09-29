<?php
session_start();
require_once '../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Quản lý đặt sân';

$success = '';
$error = '';

// Xử lý thông báo từ trang khác
if (isset($_GET['message'])) {
    $success = $_GET['message'];
}

// Xử lý cập nhật trạng thái
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $booking_id = $_POST['booking_id'];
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
            $success = 'Đã xóa đặt sân thành công!';
        } else {
            $error = 'Có lỗi xảy ra khi xóa!';
        }
    }
}

// Xử lý tìm kiếm và lọc
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'today'; // Mặc định là ngày hiện tại

// Xử lý phân trang
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10; // Số dòng trên mỗi trang
$offset = ($page - 1) * $per_page;

$query = "SELECT b.*, c.court_name, a.username, a.email,
                 admin_confirmed.username as confirmed_by_name,
                 admin_cancelled.username as cancelled_by_name,
                 admin_completed.username as completed_by_name
          FROM booking b 
          JOIN court c ON b.court_id = c.court_id 
          JOIN account a ON b.account_id = a.account_id
          LEFT JOIN account admin_confirmed ON b.confirmed_by = admin_confirmed.account_id
          LEFT JOIN account admin_cancelled ON b.cancelled_by = admin_cancelled.account_id
          LEFT JOIN account admin_completed ON b.completed_by = admin_completed.account_id";

$params = [];
$conditions = [];

// Thêm điều kiện tìm kiếm nếu có
if (!empty($search)) {
    $conditions[] = "(b.booking_id LIKE ? OR a.username LIKE ? OR a.email LIKE ? OR c.court_name LIKE ? OR DATE_FORMAT(b.booking_date, '%d/%m/%Y') LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam]);
}

// Thêm điều kiện lọc ngày
if (!empty($date_filter)) {
    switch ($date_filter) {
        case 'today':
            $conditions[] = "DATE(b.booking_date) = CURDATE()";
            break;
        case 'tomorrow':
            $conditions[] = "DATE(b.booking_date) = DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
            break;
        case 'this_week':
            $conditions[] = "YEARWEEK(b.booking_date, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'next_week':
            $conditions[] = "YEARWEEK(b.booking_date, 1) = YEARWEEK(DATE_ADD(CURDATE(), INTERVAL 1 WEEK), 1)";
            break;
        case 'this_month':
            $conditions[] = "YEAR(b.booking_date) = YEAR(CURDATE()) AND MONTH(b.booking_date) = MONTH(CURDATE())";
            break;
        case 'next_month':
            $conditions[] = "YEAR(b.booking_date) = YEAR(DATE_ADD(CURDATE(), INTERVAL 1 MONTH)) AND MONTH(b.booking_date) = MONTH(DATE_ADD(CURDATE(), INTERVAL 1 MONTH))";
            break;
    }
}

// Ghép các điều kiện
if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY b.booking_date DESC, b.start_time ASC";

// Đếm tổng số bản ghi để phân trang
$count_query = "SELECT COUNT(*) as total FROM booking b 
                JOIN court c ON b.court_id = c.court_id 
                JOIN account a ON b.account_id = a.account_id";

if (!empty($conditions)) {
    $count_query .= " WHERE " . implode(" AND ", $conditions);
}

$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch()['total'];
$total_pages = ceil($total_records / $per_page);

// Thêm LIMIT cho phân trang
$query .= " LIMIT $offset, $per_page";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Thống kê tổng quan
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
    SUM(CASE WHEN status = 'completed' THEN total_price ELSE 0 END) as total_revenue
FROM booking";
$stats_stmt = $pdo->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch();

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

<!-- Thống kê tổng quan -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <div class="bg-white p-4 rounded-lg shadow-sm border">
        <div class="flex items-center">
            <div class="bg-blue-100 p-2 rounded-lg">
                <i class="fas fa-calendar-alt text-blue-600"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm text-gray-600">Tổng đặt sân</p>
                <p class="text-lg font-semibold"><?php echo number_format($stats['total']); ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white p-4 rounded-lg shadow-sm border">
        <div class="flex items-center">
            <div class="bg-yellow-100 p-2 rounded-lg">
                <i class="fas fa-clock text-yellow-600"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm text-gray-600">Chờ xác nhận</p>
                <p class="text-lg font-semibold"><?php echo number_format($stats['pending']); ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white p-4 rounded-lg shadow-sm border">
        <div class="flex items-center">
            <div class="bg-green-100 p-2 rounded-lg">
                <i class="fas fa-check text-green-600"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm text-gray-600">Đã xác nhận</p>
                <p class="text-lg font-semibold"><?php echo number_format($stats['confirmed']); ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white p-4 rounded-lg shadow-sm border">
        <div class="flex items-center">
            <div class="bg-blue-100 p-2 rounded-lg">
                <i class="fas fa-check-double text-blue-600"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm text-gray-600">Hoàn thành</p>
                <p class="text-lg font-semibold"><?php echo number_format($stats['completed']); ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white p-4 rounded-lg shadow-sm border">
        <div class="flex items-center">
            <div class="bg-green-100 p-2 rounded-lg">
                <i class="fas fa-money-bill-wave text-green-600"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm text-gray-600">Doanh thu</p>
                <p class="text-lg font-semibold"><?php echo number_format($stats['total_revenue']); ?> VNĐ</p>
            </div>
        </div>
    </div>
</div>

<div class="bg-white rounded-lg shadow-sm">
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <h2 class="text-xl font-semibold text-gray-800">Danh sách đặt sân</h2>
            
            <div class="flex flex-col sm:flex-row gap-3">
                <!-- Nút thêm đặt sân mới -->
                <a href="add_booking.php" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition text-sm text-center">
                    <i class="fas fa-plus"></i> Thêm đặt sân
                </a>
                
                <!-- Form tìm kiếm và lọc -->
                <form method="GET" class="flex flex-col sm:flex-row gap-2">
                    <!-- Tìm kiếm -->
                    <div class="relative">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Tìm kiếm..." 
                               class="pl-9 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    </div>
                    
                    <!-- Lọc theo ngày -->
                    <select name="date_filter" 
                            onchange="this.form.submit()"
                            class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <option value="">Tất cả ngày</option>
                        <option value="today" <?php echo $date_filter == 'today' ? 'selected' : ''; ?>>Hôm nay</option>
                        <option value="tomorrow" <?php echo $date_filter == 'tomorrow' ? 'selected' : ''; ?>>Ngày mai</option>
                        <option value="this_week" <?php echo $date_filter == 'this_week' ? 'selected' : ''; ?>>Tuần này</option>
                        <option value="next_week" <?php echo $date_filter == 'next_week' ? 'selected' : ''; ?>>Tuần sau</option>
                        <option value="this_month" <?php echo $date_filter == 'this_month' ? 'selected' : ''; ?>>Tháng này</option>
                        <option value="next_month" <?php echo $date_filter == 'next_month' ? 'selected' : ''; ?>>Tháng sau</option>
                    </select>
                    
                    <!-- Nút tìm kiếm -->
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition text-sm">
                        <i class="fas fa-search"></i> Tìm
                    </button>
                    
                    <!-- Nút xóa bộ lọc -->
                    <?php if (!empty($search) || !empty($date_filter)): ?>
                    <a href="bookings.php" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition text-sm text-center">
                        <i class="fas fa-times"></i> Xóa lọc
                    </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="p-6">
        <?php if (!empty($search) || !empty($date_filter)): ?>
        <div class="mb-4">
            <div class="text-sm text-gray-600 mb-2">
                <?php if (!empty($search)): ?>
                    Kết quả tìm kiếm cho: <span class="font-medium text-blue-600">"<?php echo htmlspecialchars($search); ?>"</span>
                <?php endif; ?>
                
                <?php if (!empty($date_filter)): ?>
                    <?php 
                    $date_labels = [
                        'today' => 'Hôm nay',
                        'tomorrow' => 'Ngày mai', 
                        'this_week' => 'Tuần này',
                        'next_week' => 'Tuần sau',
                        'this_month' => 'Tháng này',
                        'next_month' => 'Tháng sau'
                    ];
                    ?>
                    <?php if (!empty($search)): ?> | <?php endif; ?>
                    Lọc theo: <span class="font-medium text-green-600"><?php echo $date_labels[$date_filter]; ?></span>
                <?php endif; ?>
                
                <a href="bookings.php" class="ml-2 text-blue-500 hover:underline">
                    <i class="fas fa-times-circle"></i> Xóa bộ lọc
                </a>
            </div>
        </div>
        <?php endif; ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200">
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Mã đặt sân</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Khách hàng</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Sân</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Ngày</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Trạng thái</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Người xác nhận</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="7" class="py-8 px-4 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-calendar-times text-4xl text-gray-300 mb-2"></i>
                                    <p class="text-lg font-medium">Không có đặt sân nào</p>
                                    <?php if (!empty($search)): ?>
                                        <p class="text-sm">Không tìm thấy kết quả cho từ khóa "<?php echo htmlspecialchars($search); ?>"</p>
                                    <?php else: ?>
                                        <p class="text-sm">Chưa có ai đặt sân</p>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($bookings as $booking): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-2 font-medium">#<?php echo $booking['booking_id']; ?></td>
                            <td class="py-3 px-2"><?php echo htmlspecialchars($booking['username']); ?></td>
                            <td class="py-3 px-2"><?php echo htmlspecialchars($booking['court_name']); ?></td>
                            <td class="py-3 px-2">
                                <div><?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?></div>
                                <div class="text-xs text-gray-500"><?php echo $booking['start_time'] . ' - ' . $booking['end_time']; ?></div>
                            </td>
                            <td class="py-3 px-2">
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
                                <div class="space-y-1">
                                    <span class="px-2 py-1 text-xs font-medium <?php echo $cls['bg'] . ' ' . $cls['text']; ?> rounded-full"><?php echo $cls['label']; ?></span>
                                    <?php if ($booking['status'] == 'pending' && $booking['payment_method'] == 'vnpay' && $booking['payment_transaction_id']): ?>
                                        <div class="flex items-center text-xs text-green-600">
                                            <i class="fas fa-credit-card mr-1"></i>
                                            <span>Đã thanh toán VNPay</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="py-3 px-2">
                                <?php 
                                $admin_action_info = '';
                                if ($booking['status'] == 'confirmed' && $booking['confirmed_by_name']) {
                                    $admin_action_info = '<div class="text-xs text-green-600"><i class="fas fa-check mr-1"></i>' . htmlspecialchars($booking['confirmed_by_name']) . '</div>';
                                } elseif ($booking['status'] == 'cancelled' && $booking['cancelled_by_name']) {
                                    $admin_action_info = '<div class="text-xs text-red-600"><i class="fas fa-times mr-1"></i>' . htmlspecialchars($booking['cancelled_by_name']) . '</div>';
                                } elseif ($booking['status'] == 'completed' && $booking['completed_by_name']) {
                                    $admin_action_info = '<div class="text-xs text-blue-600"><i class="fas fa-check-double mr-1"></i>' . htmlspecialchars($booking['completed_by_name']) . '</div>';
                                } else {
                                    $admin_action_info = '<div class="text-xs text-gray-400">Chưa có</div>';
                                }
                                echo $admin_action_info;
                                ?>
                            </td>
                            <td class="py-3 px-2">
                                <div class="flex flex-wrap gap-1">
                                    <a href="booking_detail.php?id=<?php echo $booking['booking_id']; ?>" class="px-2 py-1 text-xs bg-blue-500 text-white rounded hover:bg-blue-600">
                                        <i class="fas fa-eye"></i> Chi tiết
                                    </a>
                                    
                                    <?php if($booking['status'] == 'pending'): ?>
                                        <form method="POST" style="display: inline;" class="mr-1">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                            <input type="hidden" name="action" value="confirm">
                                            <button type="submit" class="px-2 py-1 text-xs bg-green-500 text-white rounded hover:bg-green-600" onclick="return confirm('Xác nhận đặt sân này?')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                            <input type="hidden" name="action" value="cancel">
                                            <button type="submit" class="px-2 py-1 text-xs bg-red-500 text-white rounded hover:bg-red-600" onclick="return confirm('Hủy đặt sân này?')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                    <?php elseif($booking['status'] == 'confirmed'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                            <input type="hidden" name="action" value="complete">
                                            <button type="submit" class="px-2 py-1 text-xs bg-blue-500 text-white rounded hover:bg-blue-600" onclick="return confirm('Hoàn thành đặt sân này?')">
                                                <i class="fas fa-check-double"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Phân trang -->
        <?php if ($total_pages > 1): ?>
        <div class="mt-6 flex justify-center">
            <nav class="inline-flex rounded-md shadow">
                <?php if ($page > 1): ?>
                <a href="?page=1&search=<?php echo urlencode($search); ?>&date_filter=<?php echo urlencode($date_filter); ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium rounded-l-md text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                    <i class="fas fa-angle-double-left"></i>
                </a>
                <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&date_filter=<?php echo urlencode($date_filter); ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                    <i class="fas fa-angle-left"></i>
                </a>
                <?php endif; ?>
                
                <?php
                // Hiển thị các trang xung quanh trang hiện tại
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                for ($i = $start_page; $i <= $end_page; $i++):
                ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&date_filter=<?php echo urlencode($date_filter); ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium <?php echo $i == $page ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:text-gray-500 hover:bg-gray-50'; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&date_filter=<?php echo urlencode($date_filter); ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                    <i class="fas fa-angle-right"></i>
                </a>
                <a href="?page=<?php echo $total_pages; ?>&search=<?php echo urlencode($search); ?>&date_filter=<?php echo urlencode($date_filter); ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium rounded-r-md text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                    <i class="fas fa-angle-double-right"></i>
                </a>
                <?php endif; ?>
            </nav>
        </div>
        
        <div class="mt-3 text-center text-sm text-gray-600">
            Hiển thị <?php echo min(($page-1)*$per_page+1, $total_records); ?> - <?php echo min($page*$per_page, $total_records); ?> trên tổng số <?php echo $total_records; ?> đặt sân
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'template.php';
?>
