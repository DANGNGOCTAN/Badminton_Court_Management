<?php
session_start();
require_once '../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Quản lý liên hệ';

// Xử lý các hành động
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'mark_read':
                $contact_id = $_POST['contact_id'];
                $sql = "UPDATE contact SET status = 'read' WHERE contact_id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$contact_id]);
                break;
                
            case 'mark_replied':
                $contact_id = $_POST['contact_id'];
                $sql = "UPDATE contact SET status = 'replied' WHERE contact_id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$contact_id]);
                break;
                
            case 'delete':
                $contact_id = $_POST['contact_id'];
                $sql = "DELETE FROM contact WHERE contact_id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$contact_id]);
                break;
        }
        header('Location: contacts.php');
        exit();
    }
}

// Lấy tham số lọc
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Xây dựng câu truy vấn
$where_conditions = [];
$params = [];

if ($status_filter !== 'all') {
    $where_conditions[] = "c.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(c.name LIKE ? OR c.email LIKE ? OR c.subject LIKE ? OR c.message LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

$where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);

// Đếm tổng số liên hệ
$count_sql = "SELECT COUNT(*) as total FROM contact c $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_contacts = $count_stmt->fetch()['total'];
$total_pages = ceil($total_contacts / $limit);

// Lấy danh sách liên hệ
$sql = "SELECT c.*, a.username, a.username as account_name,
               admin_a.username as replied_by_username, admin_a.username as replied_by_name
        FROM contact c 
        LEFT JOIN account a ON c.account_id = a.account_id
        LEFT JOIN account admin_a ON c.replied_by = admin_a.account_id
        $where_clause 
        ORDER BY c.created_at DESC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy thống kê
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
    SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as read_count,
    SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied_count
    FROM contact";
$stats_stmt = $pdo->query($stats_sql);
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Admin - Quản Lý Sân Cầu Lông'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar-item:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .metric-card {
            transition: transform 0.2s ease-in-out;
        }
        .metric-card:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto bg-gray-50">

