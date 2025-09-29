<!-- Header -->
<header class="header">
  <div class="container">
    <div class="nav-brand">
      <img src="./assets/images/logobad.png" alt="Logo">
    </div>
    <nav class="nav-menu">
      <a href="index.php" class="nav-link active">Trang chủ</a>
      <a href="#booking-section" class="nav-link" onclick="scrollToBooking(event)">Đặt sân</a>
      <a href="#" class="nav-link">Đăng ký giao lưu</a>
      <a href="#notification-section" class="nav-link" onclick="scrollToActivities(event)">Hoạt động sân</a>
      <a href="#customer-reviews" class="nav-link" onclick="scrollToReviews(event)">Đánh giá</a>
      <a href="#contact-section" class="nav-link" onclick="scrollToContact(event)">Liên hệ</a>
    </nav>
    <div class="nav-actions">
      <?php if(isset($_SESSION['user_id'])): ?>
        <div class="user-avatar-dropdown">
          <div class="user-avatar" onclick="toggleUserDropdown()">
            <img src="assets/images/avatars/<?php echo isset($_SESSION['user_image']) ? $_SESSION['user_image'] : 'user_default.png'; ?>" alt="<?php echo $_SESSION['username']; ?>" onerror="this.src='assets/images/avatars/user_default.png'">
            <span class="username"><?php echo $_SESSION['username']; ?></span>
            <i class="fas fa-chevron-down dropdown-arrow"></i>
          </div>
          <div class="user-dropdown" id="userDropdown">
            <div class="dropdown-header">
              <img src="assets/images/avatars/<?php echo isset($_SESSION['user_image']) ? $_SESSION['user_image'] : 'user_default.png'; ?>" alt="<?php echo $_SESSION['username']; ?>" onerror="this.src='assets/images/avatars/user_default.png'">
              <div class="user-info">
                <span class="user-name"><?php echo $_SESSION['username']; ?></span>
                <span class="user-email"><?php echo $_SESSION['email']; ?></span>
              </div>
            </div>
            <div class="dropdown-divider"></div>
            <a href="my_bookings.php" class="dropdown-item">
              <i class="fas fa-calendar-check"></i>
              Đặt sân của tôi
            </a>
            <a href="profile.php" class="dropdown-item">
              <i class="fas fa-user-edit"></i>
              Hồ sơ cá nhân
            </a>
            <a href="court_rating.php" class="dropdown-item">
              <i class="fas fa-star"></i>
              Đánh giá sân
            </a>
            <?php if($_SESSION['role'] == 'admin'): ?>
            <a href="admin/" class="dropdown-item">
              <i class="fas fa-cog"></i>
              Quản lý hệ thống
            </a>
            <?php endif; ?>
            <div class="dropdown-divider"></div>
            <a href="logout.php" class="dropdown-item">
              <i class="fas fa-sign-out-alt"></i>
              Đăng xuất
            </a>
          </div>
        </div>
      <?php else: ?>
        <button class="btn-login" onclick="window.location.href='login.php'">
          <i class="fas fa-sign-in-alt"></i>Đăng nhập
        </button>
      <?php endif; ?>
    </div>
  </div>
</header>