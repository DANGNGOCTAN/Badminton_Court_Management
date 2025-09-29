<?php
session_start();
require_once '../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$contact_id = $_GET['id'] ?? null;
if (!$contact_id) {
    header('Location: contacts.php');
    exit();
}

$page_title = 'Chi tiết liên hệ';

// Xử lý phản hồi
$message = '';
$message_type = '';

if ($_POST && isset($_POST['action'])) {
    if ($_POST['action'] === 'reply') {
        $admin_reply = trim($_POST['admin_reply'] ?? '');
        
        if (!empty($admin_reply)) {
            try {
                $sql = "UPDATE contact SET 
                        admin_reply = ?, 
                        replied_by = ?, 
                        replied_at = NOW(), 
                        status = 'replied',
                        updated_at = NOW()
                        WHERE contact_id = ?";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$admin_reply, $_SESSION['user_id'], $contact_id]);
                
                $message = 'Phản hồi đã được gửi thành công!';
                $message_type = 'success';
                
            } catch (PDOException $e) {
                $message = 'Có lỗi xảy ra khi gửi phản hồi: ' . $e->getMessage();
                $message_type = 'error';
            }
        } else {
            $message = 'Vui lòng nhập nội dung phản hồi.';
            $message_type = 'error';
        }
    }
    
    if ($_POST['action'] === 'mark_read') {
        $sql = "UPDATE contact SET status = 'read', updated_at = NOW() WHERE contact_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$contact_id]);
        
        $message = 'Đã đánh dấu là đã đọc.';
        $message_type = 'success';
    }
}

// Lấy thông tin liên hệ
$sql = "SELECT c.*, 
               a.username, a.username as account_name, a.email as account_email,
               admin_a.username as replied_by_username, admin_a.username as replied_by_name
        FROM contact c 
        LEFT JOIN account a ON c.account_id = a.account_id
        LEFT JOIN account admin_a ON c.replied_by = admin_a.account_id
        WHERE c.contact_id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$contact_id]);
$contact = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contact) {
    header('Location: contacts.php');
    exit();
}

