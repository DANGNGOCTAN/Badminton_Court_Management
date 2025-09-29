<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Xử lý thêm/sửa/xóa thông báo
$message = '';
$error = '';

// Lấy thông tin về thông báo hiện tại
function getPromotions() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM promotion ORDER BY promotion_id DESC");
    return $stmt->fetchAll();
}

function getPromotionById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM promotion WHERE promotion_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// XỬ LÝ CÁC HÀNH ĐỘNG FORM
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Xử lý thêm mới
    if (isset($_POST['add_promotion'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $status = isset($_POST['status']) ? 1 : 0;
        
        // Validate
        if (empty($title) || empty($description) || empty($start_date) || empty($end_date)) {
            $error = "Vui lòng điền đầy đủ thông tin";
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO promotion (title, description, start_date, end_date, status) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $description, $start_date, $end_date, $status]);
                $message = "Đã thêm thông báo mới thành công";
            } catch (Exception $e) {
                $error = "Lỗi: " . $e->getMessage();
            }
        }
    }
    
    // Xử lý cập nhật
    if (isset($_POST['update_promotion'])) {
        $promotion_id = $_POST['promotion_id'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $status = isset($_POST['status']) ? 1 : 0;
        
        // Validate
        if (empty($promotion_id) || empty($title) || empty($description) || empty($start_date) || empty($end_date)) {
            $error = "Vui lòng điền đầy đủ thông tin";
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE promotion 
                    SET title = ?, description = ?, start_date = ?, end_date = ?, status = ?
                    WHERE promotion_id = ?
                ");
                $stmt->execute([$title, $description, $start_date, $end_date, $status, $promotion_id]);
                $message = "Đã cập nhật thông báo thành công";
            } catch (Exception $e) {
                $error = "Lỗi: " . $e->getMessage();
            }
        }
    }
    
    // Xử lý xóa
    if (isset($_POST['delete_promotion'])) {
        $promotion_id = $_POST['promotion_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM promotion WHERE promotion_id = ?");
            $stmt->execute([$promotion_id]);
            $message = "Đã xóa thông báo thành công";
        } catch (Exception $e) {
            $error = "Lỗi: " . $e->getMessage();
        }
    }
}

// Lấy thông báo để chỉnh sửa nếu có ID được truyền vào
$editPromotion = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editPromotion = getPromotionById($_GET['edit']);
}

// Lấy danh sách các thông báo
$promotions = getPromotions();

// Chuẩn bị nội dung cho template
$page_title = "Quản lý Thông Báo";

// Bắt đầu buffer để lưu nội dung
ob_start();
?>

