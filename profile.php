<?php
session_start();
require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$page_title = 'Hồ sơ cá nhân - HP Badminton';
$success_message = '';
$error_message = '';

// Xử lý cập nhật hồ sơ
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    
    // Xử lý upload avatar
    $user_image = $_SESSION['user_image']; // Giữ nguyên avatar cũ nếu không upload mới
    
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['avatar']['type'], $allowed_types) && $_FILES['avatar']['size'] <= $max_size) {
            $upload_dir = 'assets/images/avatars/';
            $file_extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $new_filename = 'user_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
                $user_image = $new_filename;
                $_SESSION['user_image'] = $new_filename;
            } else {
                $error_message = 'Không thể upload file. Vui lòng thử lại!';
            }
        } else {
            $error_message = 'File không hợp lệ. Chỉ chấp nhận JPG, PNG, GIF và kích thước tối đa 5MB!';
        }
    }
    
    if (empty($error_message)) {
        try {
            $stmt = $pdo->prepare("UPDATE account SET email = ?, phone = ?, user_image = ? WHERE account_id = ?");
            $stmt->execute([$email, $phone, $user_image, $_SESSION['user_id']]);
            
            $_SESSION['email'] = $email;
            $success_message = 'Cập nhật hồ sơ thành công!';
        } catch (PDOException $e) {
            $error_message = 'Có lỗi xảy ra. Vui lòng thử lại!';
        }
    }
}

// Lấy thông tin người dùng
$stmt = $pdo->prepare("SELECT * FROM account WHERE account_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Profile page specific styles */
        .profile-main-content {
            background: #f8f9fa;
            min-height: calc(100vh - 400px);
            padding: 20px 0;
        }
        
        .profile-container {
            max-width: 800px;
            margin: 2rem auto;
        }
        
        .avatar-section {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .avatar-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #4ecdc4;
            margin-bottom: 1rem;
        }
        
        .avatar-upload {
            position: relative;
            display: inline-block;
        }
        
        .avatar-upload input[type=file] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .avatar-upload-label {
            background: #4ecdc4;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .avatar-upload-label:hover {
            background: #3db8b0;
        }
        
        .form-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
        }
        
        .form-control:focus {
            border-color: #4ecdc4;
            box-shadow: 0 0 0 0.2rem rgba(78, 205, 196, 0.25);
        }
        
        .btn-primary {
            background: #4ecdc4;
            border-color: #4ecdc4;
        }
        
        .btn-primary:hover {
            background: #3db8b0;
            border-color: #3db8b0;
        }
        
        /* Page title styling */
        .profile-page-title {
            color: #333;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 30px;
            text-align: center;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="profile-main-content">
        <div class="container">
            <div class="profile-container">
                <h2 class="profile-page-title">
                    <i class="fas fa-user-edit"></i> Hồ Sơ Cá Nhân
                </h2>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-section">
                    <!-- Avatar Section -->
                    <div class="avatar-section">
                        <img src="assets/images/avatars/<?php echo $user['user_image']; ?>" 
                             alt="Avatar" 
                             class="avatar-preview"
                             onerror="this.src='assets/images/avatars/user_default.png'">
                        
                        <div class="avatar-upload">
                            <label class="avatar-upload-label">
                                <i class="fas fa-camera"></i> Thay đổi avatar
                                <input type="file" name="avatar" accept="image/*" onchange="previewImage(this)">
                            </label>
                        </div>
                    </div>
                    
                    <!-- Form Fields -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Tên đăng nhập</label>
                            <input type="text" class="form-control" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                            <small class="text-muted">Không thể thay đổi tên đăng nhập</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Số điện thoại</label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">Vai trò</label>
                            <input type="text" class="form-control" id="role" value="<?php echo $_SESSION['role'] == 'admin' ? 'Quản trị viên' : 'Khách hàng'; ?>" readonly>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="created_at" class="form-label">Ngày tham gia</label>
                            <input type="text" class="form-control" id="created_at" value="<?php echo date('d/m/Y', strtotime($user['created_at'])); ?>" readonly>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Trạng thái</label>
                            <input type="text" class="form-control" id="status" value="<?php echo $user['status'] ? 'Hoạt động' : 'Bị khóa'; ?>" readonly>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save"></i> Cập nhật hồ sơ
                        </button>
                        <a href="index.php" class="btn btn-secondary btn-lg ms-2">
                            <i class="fas fa-arrow-left"></i> Quay lại
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/home.js"></script>
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.querySelector('.avatar-preview').src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
