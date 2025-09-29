<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Xử lý cập nhật trạng thái từ dashboard
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $booking_id = $_POST['booking_id'];
    $action = $_POST['action'];
    $admin_id = $_SESSION['user_id'];
    $current_time = date('Y-m-d H:i:s');
    
    if ($action == 'confirm') {
        $stmt = $pdo->prepare("UPDATE booking SET status = 'confirmed', updated_at = NOW(), confirmed_by = ?, confirmed_at = ? WHERE booking_id = ?");
        $stmt->execute([$admin_id, $current_time, $booking_id]);
    }
    // Redirect để refresh page
    header('Location: index.php');
    exit();
}

// Helper: date ranges
$todayDate = date('Y-m-d');
$start7 = (new DateTime('-6 days'))->format('Y-m-d');

// 1) Doanh thu tháng này (booking confirmed + order paid trong tháng hiện tại)
$monthlyRevenue = 0;
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_price),0) FROM booking WHERE status='confirmed' AND YEAR(booking_date) = YEAR(CURDATE()) AND MONTH(booking_date) = MONTH(CURDATE())");
    $stmt->execute();
    $revBooking = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM `order` WHERE status='paid' AND YEAR(order_date) = YEAR(CURDATE()) AND MONTH(order_date) = MONTH(CURDATE())");
    $stmt->execute();
    $revOrder = (float)$stmt->fetchColumn();

    $monthlyRevenue = $revBooking + $revOrder;
} catch (Exception $e) {
    $monthlyRevenue = 0;
}

// 2) Tổng số lượng người dùng của hệ thống
$totalUsers = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM account");
    $totalUsers = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    $totalUsers = 0;
}

// 3) Khách hàng mới (trong tháng hiện tại, role customer)
$newCustomersThisMonth = 0;
try {
    $stmt = $pdo->query("SELECT role_id FROM role WHERE role_name='customer' LIMIT 1");
    $customerRoleId = (int)$stmt->fetchColumn();
    if ($customerRoleId) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM account WHERE role_id=? AND YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())");
        $stmt->execute([$customerRoleId]);
        $newCustomersThisMonth = (int)$stmt->fetchColumn();
    }
} catch (Exception $e) {
    $newCustomersThisMonth = 0;
}

// 4) Lịch đặt sân mới nhất (số lượng đặt sân ngày hôm nay)
$newBookingsToday = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE DATE(created_at)=?");
    $stmt->execute([$todayDate]);
    $newBookingsToday = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    $newBookingsToday = 0;
}

// Chart: Doanh thu 7 ngày qua (booking confirmed + order paid)
$chartLabels = [];
$chartRevenue = [];
try {
    $period = new DatePeriod(new DateTime($start7), new DateInterval('P1D'), (new DateTime($todayDate))->modify('+1 day'));
    foreach ($period as $d) {
        $dStr = $d->format('Y-m-d');
        $chartLabels[] = $d->format('d/m');
        // booking
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_price),0) FROM booking WHERE status='confirmed' AND booking_date = ?");
        $stmt->execute([$dStr]);
        $b = (float)$stmt->fetchColumn();
        // order
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM `order` WHERE status='paid' AND DATE(order_date) = ?");
        $stmt->execute([$dStr]);
        $o = (float)$stmt->fetchColumn();
        $chartRevenue[] = $b + $o;
    }
} catch (Exception $e) {
    $chartLabels = [];
    $chartRevenue = [];
}

// Chart: Lượt truy cập website (thay bằng số lượt đặt sân 7 ngày qua)
$chartVisits = [];
try {
    $period = new DatePeriod(new DateTime($start7), new DateInterval('P1D'), (new DateTime($todayDate))->modify('+1 day'));
    foreach ($period as $d) {
        $dStr = $d->format('Y-m-d');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE booking_date = ?");
        $stmt->execute([$dStr]);
        $chartVisits[] = (int)$stmt->fetchColumn();
    }
} catch (Exception $e) {
    $chartVisits = [];
}