<!-- Main Content -->
<div class="container-fluid">
    <h1 class="h3 mb-2 text-gray-800">Quản lý Thông Báo Chạy</h1>
    <p class="mb-4">Quản lý các thông báo sẽ xuất hiện trên banner chạy ở trang chủ</p>

    <?php if(!empty($message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <span class="font-bold">Thành công!</span>
            <span><?php echo $message; ?></span>
        </div>
    <?php endif; ?>
    
    <?php if(!empty($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <span class="font-bold">Lỗi!</span>
            <span><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <!-- Form thêm/sửa thông báo -->
    <div class="bg-white rounded-lg shadow-sm mb-6">
        <div class="bg-blue-600 text-white px-4 py-3 rounded-t-lg">
            <i class="fas fa-bullhorn me-1"></i>
            <?php echo $editPromotion ? 'Chỉnh sửa thông báo' : 'Thêm thông báo mới'; ?>
        </div>
        <div class="p-4">
            <form method="post" action="">
                <?php if($editPromotion): ?>
                    <input type="hidden" name="promotion_id" value="<?php echo $editPromotion['promotion_id']; ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                    <div class="md:col-span-3">
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Tiêu đề thông báo</label>
                        <input type="text" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" 
                            id="title" name="title" 
                            value="<?php echo $editPromotion ? htmlspecialchars($editPromotion['title']) : ''; ?>" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Trạng thái</label>
                        <label class="inline-flex items-center mt-3 cursor-pointer">
                            <input type="checkbox" class="form-checkbox h-5 w-5 text-blue-600 rounded focus:ring-blue-500" 
                                id="status" name="status" 
                                <?php echo (!$editPromotion || $editPromotion['status'] == 1) ? 'checked' : ''; ?>>
                            <span class="ml-2">Hiển thị thông báo</span>
                        </label>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Nội dung thông báo</label>
                    <input type="text" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" 
                        id="description" name="description" 
                        value="<?php echo $editPromotion ? htmlspecialchars($editPromotion['description']) : ''; ?>" required>
                    <p class="mt-1 text-xs text-gray-500">Nội dung sẽ hiển thị trên banner chạy ở trang chủ</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">Ngày bắt đầu</label>
                        <input type="datetime-local" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" 
                            id="start_date" name="start_date" 
                            value="<?php echo $editPromotion ? date('Y-m-d\TH:i', strtotime($editPromotion['start_date'])) : date('Y-m-d\TH:i'); ?>" required>
                    </div>
                    
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">Ngày kết thúc</label>
                        <input type="datetime-local" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" 
                            id="end_date" name="end_date" 
                            value="<?php echo $editPromotion ? date('Y-m-d\TH:i', strtotime($editPromotion['end_date'])) : date('Y-m-d\TH:i', strtotime('+30 days')); ?>" required>
                    </div>
                </div>
                
                <div class="flex justify-center mt-4">
                    <?php if($editPromotion): ?>
                        <button type="submit" name="update_promotion" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                            <i class="fas fa-save mr-1"></i> Cập nhật thông báo
                        </button>
                        <a href="promotions.php" class="ml-2 px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300 focus:outline-none focus:ring focus:ring-gray-500 focus:ring-opacity-50">
                            <i class="fas fa-times mr-1"></i> Hủy
                        </a>
                    <?php else: ?>
                        <button type="submit" name="add_promotion" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring focus:ring-green-500 focus:ring-opacity-50">
                            <i class="fas fa-plus mr-1"></i> Thêm thông báo mới
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Bảng danh sách thông báo -->
    <div class="bg-white rounded-lg shadow-sm">
        <div class="bg-blue-600 text-white px-4 py-3 rounded-t-lg">
            <i class="fas fa-table mr-1"></i>
            Danh sách thông báo
        </div>
        <div class="p-4">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-600 uppercase" style="width: 5%">ID</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-600 uppercase" style="width: 15%">Tiêu đề</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-600 uppercase" style="width: 25%">Nội dung</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-600 uppercase" style="width: 15%">Ngày bắt đầu</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-600 uppercase" style="width: 15%">Ngày kết thúc</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-600 uppercase" style="width: 10%">Trạng thái</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-600 uppercase" style="width: 15%">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach($promotions as $promo): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-center whitespace-nowrap"><?php echo $promo['promotion_id']; ?></td>
                                <td class="px-4 py-3 whitespace-nowrap font-medium"><?php echo htmlspecialchars($promo['title']); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($promo['description']); ?></td>
                                <td class="px-4 py-3 whitespace-nowrap"><?php echo date('d/m/Y H:i', strtotime($promo['start_date'])); ?></td>
                                <td class="px-4 py-3 whitespace-nowrap"><?php echo date('d/m/Y H:i', strtotime($promo['end_date'])); ?></td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $promo['status'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo $promo['status'] ? 'Đang hiển thị' : 'Ẩn'; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <a href="promotions.php?edit=<?php echo $promo['promotion_id']; ?>" class="inline-flex items-center px-2 py-1 text-xs font-medium text-white bg-blue-600 rounded hover:bg-blue-700">
                                        <i class="fas fa-edit mr-1"></i> Sửa
                                    </a>
                                    <button type="button" class="inline-flex items-center px-2 py-1 text-xs font-medium text-white bg-red-600 rounded hover:bg-red-700 ml-1" 
                                        onclick="document.getElementById('deleteModal<?php echo $promo['promotion_id']; ?>').style.display='block'">
                                        <i class="fas fa-trash mr-1"></i> Xóa
                                    </button>
                                    
                                    <!-- Modal Xác nhận xóa -->
                                    <div id="deleteModal<?php echo $promo['promotion_id']; ?>" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
                                        <div class="bg-white rounded-lg overflow-hidden shadow-xl max-w-md w-full">
                                            <div class="bg-red-600 text-white px-4 py-3">
                                                <h5 class="text-lg font-medium flex items-center">
                                                    <i class="fas fa-exclamation-triangle mr-2"></i> Xác nhận xóa
                                                </h5>
                                            </div>
                                            <div class="p-4">
                                                <p>Bạn có chắc chắn muốn xóa thông báo:</p>
                                                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-3 my-3">
                                                    <p class="font-bold"><?php echo htmlspecialchars($promo['title']); ?></p>
                                                    <p class="text-sm"><?php echo htmlspecialchars($promo['description']); ?></p>
                                                </div>
                                                <p class="text-red-600 text-sm"><i class="fas fa-exclamation-circle mr-1"></i> Hành động này không thể hoàn tác!</p>
                                            </div>
                                            <div class="bg-gray-50 px-4 py-3 flex justify-end">
                                                <button type="button" class="px-3 py-1 bg-gray-200 text-gray-800 rounded-md mr-2"
                                                    onclick="document.getElementById('deleteModal<?php echo $promo['promotion_id']; ?>').style.display='none'">
                                                    <i class="fas fa-times mr-1"></i> Hủy
                                                </button>
                                                <form method="post" class="inline">
                                                    <input type="hidden" name="promotion_id" value="<?php echo $promo['promotion_id']; ?>">
                                                    <button type="submit" name="delete_promotion" class="px-3 py-1 bg-red-600 text-white rounded-md">
                                                        <i class="fas fa-trash mr-1"></i> Xóa
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($promotions)): ?>
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center">
                                    <div class="flex flex-col items-center justify-center text-gray-500">
                                        <i class="fas fa-info-circle text-3xl mb-2"></i>
                                        <p>Không có thông báo nào</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Script cho modal xác nhận xóa -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Đóng modal khi nhấn ra ngoài vùng modal
    window.onclick = function(event) {
        var modals = document.querySelectorAll('.modal');
        modals.forEach(function(modal) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        });
    }
});
</script>

<?php
// Kết thúc buffer và lấy nội dung
$content = ob_get_clean();

// Đặt tiêu đề trang
$page_title = "Quản lý Thông Báo Chạy";

// Bao gồm template với nội dung đã tạo
include 'template.php';
?>
