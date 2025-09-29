<?php
session_start();
require_once '../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Quản lý người dùng';

$success = '';
$error = '';

// Xử lý cập nhật trạng thái người dùng
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action == 'activate') {
        $account_id = $_POST['account_id'];
        $stmt = $pdo->prepare("UPDATE account SET status = 1 WHERE account_id = ?");
        if ($stmt->execute([$account_id])) {
            $success = 'Đã kích hoạt tài khoản thành công!';
        } else {
            $error = 'Có lỗi xảy ra!';
        }
    } elseif ($action == 'deactivate') {
        $account_id = $_POST['account_id'];
        $stmt = $pdo->prepare("UPDATE account SET status = 0 WHERE account_id = ?");
        if ($stmt->execute([$account_id])) {
            $success = 'Đã vô hiệu hóa tài khoản thành công!';
        } else {
            $error = 'Có lỗi xảy ra!';
        }
    } elseif ($action == 'change_role') {
        $account_id = $_POST['account_id'];
        $role_id = $_POST['role_id'];
        $stmt = $pdo->prepare("UPDATE account SET role_id = ? WHERE account_id = ?");
        if ($stmt->execute([$role_id, $account_id])) {
            $success = 'Đã cập nhật vai trò người dùng thành công!';
        } else {
            $error = 'Có lỗi xảy ra!';
        }
    } elseif ($action == 'add_user') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $role_id = $_POST['role_id'];
        
        // Kiểm tra username đã tồn tại chưa
        $check = $pdo->prepare("SELECT COUNT(*) FROM account WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetchColumn() > 0) {
            $error = 'Tên đăng nhập đã tồn tại!';
        } else {
            // Mã hóa mật khẩu
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO account (username, password, email, role_id, status, created_at) 
                                   VALUES (?, ?, ?, ?, 1, NOW())");
            if ($stmt->execute([$username, $hashed_password, $email, $role_id])) {
                $success = 'Đã thêm người dùng mới thành công!';
            } else {
                $error = 'Có lỗi xảy ra khi thêm người dùng!';
            }
        }
    }
}

// Xử lý tìm kiếm và phân trang
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10; // Số dòng mỗi trang
$offset = ($page - 1) * $per_page;

$query = "SELECT a.*, r.role_name FROM account a LEFT JOIN role r ON a.role_id = r.role_id";

$params = [];

// Thêm điều kiện tìm kiếm nếu có
if (!empty($search)) {
    $query .= " WHERE a.username LIKE ? OR a.email LIKE ? OR r.role_name LIKE ? OR a.account_id LIKE ?";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam, $searchParam];
}

// Đếm tổng số bản ghi để phân trang
$count_query = str_replace("SELECT a.*, r.role_name", "SELECT COUNT(*) AS total", $query);
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_users = $count_stmt->fetch()['total'];
$total_pages = ceil($total_users / $per_page);

$query .= " ORDER BY a.created_at DESC LIMIT $per_page OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Lấy danh sách vai trò
$stmt = $pdo->query("SELECT * FROM role ORDER BY role_id ASC");
$roles = $stmt->fetchAll();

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

<div class="bg-white rounded-lg shadow-sm mb-6">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-800">Thêm người dùng mới</h2>
        <p class="text-sm text-gray-600 mt-1">Tạo tài khoản người dùng và phân quyền</p>
    </div>
    <div class="p-6">
        <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tên đăng nhập</label>
                <input type="text" name="username" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="email" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Mật khẩu</label>
                <input type="password" name="password" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Vai trò</label>
                <select name="role_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <?php foreach($roles as $role): ?>
                        <option value="<?php echo $role['role_id']; ?>"><?php echo htmlspecialchars(ucfirst($role['role_name'])); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-3">
                <input type="hidden" name="action" value="add_user">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-plus"></i> Thêm người dùng
                </button>
            </div>
        </form>
    </div>
</div>