// Đánh dấu đã đọc nếu còn là new
if ($contact['status'] === 'new') {
    $sql = "UPDATE contact SET status = 'read', updated_at = NOW() WHERE contact_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$contact_id]);
    $contact['status'] = 'read';
}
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
        .alert-success {
            background-color: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
        }
        .alert-error {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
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
            <h1 class="text-2xl font-bold text-gray-800">Chi tiết liên hệ #<?php echo $contact['contact_id']; ?></h1>
            <p class="text-gray-600">Xem và phản hồi tin nhắn liên hệ</p>
        </div>
        <div class="flex space-x-3">
            <a href="contacts.php" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg">
                <i class="fas fa-arrow-left mr-2"></i>Quay lại
            </a>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="mb-6">
        <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?> p-4 rounded-lg">
            <?php echo htmlspecialchars($message); ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Thông tin liên hệ -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                <div class="flex justify-between items-start mb-4">
                    <h2 class="text-lg font-semibold text-gray-800">Thông tin tin nhắn</h2>
                    <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full 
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
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Chủ đề</label>
                        <p class="text-lg font-medium text-gray-900"><?php echo htmlspecialchars($contact['subject']); ?></p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nội dung tin nhắn</label>
                        <div class="bg-gray-50 rounded-lg p-4">
                            <p class="text-gray-800 whitespace-pre-wrap"><?php echo htmlspecialchars($contact['message']); ?></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-4 border-t">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Thời gian gửi</label>
                            <p class="text-gray-800"><?php echo date('d/m/Y H:i:s', strtotime($contact['created_at'])); ?></p>
                        </div>
                        <?php if ($contact['updated_at'] && $contact['updated_at'] !== $contact['created_at']): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Cập nhật lần cuối</label>
                            <p class="text-gray-800"><?php echo date('d/m/Y H:i:s', strtotime($contact['updated_at'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Phản hồi hiện tại -->
            <?php if ($contact['admin_reply']): ?>
            <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Phản hồi đã gửi</h2>
                <div class="bg-blue-50 rounded-lg p-4">
                    <p class="text-gray-800 whitespace-pre-wrap"><?php echo htmlspecialchars($contact['admin_reply']); ?></p>
                </div>
                <div class="mt-3 text-sm text-gray-600">
                    <i class="fas fa-user mr-1"></i>
                    Phản hồi bởi: <strong><?php echo htmlspecialchars($contact['replied_by_name'] ?? 'Admin'); ?></strong>
                    <?php if ($contact['replied_at']): ?>
                        vào <?php echo date('d/m/Y H:i:s', strtotime($contact['replied_at'])); ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Form phản hồi -->
            <div class="bg-white rounded-lg shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    <?php echo $contact['admin_reply'] ? 'Cập nhật phản hồi' : 'Gửi phản hồi'; ?>
                </h2>
                <form method="POST">
                    <input type="hidden" name="action" value="reply">
                    <div class="mb-4">
                        <label for="admin_reply" class="block text-sm font-medium text-gray-700 mb-2">Nội dung phản hồi</label>
                        <textarea id="admin_reply" name="admin_reply" rows="6" 
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Nhập nội dung phản hồi cho khách hàng..."><?php echo htmlspecialchars($contact['admin_reply'] ?? ''); ?></textarea>
                    </div>
                    <div class="flex space-x-3">
                        <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg">
                            <i class="fas fa-paper-plane mr-2"></i>
                            <?php echo $contact['admin_reply'] ? 'Cập nhật phản hồi' : 'Gửi phản hồi'; ?>
                        </button>
                        <?php if ($contact['status'] !== 'read' && !$contact['admin_reply']): ?>
                        <button type="submit" name="action" value="mark_read" class="bg-yellow-500 hover:bg-yellow-600 text-white px-6 py-2 rounded-lg">
                            <i class="fas fa-eye mr-2"></i>Đánh dấu đã đọc
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sidebar thông tin người gửi -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Thông tin người gửi</h2>
                
                <div class="text-center mb-4">
                    <div class="w-16 h-16 bg-gray-300 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-user text-2xl text-gray-600"></i>
                    </div>
                    <h3 class="font-medium text-gray-900"><?php echo htmlspecialchars($contact['name']); ?></h3>
                    <?php if ($contact['account_name']): ?>
                        <p class="text-sm text-blue-600">Thành viên: <?php echo htmlspecialchars($contact['account_name']); ?></p>
                    <?php else: ?>
                        <p class="text-sm text-gray-500">Khách vãng lai</p>
                    <?php endif; ?>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-envelope text-gray-400 w-5"></i>
                        <div>
                            <p class="text-sm text-gray-600">Email</p>
                            <p class="font-medium"><?php echo htmlspecialchars($contact['email']); ?></p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-3">
                        <i class="fas fa-phone text-gray-400 w-5"></i>
                        <div>
                            <p class="text-sm text-gray-600">Số điện thoại</p>
                            <p class="font-medium"><?php echo htmlspecialchars($contact['phone']); ?></p>
                        </div>
                    </div>

                    <?php if ($contact['account_id']): ?>
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-id-card text-gray-400 w-5"></i>
                        <div>
                            <p class="text-sm text-gray-600">ID tài khoản</p>
                            <p class="font-medium">#<?php echo $contact['account_id']; ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Hành động nhanh -->
                <div class="mt-6 pt-6 border-t">
                    <h4 class="font-medium text-gray-800 mb-3">Hành động nhanh</h4>
                    <div class="space-y-2">
                        <a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>" 
                           class="w-full bg-blue-50 hover:bg-blue-100 text-blue-700 px-3 py-2 rounded-lg text-sm flex items-center">
                            <i class="fas fa-external-link-alt mr-2"></i>Gửi email trực tiếp
                        </a>
                        
                        <?php if ($contact['account_id']): ?>
                        <a href="users.php?search=<?php echo $contact['account_id']; ?>" 
                           class="w-full bg-green-50 hover:bg-green-100 text-green-700 px-3 py-2 rounded-lg text-sm flex items-center">
                            <i class="fas fa-user-cog mr-2"></i>Xem tài khoản
                        </a>
                        <?php endif; ?>
                        
                        <form method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa liên hệ này?')" class="w-full">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="w-full bg-red-50 hover:bg-red-100 text-red-700 px-3 py-2 rounded-lg text-sm flex items-center">
                                <i class="fas fa-trash mr-2"></i>Xóa liên hệ
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

            </main>
        </div>
    </div>
</body>
</html>