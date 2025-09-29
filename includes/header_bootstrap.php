<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - HP Badminton' : 'HP Badminton'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Bootstrap Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="assets/images/logobad.png" alt="Logo" height="40" class="me-2">
                <span class="fw-bold">HP Badminton</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home"></i> Trang chủ
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my_bookings.php">
                            <i class="fas fa-calendar-check"></i> Đặt sân của tôi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="court_rating.php">
                            <i class="fas fa-star"></i> Đánh giá
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">
                            <i class="fas fa-envelope"></i> Liên hệ
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <img src="assets/images/avatars/<?php echo isset($_SESSION['user_image']) ? $_SESSION['user_image'] : 'user_default.png'; ?>" 
                                     alt="<?php echo $_SESSION['username']; ?>" 
                                     onerror="this.src='assets/images/avatars/user_default.png'"
                                     class="rounded-circle me-2" width="30" height="30">
                                <span><?php echo $_SESSION['username']; ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <div class="dropdown-header">
                                        <div class="d-flex align-items-center">
                                            <img src="assets/images/avatars/<?php echo isset($_SESSION['user_image']) ? $_SESSION['user_image'] : 'user_default.png'; ?>" 
                                                 alt="<?php echo $_SESSION['username']; ?>" 
                                                 onerror="this.src='assets/images/avatars/user_default.png'"
                                                 class="rounded-circle me-2" width="40" height="40">
                                            <div>
                                                <div class="fw-bold"><?php echo $_SESSION['username']; ?></div>
                                                <small class="text-muted"><?php echo $_SESSION['email']; ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="my_bookings.php">
                                        <i class="fas fa-calendar-check me-2"></i> Đặt sân của tôi
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="profile.php">
                                        <i class="fas fa-user-edit me-2"></i> Hồ sơ cá nhân
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="court_rating.php">
                                        <i class="fas fa-star me-2"></i> Đánh giá sân
                                    </a>
                                </li>
                                <?php if($_SESSION['role'] == 'admin'): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="admin/">
                                        <i class="fas fa-cog me-2"></i> Quản lý hệ thống
                                    </a>
                                </li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i> Đăng xuất
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="fas fa-sign-in-alt"></i> Đăng nhập
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>