<div class="p-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Quản lý liên hệ</h1>
            <p class="text-gray-600">Xem và quản lý các tin nhắn liên hệ từ khách hàng</p>
        </div>
        <div class="flex space-x-3">
            <button onclick="refreshPage()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                <i class="fas fa-sync-alt mr-2"></i>Làm mới
            </button>
        </div>
    </div>

    <!-- Thống kê -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-blue-500">
            <div class="flex items-center">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600">Tổng số liên hệ</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($stats['total']); ?></p>
                </div>
                <div class="p-3 bg-blue-100 rounded-full">
                    <i class="fas fa-envelope text-blue-600"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-red-500">
            <div class="flex items-center">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600">Tin mới</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($stats['new_count']); ?></p>
                </div>
                <div class="p-3 bg-red-100 rounded-full">
                    <i class="fas fa-exclamation-circle text-red-600"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-yellow-500">
            <div class="flex items-center">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600">Đã đọc</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($stats['read_count']); ?></p>
                </div>
                <div class="p-3 bg-yellow-100 rounded-full">
                    <i class="fas fa-eye text-yellow-600"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-green-500">
            <div class="flex items-center">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600">Đã phản hồi</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($stats['replied_count']); ?></p>
                </div>
                <div class="p-3 bg-green-100 rounded-full">
                    <i class="fas fa-check-circle text-green-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Bộ lọc và tìm kiếm -->
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <form method="GET" class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-64">
                <label class="block text-sm font-medium text-gray-700 mb-2">Tìm kiếm</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Tìm theo tên, email, chủ đề..." 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Trạng thái</label>
                <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="new" <?php echo $status_filter === 'new' ? 'selected' : ''; ?>>Tin mới</option>
                    <option value="read" <?php echo $status_filter === 'read' ? 'selected' : ''; ?>>Đã đọc</option>
                    <option value="replied" <?php echo $status_filter === 'replied' ? 'selected' : ''; ?>>Đã phản hồi</option>
                </select>
            </div>
            
            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg">
                <i class="fas fa-search mr-2"></i>Tìm kiếm
            </button>
            
            <a href="contacts.php" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg">
                <i class="fas fa-times mr-2"></i>Xóa bộ lọc
            </a>
        </form>
    </div>

    <!-- Danh sách liên hệ -->
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Thông tin liên hệ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Chủ đề & Nội dung</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Trạng thái</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Thời gian</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hành động</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($contacts as $contact): ?>
                    <tr class="hover:bg-gray-50 <?php echo $contact['status'] === 'new' ? 'bg-blue-50' : ''; ?>">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10">
                                    <div class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center">
                                        <i class="fas fa-user text-gray-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($contact['name']); ?>
                                        <?php if ($contact['account_name']): ?>
                                            <span class="text-xs text-blue-600">(<?php echo htmlspecialchars($contact['account_name']); ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($contact['email']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($contact['phone']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($contact['subject']); ?></div>
                            <div class="text-sm text-gray-500 truncate max-w-xs"><?php echo htmlspecialchars(substr($contact['message'], 0, 100)); ?>...</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                <?php 
                                switch($contact['status']) {
                                    case 'new': echo 'bg-red-100 text-red-800'; break;
                                    case 'read': echo 'bg-yellow-100 text-yellow-800'; break;
                                    case 'replied': echo 'bg-green-100 text-green-800'; break;
                                    default: echo 'bg-gray-100 text-gray-800';
                                }
                                ?>">
                                <?php 
                                switch($contact['status']) {
                                    case 'new': echo 'Tin mới'; break;
                                    case 'read': echo 'Đã đọc'; break;
                                    case 'replied': echo 'Đã phản hồi'; break;
                                    default: echo ucfirst($contact['status']);
                                }
                                ?>
                            </span>
                            <?php if ($contact['replied_by_name']): ?>
                                <div class="text-xs text-gray-500 mt-1">
                                    Phản hồi bởi: <?php echo htmlspecialchars($contact['replied_by_name']); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <div><?php echo date('d/m/Y', strtotime($contact['created_at'])); ?></div>
                            <div><?php echo date('H:i', strtotime($contact['created_at'])); ?></div>
                            <?php if ($contact['replied_at']): ?>
                                <div class="text-xs text-green-600">Phản hồi: <?php echo date('d/m/Y H:i', strtotime($contact['replied_at'])); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <a href="contact_detail.php?id=<?php echo $contact['contact_id']; ?>" 
                                   class="text-blue-600 hover:text-blue-900" title="Xem chi tiết">
                                    <i class="fas fa-eye"></i>
                                </a>
                                
                                <?php if ($contact['status'] === 'new'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="action" value="mark_read">
                                    <input type="hidden" name="contact_id" value="<?php echo $contact['contact_id']; ?>">
                                    <button type="submit" class="text-yellow-600 hover:text-yellow-900" title="Đánh dấu đã đọc">
                                        <i class="fas fa-eye-slash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                
                                <form method="POST" class="inline" onsubmit="return confirm('Bạn có chắc muốn xóa liên hệ này?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="contact_id" value="<?php echo $contact['contact_id']; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900" title="Xóa">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($contacts)): ?>
        <div class="text-center py-8">
            <i class="fas fa-inbox text-4xl text-gray-400 mb-4"></i>
            <p class="text-gray-500">Không có liên hệ nào</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Phân trang -->
    <?php if ($total_pages > 1): ?>
    <div class="flex justify-center mt-6">
        <nav class="inline-flex rounded-md shadow">
            <!-- Nút về trang đầu -->
            <?php if ($page > 1): ?>
            <a href="?page=1&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium rounded-l-md text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                <i class="fas fa-angle-double-left"></i>
            </a>
            <!-- Nút trang trước -->
            <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                <i class="fas fa-angle-left"></i>
            </a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
                   class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium <?php echo $i == $page ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:text-gray-500 hover:bg-gray-50'; ?>">
                   <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <!-- Nút trang sau -->
            <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                <i class="fas fa-angle-right"></i>
            </a>
            <!-- Nút về trang cuối -->
            <a href="?page=<?php echo $total_pages; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="px-3 py-2 bg-white border border-gray-300 text-sm leading-5 font-medium rounded-r-md text-gray-700 hover:text-gray-500 hover:bg-gray-50">
                <i class="fas fa-angle-double-right"></i>
            </a>
            <?php endif; ?>
        </nav>
    </div>
    
    <div class="mt-3 text-center text-sm text-gray-600 mb-6">
        Hiển thị <?php echo min(($page-1)*$limit+1, $total_contacts); ?> - <?php echo min($page*$limit, $total_contacts); ?> trên tổng số <?php echo $total_contacts; ?> liên hệ
    </div>
    <?php endif; ?>
</div>

<script>
function refreshPage() {
    window.location.reload();
}
</script>

            </main>
        </div>
    </div>
</body>
</html>