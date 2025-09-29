<?php
// Include database connection for contact count
if (!isset($pdo)) {
    require_once '../config/database.php';
}
?>
<!-- Sidebar -->
<div class="w-64 bg-slate-800 text-white flex flex-col">
    <!-- Logo -->
    <div class="p-6 border-b border-slate-700">
        <div class="flex justify-center">
            <img src="../assets/images/logobad.png" alt="HP Badminton" class="w-16 h-16 object-contain">
        </div>
    </div>

    <!-- User Profile -->
    <div class="p-4 border-b border-slate-700">
        <div class="flex items-center space-x-3">
            <img src="../assets/images/avatars/<?php echo isset($_SESSION['user_image']) ? htmlspecialchars($_SESSION['user_image']) : 'user_default.png'; ?>" onerror="this.src='../assets/images/avatars/user_default.png'" alt="Admin" class="w-10 h-10 rounded-full object-cover">
            <div>
                <p class="text-sm text-gray-300">Chào mừng,</p>
                <p class="font-medium">
                    <?php
                      $roleRaw = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : '';
                      $roleMap = [
                        'admin' => 'Quản trị viên',
                        'staff' => 'Nhân viên',
                        'customer' => 'Khách hàng'
                      ];
                      echo htmlspecialchars($roleMap[$roleRaw] ?? ucfirst($roleRaw) ?: 'Quản Lý');
                    ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 p-4">
        <div class="space-y-2">
            <div class="text-xs text-gray-400 uppercase tracking-wider mb-3">TỔNG QUAN</div>

            <a href="index.php" class="sidebar-item flex items-center space-x-3 p-3 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-emerald-600' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>

            <a href="bookings.php" class="sidebar-item flex items-center space-x-3 p-3 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'bg-emerald-600' : ''; ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Đặt Sân</span>
            </a>

            <a href="users.php" class="sidebar-item flex items-center space-x-3 p-3 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'bg-emerald-600' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Người Dùng</span>
            </a>

            <a href="courts.php" class="sidebar-item flex items-center space-x-3 p-3 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'courts.php' ? 'bg-emerald-600' : ''; ?>">
                <i class="fas fa-volleyball-ball"></i>
                <span>Quản lý sân</span>
            </a>

            <a href="contacts.php" class="sidebar-item flex items-center space-x-3 p-3 rounded-lg <?php echo in_array(basename($_SERVER['PHP_SELF']), ['contacts.php', 'contact_detail.php']) ? 'bg-emerald-600' : ''; ?>">
                <i class="fas fa-envelope"></i>
                <span>Quản lý liên hệ</span>
                <?php 
                // Hiển thị số tin nhắn mới
                try {
                    $count_sql = "SELECT COUNT(*) as new_count FROM contact WHERE status = 'new'";
                    $count_stmt = $pdo->query($count_sql);
                    $new_count = $count_stmt->fetch()['new_count'];
                    if ($new_count > 0) {
                        echo '<span class="bg-red-500 text-white text-xs rounded-full px-2 py-1 ml-auto">' . $new_count . '</span>';
                    }
                } catch (Exception $e) {
                    // Không hiển thị gì nếu có lỗi
                }
                ?>
            </a>

            <a href="promotions.php" class="sidebar-item flex items-center space-x-3 p-3 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'promotions.php' ? 'bg-emerald-600' : ''; ?>">
                <i class="fas fa-bullhorn"></i>
                <span>Thông báo chạy</span>
            </a>

            <a href="../index.php" class="sidebar-item flex items-center space-x-3 p-3 rounded-lg">
                <i class="fas fa-home"></i>
                <span>Trang chủ</span>
            </a>

            <a href="../logout.php" class="sidebar-item flex items-center space-x-3 p-3 rounded-lg">
                <i class="fas fa-sign-out-alt"></i>
                <span>Đăng xuất</span>
            </a>
        </div>
    </nav>
</div>