<div class="bg-white rounded-lg shadow-sm">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-800">Quản lý người dùng</h2>
        <p class="text-sm text-gray-600 mt-1">Quản lý tất cả tài khoản người dùng trong hệ thống</p>
    </div>
    <div class="p-6">
        <?php if (!empty($search)): ?>
        <div class="mb-4">
            <div class="text-sm text-gray-600 mb-2">
                Kết quả tìm kiếm cho: <span class="font-medium text-blue-600">"<?php echo htmlspecialchars($search); ?>"</span>
                <a href="users.php" class="ml-2 text-blue-500 hover:underline">
                    <i class="fas fa-times-circle"></i> Xóa bộ lọc
                </a>
            </div>
        </div>
        <?php endif; ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200">
                        <th class="text-left py-3 px-2 font-medium text-gray-600">ID</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Tên đăng nhập</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Email</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Vai trò</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Trạng thái</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Ngày tạo</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach($users as $user): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="py-3 px-2 font-medium">#<?php echo $user['account_id']; ?></td>
                        <td class="py-3 px-2"><?php echo htmlspecialchars($user['username']); ?></td>
                        <td class="py-3 px-2 text-gray-600"><?php echo htmlspecialchars($user['email']); ?></td>
                        <td class="py-3 px-2">
                            <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                <?php echo htmlspecialchars($user['role_name'] ?? 'N/A'); ?>
                            </span>
                        </td>
                        <td class="py-3 px-2">
                            <?php
                            $status = $user['status'];
                            if ($status == 1 || $status === 'active') {
                                echo '<span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">Hoạt động</span>';
                            } else {
                                echo '<span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">Không hoạt động</span>';
                            }
                            ?>
                        </td>
                        <td class="py-3 px-2 text-gray-600"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                        <td class="py-3 px-2 flex flex-wrap gap-1">
                            <?php if($user['status'] == 1 || $user['status'] === 'active'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="account_id" value="<?php echo $user['account_id']; ?>">
                                    <input type="hidden" name="action" value="deactivate">
                                    <button type="submit" class="px-3 py-1 text-xs bg-red-500 text-white rounded hover:bg-red-600" onclick="return confirm('Vô hiệu hóa tài khoản này?')">
                                        <i class="fas fa-ban"></i> Vô hiệu hóa
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="account_id" value="<?php echo $user['account_id']; ?>">
                                    <input type="hidden" name="action" value="activate">
                                    <button type="submit" class="px-3 py-1 text-xs bg-green-500 text-white rounded hover:bg-green-600" onclick="return confirm('Kích hoạt tài khoản này?')">
                                        <i class="fas fa-check"></i> Kích hoạt
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <!-- Nút phân quyền -->
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="account_id" value="<?php echo $user['account_id']; ?>">
                                <input type="hidden" name="action" value="change_role">
                                <select name="role_id" class="text-xs border border-gray-300 rounded-md px-1 py-1 mr-1">
                                    <?php foreach($roles as $role): ?>
                                        <option value="<?php echo $role['role_id']; ?>" <?php echo $user['role_id'] == $role['role_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars(ucfirst($role['role_name'])); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="px-2 py-1 text-xs bg-blue-500 text-white rounded hover:bg-blue-600">
                                    <i class="fas fa-user-tag"></i> Đổi vai trò
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Phân trang -->
        <?php if ($total_pages > 1): ?>
        <div class="mt-6 flex justify-center">
            <nav class="inline-flex rounded-md shadow">
                <!-- Nút về trang đầu -->
                <?php if ($page > 1): ?>
                <a href="?page=1<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium rounded-l-md text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                    <i class="fas fa-angle-double-left"></i>
                </a>
                <!-- Nút trang trước -->
                <a href="?page=<?php echo $page-1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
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
                <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium <?php echo $i == $page ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:text-gray-500 hover:bg-gray-50'; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <!-- Nút trang sau -->
                <a href="?page=<?php echo $page+1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                    <i class="fas fa-angle-right"></i>
                </a>
                <!-- Nút về trang cuối -->
                <a href="?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium rounded-r-md text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                    <i class="fas fa-angle-double-right"></i>
                </a>
                <?php endif; ?>
            </nav>
        </div>
        
        <div class="mt-3 text-center text-sm text-gray-600">
            Hiển thị <?php echo min(($page-1)*$per_page+1, $total_users); ?> - <?php echo min($page*$per_page, $total_users); ?> trên tổng số <?php echo $total_users; ?> người dùng
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'template.php';
?>