// Bảng: Lịch đặt sân gần nhất
$recentBookings = [];
try {
    $stmt = $pdo->query("SELECT b.booking_id, a.username, a.user_image, c.court_name, b.booking_date, b.start_time, b.end_time, b.status
                         FROM booking b
                         JOIN account a ON a.account_id = b.account_id
                         JOIN court c ON c.court_id = b.court_id
                         ORDER BY b.created_at DESC
                         LIMIT 5");
    $recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $recentBookings = [];
}

// Top 3 người hoạt động chăm chỉ trong tháng (dựa trên tổng tiền đặt sân)
$topUsers = [];
try {
    $stmt = $pdo->query("SELECT a.username, SUM(b.total_price) as total_spent, COUNT(b.booking_id) as booking_count
                         FROM account a
                         JOIN booking b ON a.account_id = b.account_id
                         WHERE YEAR(b.booking_date) = YEAR(CURDATE()) AND MONTH(b.booking_date) = MONTH(CURDATE())
                         GROUP BY a.account_id, a.username
                         ORDER BY total_spent DESC
                         LIMIT 5");
    $topUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $topUsers = [];
}

$page_title = 'Dashboard';
ob_start();
?>

<!-- Metrics Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Monthly Revenue -->
    <div class="metric-card bg-white rounded-lg shadow-sm p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-sm text-gray-500 mb-1">Doanh thu tháng này</div>
                <div class="text-2xl font-bold text-gray-800"><?php echo number_format($monthlyRevenue, 0, ',', '.'); ?> VNĐ</div>
                <div class="text-sm text-green-500 font-medium">&nbsp;</div>
            </div>
            <div class="w-12 h-12 bg-blue-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-dollar-sign text-white text-lg"></i>
            </div>
        </div>
    </div>
    
    <!-- Total Users -->
    <div class="metric-card bg-white rounded-lg shadow-sm p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-sm text-gray-500 mb-1">Tổng số người dùng</div>
                <div class="text-2xl font-bold text-gray-800"><?php echo number_format($totalUsers); ?></div>
                <div class="text-sm text-green-500 font-medium">&nbsp;</div>
            </div>
            <div class="w-12 h-12 bg-blue-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-users text-white text-lg"></i>
            </div>
        </div>
    </div>
    
    <!-- Active Members -->
    <div class="metric-card bg-white rounded-lg shadow-sm p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-sm text-gray-500 mb-1">Khách hàng mới (tháng)</div>
                <div class="text-2xl font-bold text-gray-800"><?php echo number_format($newCustomersThisMonth); ?></div>
                <div class="text-sm text-red-500 font-medium">&nbsp;</div>
            </div>
            <div class="w-12 h-12 bg-blue-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-heart text-white text-lg"></i>
            </div>
        </div>
    </div>
    
    <!-- New Bookings Today -->
    <div class="metric-card bg-white rounded-lg shadow-sm p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-sm text-gray-500 mb-1">Lịch đặt sân mới</div>
                <div class="text-2xl font-bold text-gray-800"><?php echo number_format($newBookingsToday); ?></div>
                <div class="text-sm text-green-500 font-medium">&nbsp;</div>
            </div>
            <div class="w-12 h-12 bg-blue-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-calendar-check text-white text-lg"></i>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Revenue Chart -->
    <div class="bg-white rounded-lg shadow-sm p-6 lg:col-span-2">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">Doanh Thu Theo Ngày</h3>
                <p class="text-sm text-gray-500">Biểu đồ 7 ngày qua</p>
            </div>
            <select class="text-sm border border-gray-300 rounded-md px-3 py-1">
                <option>7 ngày qua</option>
                <option>30 ngày qua</option>
                <option>3 tháng qua</option>
            </select>
        </div>
        <div class="h-80">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>
    
    <!-- Top Players by Money Spent -->
    <div class="bg-white rounded-lg shadow-sm p-6 flex flex-col">
        <h3 class="text-lg font-semibold text-gray-800 mb-6">Top 3 Người Hoạt Động Chăm Chỉ Trong Tháng</h3>
        <div class="space-y-4 flex-1 flex flex-col justify-center">
            <?php if (!empty($topUsers)): ?>
                <?php foreach ($topUsers as $index => $user): ?>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-<?php echo ['yellow', 'gray', 'orange', 'emerald', 'blue'][$index] ?? 'gray'; ?>-500 rounded-full flex items-center justify-center text-white font-bold text-sm"><?php echo $index + 1; ?></div>
                            <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></span>
                        </div>
                        <span class="text-sm text-gray-800 font-semibold"><?php echo number_format($user['total_spent'], 0, ',', '.'); ?> VNĐ</span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-gray-500">Chưa có dữ liệu</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Website Visits Chart and Recent Bookings Table -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Website Visits Chart -->
    <div class="bg-white rounded-lg shadow-sm p-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">Số Lượt Đặt Sân</h3>
                <p class="text-sm text-gray-500">Thống kê 7 ngày qua</p>
            </div>
            <select class="text-sm border border-gray-300 rounded-md px-3 py-1">
                <option>7 ngày qua</option>
                <option>30 ngày qua</option>
                <option>3 tháng qua</option>
            </select>
        </div>
        <div class="h-80">
            <canvas id="visitsChart"></canvas>
        </div>
    </div>

    <!-- Recent Bookings Table -->
    <div class="bg-white rounded-lg shadow-sm p-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-lg font-semibold text-gray-800">Lịch Đặt Sân Gần Nhất</h3>
            <a href="bookings.php" class="text-sm text-blue-600 hover:text-blue-800">Xem tất cả</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200">
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Khách hàng</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Sân</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Thời gian</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (!empty($recentBookings)): ?>
                        <?php foreach ($recentBookings as $rb): ?>
                            <tr>
                                <td class="py-3 px-2">
                                    <div class="flex items-center space-x-2">
                                        <img src="../assets/images/avatars/<?php echo $rb['user_image'] ? htmlspecialchars($rb['user_image']) : 'user_default.png'; ?>" 
                                             alt="Avatar" class="w-8 h-8 rounded-full object-cover">
                                        <span class="font-medium text-gray-800"><?php echo htmlspecialchars($rb['username']); ?></span>
                                    </div>
                                </td>
                                <td class="py-3 px-2 text-gray-600"><?php echo htmlspecialchars($rb['court_name']); ?></td>
                                <td class="py-3 px-2 text-gray-600"><?php echo htmlspecialchars(date('d/m', strtotime($rb['booking_date'])) . ' ' . substr($rb['start_time'],0,5) . ' - ' . substr($rb['end_time'],0,5)); ?></td>
                                <td class="py-3 px-2">
                                    <?php
                                        $status = $rb['status'];
                                        $map = [
                                            'confirmed' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'label' => 'Đã xác nhận'],
                                            'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-800', 'label' => 'Chờ xác nhận'],
                                            'cancelled' => ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'label' => 'Đã hủy'],
                                            'completed' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => 'Hoàn thành'],
                                        ];
                                        $cls = $map[$status] ?? $map['pending'];
                                    ?>
                                    <span class="px-2 py-1 text-xs font-medium <?php echo $cls['bg'] . ' ' . $cls['text']; ?> rounded-full"><?php echo $cls['label']; ?></span>
                                    <?php if ($status == 'pending'): ?>
                                        <form method="POST" action="bookings.php" style="display: inline;">
                                            <input type="hidden" name="booking_id" value="<?php echo $rb['booking_id']; ?>">
                                            <input type="hidden" name="action" value="confirm">
                                            <button type="submit" class="ml-2 px-2 py-1 text-xs bg-green-500 text-white rounded hover:bg-green-600">Xác nhận</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="py-4 text-center text-gray-500">Chưa có dữ liệu</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Revenue Chart
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const chartLabels = <?php echo json_encode($chartLabels, JSON_UNESCAPED_UNICODE); ?>;
    const chartRevenue = <?php echo json_encode($chartRevenue, JSON_UNESCAPED_UNICODE); ?>;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Doanh Thu (VNĐ)',
                data: chartRevenue,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#10b981',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        callback: function(value) {
                            return (value / 1000000).toFixed(1) + 'M';
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            elements: {
                point: {
                    hoverRadius: 8
                }
            }
        }
    });

    // Website Visits Chart
    const visitsCtx = document.getElementById('visitsChart').getContext('2d');
    const chartVisits = <?php echo json_encode($chartVisits, JSON_UNESCAPED_UNICODE); ?>;
    new Chart(visitsCtx, {
        type: 'bar',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Lượt đặt sân',
                data: chartVisits,
                backgroundColor: 'rgba(59, 130, 246, 0.8)',
                borderColor: '#3b82f6',
                borderWidth: 1,
                borderRadius: 4,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString();
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
</script>

<?php
$content = ob_get_clean();
include 'template.php';
?>
