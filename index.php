<?php
// Cấu hình session để hoạt động tốt với redirect từ VNPay
ini_set('session.cookie_lifetime', 86400); // 1 ngày
ini_set('session.gc_maxlifetime', 86400);  // 1 ngày
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
session_start();

require_once 'includes/data_functions.php';

// Lấy dữ liệu từ database
$courts = getCourtInfo(); // Sân available cho booking
$allCourts = getCourtsForDisplay(); // Tất cả sân để hiển thị
$bookingStats = getBookingStats();
$customerReviews = getCustomerReviews();
$activePromotion = getActivePromotions();
$averageRating = getAverageRating();
$generalStats = getGeneralStats();
$courtActivities = getCourtActivities(); // Lấy hoạt động của sân

// Lấy thông tin phone và avatar từ database nếu user đã đăng nhập
if (isset($_SESSION['user_id'])) {
    require_once 'config/database.php';
    $stmt = $pdo->prepare("SELECT phone, user_image FROM account WHERE account_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($userData) {
        $_SESSION['phone'] = $userData['phone'];
        // Đảm bảo rằng user_image luôn được thiết lập
        if (!isset($_SESSION['user_image']) || empty($_SESSION['user_image'])) {
            $_SESSION['user_image'] = $userData['user_image'] ?: 'user_default.png';
        }
    }
}

// Check for pending booking after login
$pendingBooking = null;
if (isset($_SESSION['pending_booking'])) {
    $pendingBooking = $_SESSION['pending_booking'];
    unset($_SESSION['pending_booking']); // Clear it after use
}

// Check for booking success
$bookingSuccess = null;
if (isset($_SESSION['booking_success'])) {
    $bookingSuccess = $_SESSION['booking_success'];
    unset($_SESSION['booking_success']); // Clear it after use
    // Also clear any existing booking errors when successful
    if (isset($_SESSION['booking_errors'])) {
        unset($_SESSION['booking_errors']);
    }
}

// Tính toán thống kê đặt sân theo giờ
$hourlyStats = [];
for ($i = 5; $i <= 22; $i++) {
    $hourlyStats[$i] = 0;
}

foreach ($bookingStats as $stat) {
    $hourlyStats[$stat['hour']] = $stat['booking_count'];
}

// Tìm giờ cao điểm
$peakHour = array_keys($hourlyStats, max($hourlyStats))[0];
$peakCount = max($hourlyStats);

// Lấy thông tin sân đầu tiên làm mặc định (ưu tiên sân available)
$defaultCourt = !empty($courts) ? $courts[0] : (!empty($allCourts) ? $allCourts[0] : null);

// Tải cấu hình giá theo khung giờ cho từng sân
try {
    require_once 'config/database.php';
    $pricingStmt = $pdo->query("SELECT court_id, start_time, end_time, price_per_hour FROM court_time_price ORDER BY start_time");
    $courtTimePricing = [];
    while ($row = $pricingStmt->fetch(PDO::FETCH_ASSOC)) {
        $courtId = (string)$row['court_id'];
        if (!isset($courtTimePricing[$courtId])) {
            $courtTimePricing[$courtId] = [];
        }
        $courtTimePricing[$courtId][] = [
            'start_time' => substr($row['start_time'], 0, 5),
            'end_time' => substr($row['end_time'], 0, 5),
            'price_per_hour' => (float)$row['price_per_hour']
        ];
    }
} catch (Exception $e) {
    $courtTimePricing = [];
}

// Xử lý form liên hệ
$contact_message = '';
$contact_message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['contact_form'])) {
    $contact_name = trim($_POST['name'] ?? '');
    $contact_email = trim($_POST['email'] ?? '');
    $contact_phone = trim($_POST['phone'] ?? '');
    $contact_subject = trim($_POST['subject'] ?? '');
    $contact_message_content = trim($_POST['message'] ?? '');
    
    // Validation
    $contact_errors = [];
    
    if (empty($contact_name)) {
        $contact_errors[] = 'Vui lòng nhập họ tên';
    }
    
    if (empty($contact_email)) {
        $contact_errors[] = 'Vui lòng nhập email';
    } elseif (!filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
        $contact_errors[] = 'Email không hợp lệ';
    }
    
    if (empty($contact_phone)) {
        $contact_errors[] = 'Vui lòng nhập số điện thoại';
    }
    
    if (empty($contact_subject)) {
        $contact_errors[] = 'Vui lòng nhập chủ đề';
    }
    
    if (empty($contact_message_content)) {
        $contact_errors[] = 'Vui lòng nhập nội dung tin nhắn';
    }
    
    if (empty($contact_errors)) {
        try {
            $sql = "INSERT INTO contact (account_id, name, email, phone, subject, message, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, 'new', NOW())";
            
            $stmt = $pdo->prepare($sql);
            $account_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
            
            $stmt->execute([$account_id, $contact_name, $contact_email, $contact_phone, $contact_subject, $contact_message_content]);
            
            $contact_message = 'Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi trong thời gian sớm nhất.';
            $contact_message_type = 'success';
            
            // Reset form
            $contact_name = $contact_email = $contact_phone = $contact_subject = $contact_message_content = '';
            
        } catch (PDOException $e) {
            $contact_message = 'Có lỗi xảy ra khi gửi tin nhắn. Vui lòng thử lại.';
            $contact_message_type = 'error';
        }
    } else {
        $contact_message = implode('<br>', $contact_errors);
        $contact_message_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HP Badminton - Đặt sân cầu lông</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/home.css">
</head>
<body>
  <?php include 'includes/header.php'; ?>

  <!-- Notification Banner -->
  <?php if ($activePromotion): ?>
  <div class="notification-banner">
    <div class="container">
      <div class="notification-content">
        <i class="fas fa-bullhorn notification-icon"></i>
        <span>🎉 <?php echo htmlspecialchars($activePromotion['title']); ?>: <?php echo htmlspecialchars($activePromotion['description']); ?></span>
        <i class="fas fa-fire notification-icon"></i>
      </div>
    </div>
  </div>
  <?php else: ?>
    <!-- Default banner if no active promotion -->
    <div class="notification-banner">
      <div class="container">
        <div class="notification-content">
          <i class="fas fa-bullhorn notification-icon"></i>
          <span>Chào mừng đến với HP Badminton - Nơi thỏa mãn đam mê cầu lông của bạn!</span>
          <i class="fas fa-fire notification-icon"></i>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Main Content -->
  <main class="main-content">
    <div class="container">
      <!-- Location Info -->
      <div class="location-info">
        <div class="location-text">
          <i class="fas fa-map-marker-alt"></i>
          <span>Đặng Ngọc Tân, Phú Lợi, Thủ Dầu Một, Bình Dương</span>
        </div>
        <div class="rating-info">
          <span>Đánh giá: <?php echo number_format($averageRating['avg_rating'], 1); ?>/5</span>
          <div class="stars">
            <?php 
            $rating = round($averageRating['avg_rating']);
            for ($i = 1; $i <= 5; $i++) {
                if ($i <= $rating) {
                    echo '<i class="fas fa-star"></i>';
                } else {
                    echo '<i class="far fa-star"></i>';
                }
            }
            ?>
          </div>
          <span>(<?php echo $averageRating['total_reviews']; ?> đánh giá)</span>
          <div class="action-icons">
            <i class="fas fa-cog"></i>
            <i class="fas fa-heart"></i>
            <i class="fas fa-bell"></i>
          </div>
        </div>
      </div>

      <!-- Content Wrapper -->
      <div class="content-wrapper">
        <!-- Image Gallery -->
        <div class="image-gallery">
          <div class="main-image">
            <img src="./assets/images/banner4.png" alt="Sân cầu lông chính">
          </div>
          <div class="thumbnail-grid">
            <div class="thumbnail">
              <img src="./assets/images/banner5.png" alt="Hình ảnh sân 1">
            </div>
            <div class="thumbnail">
              <img src="./assets/images/banner5.png" alt="Hình ảnh sân 2">
            </div>
            <div class="thumbnail">
              <img src="./assets/images/banner5.png" alt="Hình ảnh sân 3">
            </div>
          </div>
        </div>

        <!-- Court Information -->
        <div class="court-info">
          <div class="info-card">
            <h3>Thông tin sân</h3>
            <div class="info-row">
              <span class="label">Giờ mở cửa:</span>
              <span class="value">5h - 22h</span>
            </div>
                         <div class="info-row">
               <span class="label">Tổng số sân:</span>
               <span class="value"><?php echo $generalStats['total_courts']; ?> sân</span>
             </div>
             <div class="info-row">
               <span class="label">Giá sân:</span>
               <span class="value price">
                 <?php 
                 // Tính khoảng giá chung từ bảng court_time_price
                 if (!empty($courtTimePricing)) {
                     $allPrices = [];
                     foreach ($courtTimePricing as $rules) {
                         foreach ($rules as $rule) {
                             $allPrices[] = $rule['price_per_hour'];
                         }
                     }
                     if (!empty($allPrices)) {
                         echo number_format(min($allPrices)) . 'đ - ' . number_format(max($allPrices)) . 'đ';
                     } else {
                         echo 'Liên hệ';
                     }
                 } else {
                     echo 'Liên hệ';
                 }
                 ?>
               </span>
             </div>
             <div class="info-row">
               <span class="label">Giờ vàng (Giá ưu đãi):</span>
               <span class="value price">
                 <?php 
                 // Hiển thị giá giờ vàng là giá rẻ nhất từ cơ sở dữ liệu
                 if (!empty($courtTimePricing)) {
                     $allPrices = [];
                     foreach ($courtTimePricing as $rules) {
                         foreach ($rules as $rule) {
                             $allPrices[] = $rule['price_per_hour'];
                         }
                     }
                     if (!empty($allPrices)) {
                         $minPrice = min($allPrices);
                         echo number_format($minPrice) . 'đ <i class="fas fa-tags" style="color: #e74c3c; font-size: 0.8em; margin-left: 5px;" title="Giá ưu đãi"></i>';
                         
                         // Tìm khung giờ áp dụng giá thấp nhất
                         $goldenHours = [];
                         foreach ($courtTimePricing as $courtId => $rules) {
                             foreach ($rules as $rule) {
                                 if ($rule['price_per_hour'] == $minPrice) {
                                     $goldenHours[] = $rule['start_time'] . '-' . $rule['end_time'];
                                 }
                             }
                         }
                         // Lưu khung giờ vàng để sử dụng sau
                         $goldenHourRanges = !empty($goldenHours) ? implode(' và ', array_unique($goldenHours)) : '5h-8h và 11h-14h';
                     } else {
                         echo 'Liên hệ';
                     }
                 } else {
                     echo 'Liên hệ';
                     $goldenHourRanges = '5h-8h và 11h-14h'; // Mặc định nếu không có dữ liệu
                 }
                 
                 // Giữ lại logic cũ để tham khảo nếu cần
                 /*
                 if (!empty($courtTimePricing)) {
                     $allPrices = [];
                     foreach ($courtTimePricing as $rules) {
                         foreach ($rules as $rule) {
                             $allPrices[] = $rule['price_per_hour'];
                         }
                     }
                     if (!empty($allPrices)) {
                         echo number_format(min($allPrices)) . 'đ - ' . number_format(max($allPrices)) . 'đ';
                     } else {
                         echo 'Liên hệ';
                     }
                 } else {
                     echo 'Liên hệ';
                 }
                 */
                 ?>
               </span>
             </div>
             <div class="info-row" style="border-bottom: none; margin-top: -10px;">
               <small style="color: #e74c3c; font-style: italic; font-size: 0.8em;">* Áp dụng các khung giờ <?php echo $goldenHourRanges; ?></small>
             </div>

            <h4>Dịch vụ tiện ích</h4>
            <div class="amenities">
              <div class="amenity-row">
                <div class="amenity">
                  <i class="fas fa-wifi"></i>
                  <span>Wifi</span>
                </div>
                <div class="amenity">
                  <i class="fas fa-car"></i>
                  <span>Bãi đỗ xe oto</span>
                </div>
              </div>
              <div class="amenity-row">
                <div class="amenity">
                  <i class="fas fa-motorcycle"></i>
                  <span>Bãi đỗ xe máy</span>
                </div>
                <div class="amenity">
                  <i class="fas fa-tshirt"></i>
                  <span>Cửa hàng</span>
                </div>
              </div>
              <div class="amenity-row">
                <div class="amenity">
                  <i class="fas fa-ice-cream"></i>
                  <span>Trà đá</span>
                </div>
                <div class="amenity">
                  <i class="fas fa-shower"></i>
                  <span>Đồ ăn</span>
                </div>
              </div>
              <div class="amenity-row">
                <div class="amenity">
                  <i class="fas fa-tint"></i>
                  <span>Nước uống</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Booking Statistics -->
        <div class="booking-stats">
          <div class="stats-card">
            <h3>Thống kê đặt sân theo giờ</h3>
            <div class="chart-container">
              <div class="chart-bars" style="display: flex; align-items: flex-end; justify-content: space-between; height: 250px; padding: 0 10px; border-bottom: 2px solid #eee; border-left: 2px solid #eee;">
                <?php
                // Định nghĩa các khung thời gian theo yêu cầu
                $timeSlots = [
                    '5h-8h' => [5, 6, 7],
                    '8h-11h' => [8, 9, 10],
                    '11h-14h' => [11, 12, 13],
                    '14h-17h' => [14, 15, 16],
                    '17h-20h' => [17, 18, 19],
                    '20h-22h' => [20, 21]
                ];
                
                $maxCount = 0;
                $slotCounts = [];
                
                // Tính số lượng booking cho mỗi khung thời gian
                foreach ($timeSlots as $label => $hours) {
                    $count = 0;
                    foreach ($hours as $hour) {
                        if (isset($hourlyStats[$hour])) {
                            $count += $hourlyStats[$hour];
                        }
                    }
                    $slotCounts[$label] = $count;
                    if ($count > $maxCount) {
                        $maxCount = $count;
                    }
                }
                
                // Đảm bảo maxCount không bằng 0 để tránh chia cho 0
                if ($maxCount == 0) $maxCount = 1;
                
                foreach ($timeSlots as $label => $hours) {
                    $count = $slotCounts[$label];
                    $height = ($count / $maxCount) * 100;
                    
                    // Đảm bảo chiều cao tối thiểu để có thể nhìn thấy
                    if ($count > 0 && $height < 5) {
                        $height = 5;
                    }
                    ?>
                    <div class="chart-bar" style="display: flex; flex-direction: column; align-items: center; flex: 1; margin: 0 2px;">
                      <div class="bar" style="height: <?php echo $height; ?>% !important; background: linear-gradient(to top, #4ecdc4, #44a08d) !important; width: 100% !important; border-radius: 4px 4px 0 0 !important; min-height: <?php echo $height > 0 ? max($height * 2.5, 5) : 5; ?>px !important; position: relative !important; max-height: 100% !important;">
                        <span class="bar-value" style="position: absolute; top: -25px; left: 50%; transform: translateX(-50%); font-size: 0.8rem; font-weight: bold; color: #333;"><?php echo $count; ?></span>
                      </div>
                      <div class="time-label" style="margin-top: 8px; font-size: 0.8rem; color: #666; text-align: center;"><?php echo $label; ?></div>
                    </div>
                    <?php
                }
                ?>
              </div>
            </div>
            <div class="chart-legend">
              <div class="legend-item">
                <div class="legend-color"></div>
                <span>Số lượt đặt sân</span>
              </div>
              <div class="legend-item">
                <i class="fas fa-clock" style="color:#4ecdc4"></i>
                <span>Tổng thể</span>
              </div>
            </div>
            <div class="peak-hours">
              <h4><i class="fas fa-fire"></i> Giờ cao điểm</h4>
              <p>
                <?php 
                if ($peakCount > 0) {
                    echo $peakHour . 'h-' . ($peakHour + 1) . 'h: nhiều nhất với ' . $peakCount . ' lượt đặt sân tổng cộng';
                } else {
                    echo 'Chưa có dữ liệu đặt sân';
                }
                ?>
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Booking Section -->
      <div class="booking-section" id="booking-section">
        <div class="booking-container">
          
          <!-- Booking Form -->
          <div class="booking-form">
            <h3>
              Đặt sân theo yêu cầu
            </h3>
            
            <?php if(isset($_SESSION['user_id'])): ?>
              <!-- Form cho người dùng đã đăng nhập -->
              
              <!-- Hiển thị thông báo lỗi -->
              <?php if(isset($_SESSION['booking_errors'])): ?>
                <div class="alert alert-danger">
                  <i class="fas fa-exclamation-triangle"></i>
                  <strong>Lỗi:</strong>
                  <ul>
                    <?php foreach($_SESSION['booking_errors'] as $error): ?>
                      <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
                <?php unset($_SESSION['booking_errors']); ?>
              <?php endif; ?>
              
              <form id="bookingForm" method="POST" action="process_booking.php">
                <div>
                  <input type="text" name="customer_name" placeholder="Họ và tên" 
                         value="<?php echo htmlspecialchars($_SESSION['username']); ?>" readonly>
                </div>
                
                <div>
                  <input type="tel" name="customer_phone" placeholder="Số điện thoại" 
                         value="<?php echo htmlspecialchars($_SESSION['phone']); ?>" readonly>
                </div>
                
                <div>
                  <input type="date" name="booking_date" id="bookingDate" required 
                         min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="time-input-group">
                  <div class="time-input">
                    <label for="startTime">Giờ bắt đầu:</label>
                    <select name="start_time" id="startTime" required>
                      <option value="">Chọn giờ bắt đầu</option>
                      <option value="05:00">05:00</option>
                      <option value="06:00">06:00</option>
                      <option value="07:00">07:00</option>
                      <option value="08:00">08:00</option>
                      <option value="09:00">09:00</option>
                      <option value="10:00">10:00</option>
                      <option value="11:00">11:00</option>
                      <option value="12:00">12:00</option>
                      <option value="13:00">13:00</option>
                      <option value="14:00">14:00</option>
                      <option value="15:00">15:00</option>
                      <option value="16:00">16:00</option>
                      <option value="17:00">17:00</option>
                      <option value="18:00">18:00</option>
                      <option value="19:00">19:00</option>
                      <option value="20:00">20:00</option>
                      <option value="21:00">21:00</option>
                    </select>
                  </div>
                  
                  <div class="time-input">
                    <label for="endTime">Giờ kết thúc:</label>
                    <select name="end_time" id="endTime" required>
                      <option value="">Chọn giờ kết thúc</option>
                      <option value="06:00">06:00</option>
                      <option value="07:00">07:00</option>
                      <option value="08:00">08:00</option>
                      <option value="09:00">09:00</option>
                      <option value="10:00">10:00</option>
                      <option value="11:00">11:00</option>
                      <option value="12:00">12:00</option>
                      <option value="13:00">13:00</option>
                      <option value="14:00">14:00</option>
                      <option value="15:00">15:00</option>
                      <option value="16:00">16:00</option>
                      <option value="17:00">17:00</option>
                      <option value="18:00">18:00</option>
                      <option value="19:00">19:00</option>
                      <option value="20:00">20:00</option>
                      <option value="21:00">21:00</option>
                      <option value="22:00">22:00</option>
                    </select>
                  </div>
                </div>
                
                <div>
                  <select name="court_id" id="courtSelect" required>
                    <option value="">Chọn sân</option>
                    <?php foreach ($courts as $court): ?>
                      <option value="<?php echo $court['court_id']; ?>">
                        <?php echo htmlspecialchars($court['court_name']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                
                <div>
                  <textarea name="notes" placeholder="Ghi chú (tùy chọn)" rows="4"></textarea>
                </div>
                
                <div class="price-preview" id="pricePreview" style="display: none;">
                  <strong>Tổng tiền: <span id="totalPrice">0đ</span></strong>
                </div>
                
                <div>
                  <label for="paymentMethod" style="display:block; margin-bottom:6px; color:#555;">Phương thức thanh toán</label>
                  <select name="payment_method" id="paymentMethod" required>
                    <option value="cod" selected>Thanh toán tại sân</option>
                    <option value="vnpay">VNPay</option>
                  </select>
                </div>
                
                <button type="submit" class="submit-btn" id="submitBtn" disabled>
                  <i class="fas fa-check"></i> Đặt sân
                </button>
              </form>
            <?php else: ?>
              <!-- Form cho người dùng chưa đăng nhập -->
              <div class="login-required">
                <div class="login-message">
                  <i class="fas fa-user-lock"></i>
                  <h4>Vui lòng đăng nhập để đặt sân</h4>
                  <p>Để đặt sân, bạn cần đăng nhập hoặc tạo tài khoản mới.</p>
                </div>
                
                <div class="login-options">
                  <button class="btn-login-form" onclick="window.location.href='login.php'">
                    <i class="fas fa-sign-in-alt"></i> Đăng nhập
                  </button>
                  <button class="btn-register-form" onclick="window.location.href='register.php'">
                    <i class="fas fa-user-plus"></i> Đăng ký
                  </button>
                </div>
                
                <div class="guest-booking-info">
                  <h5>Hoặc đặt sân qua:</h5>
                  <div class="contact-methods">
                    <div class="contact-method">
                      <i class="fas fa-phone"></i>
                      <span>Hotline: 0335.088.588</span>
                    </div>
                    <div class="contact-method">
                      <i class="fab fa-facebook-messenger"></i>
                      <span>Facebook Messenger</span>
                    </div>
                    <div class="contact-method">
                      <i class="fab fa-zalo"></i>
                      <span>Zalo: 0335.088.588</span>
                    </div>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
          
          <!-- Booking Calendar -->
          <div class="booking-calendar">
            
            <!-- Calendar Header -->
            <div class="calendar-header">
              <div class="court-selector" onclick="toggleCourtDropdown()">
                <span id="selectedCourt"><?php echo $defaultCourt ? htmlspecialchars($defaultCourt['court_name']) : 'Chọn sân'; ?></span>
                <span class="dropdown-arrow" id="dropdownArrow">▼</span>
                                 <div class="court-dropdown" id="courtDropdown">
                   <?php foreach ($allCourts as $index => $court): ?>
                   <div class="court-option <?php echo $index === 0 ? 'active' : ''; ?> <?php echo $court['status'] === 'maintenance' ? 'maintenance' : ''; ?>" 
                        onclick="selectCourt('<?php echo $court['court_id']; ?>', '<?php echo htmlspecialchars($court['court_name']); ?>', '<?php echo $court['status']; ?>')"
                        data-status="<?php echo $court['status']; ?>">
                     <?php echo htmlspecialchars($court['court_name']); ?>
                     <?php if ($court['status'] === 'maintenance'): ?>
                       <span style="color: #dc3545; font-size: 0.8em; margin-left: 5px;">(Bảo trì)</span>
                     <?php endif; ?>
                   </div>
                   <?php endforeach; ?>
                 </div>
              </div>
              
              <div class="date-navigation">
                <button class="nav-btn" onclick="navigateWeek(-1)">
                  <i class="fas fa-chevron-left"></i>
                </button>
                <span class="date-range-display"></span>
                <button class="nav-btn" onclick="navigateWeek(1)">
                  <i class="fas fa-chevron-right"></i>
                </button>
              </div>
              
              <div class="time-frame-buttons">
                <button id="morningBtn" onclick="showMorningFrame()" class="frame-btn active">Khung sáng</button>
                <button id="afternoonBtn" onclick="showAfternoonFrame()" class="frame-btn inactive">Khung chiều</button>
              </div>
            </div>
            
            <!-- Time Slots Wrapper -->
            <div class="time-slots-wrapper">
                             <!-- Days Column -->
               <div class="days-column">
                 <div class="days-grid">
                   <div class="day-cell">
                     <span id="day1"></span>
                     <span class="date-small" id="date1"></span>
                   </div>
                   <div class="day-cell">
                     <span id="day2"></span>
                     <span class="date-small" id="date2"></span>
                   </div>
                   <div class="day-cell">
                     <span id="day3"></span>
                     <span class="date-small" id="date3"></span>
                   </div>
                   <div class="day-cell">
                     <span id="day4"></span>
                     <span class="date-small" id="date4"></span>
                   </div>
                   <div class="day-cell">
                     <span id="day5"></span>
                     <span class="date-small" id="date5"></span>
                   </div>
                   <div class="day-cell">
                     <span id="day6"></span>
                     <span class="date-small" id="date6"></span>
                   </div>
                   <div class="day-cell">
                     <span id="day7"></span>
                     <span class="date-small" id="date7"></span>
                   </div>
                 </div>
               </div>
              
              <!-- Time Slots Container -->
              <div class="time-slots-container">
                                 <!-- Morning Schedule -->
                 <div id="morningSchedule">
                   <div class="time-slots-grid morning-grid">
                     <!-- Row 1 -->
                     <div class="time-slot-cell">05:00 - 06:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">06:00 - 07:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">07:00 - 08:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">08:00 - 09:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">09:00 - 10:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">10:00 - 11:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">11:00 - 12:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">12:00 - 13:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">13:00 - 14:00<br><span class="price">60K</span></div>

                     <!-- Row 2 -->
                     <div class="time-slot-cell">05:00 - 06:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">06:00 - 07:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">07:00 - 08:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">08:00 - 09:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">09:00 - 10:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">10:00 - 11:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">11:00 - 12:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">12:00 - 13:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">13:00 - 14:00<br><span class="price">60K</span></div>

                     <!-- Row 3 -->
                     <div class="time-slot-cell">05:00 - 06:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">06:00 - 07:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">07:00 - 08:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">08:00 - 09:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">09:00 - 10:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">10:00 - 11:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">11:00 - 12:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">12:00 - 13:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">13:00 - 14:00<br><span class="price">60K</span></div>

                     <!-- Row 4 -->
                     <div class="time-slot-cell">05:00 - 06:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">06:00 - 07:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">07:00 - 08:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">08:00 - 09:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">09:00 - 10:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">10:00 - 11:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">11:00 - 12:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">12:00 - 13:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">13:00 - 14:00<br><span class="price">60K</span></div>

                     <!-- Row 5 -->
                     <div class="time-slot-cell">05:00 - 06:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">06:00 - 07:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">07:00 - 08:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">08:00 - 09:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">09:00 - 10:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">10:00 - 11:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">11:00 - 12:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">12:00 - 13:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">13:00 - 14:00<br><span class="price">60K</span></div>

                     <!-- Row 6 -->
                     <div class="time-slot-cell">05:00 - 06:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">06:00 - 07:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">07:00 - 08:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">08:00 - 09:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">09:00 - 10:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">10:00 - 11:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">11:00 - 12:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">12:00 - 13:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">13:00 - 14:00<br><span class="price">60K</span></div>

                     <!-- Row 7 -->
                     <div class="time-slot-cell">05:00 - 06:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">06:00 - 07:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">07:00 - 08:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">08:00 - 09:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">09:00 - 10:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">10:00 - 11:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">11:00 - 12:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">12:00 - 13:00<br><span class="price">60K</span></div>
                     <div class="time-slot-cell">13:00 - 14:00<br><span class="price">60K</span></div>
                   </div>
                 </div>
                
                 <div id="afternoonSchedule" style="display: none;">
                   <div class="time-slots-grid afternoon-grid">
                     <!-- Row 1 -->
                     <div class="time-slot-cell">14:00 - 15:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">15:00 - 16:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">16:00 - 17:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">17:00 - 18:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">18:00 - 19:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">19:00 - 20:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">20:00 - 21:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">21:00 - 22:00<br><span class="price">60K</span></div>

                     <!-- Row 2 -->
                     <div class="time-slot-cell">14:00 - 15:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">15:00 - 16:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">16:00 - 17:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">17:00 - 18:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">18:00 - 19:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">19:00 - 20:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">20:00 - 21:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">21:00 - 22:00<br><span class="price">60K</span></div>

                     <!-- Row 3 -->
                     <div class="time-slot-cell">14:00 - 15:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">15:00 - 16:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">16:00 - 17:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">17:00 - 18:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">18:00 - 19:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">19:00 - 20:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">20:00 - 21:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">21:00 - 22:00<br><span class="price">60K</span></div>

                     <!-- Row 4 -->
                     <div class="time-slot-cell">14:00 - 15:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">15:00 - 16:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">16:00 - 17:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">17:00 - 18:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">18:00 - 19:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">19:00 - 20:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">20:00 - 21:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">21:00 - 22:00<br><span class="price">60K</span></div>

                     <!-- Row 5 -->
                     <div class="time-slot-cell">14:00 - 15:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">15:00 - 16:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">16:00 - 17:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">17:00 - 18:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">18:00 - 19:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">19:00 - 20:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">20:00 - 21:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">21:00 - 22:00<br><span class="price">60K</span></div>

                     <!-- Row 6 -->
                     <div class="time-slot-cell">14:00 - 15:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">15:00 - 16:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">16:00 - 17:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">17:00 - 18:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">18:00 - 19:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">19:00 - 20:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">20:00 - 21:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">21:00 - 22:00<br><span class="price">60K</span></div>

                     <!-- Row 7 -->
                     <div class="time-slot-cell">14:00 - 15:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">15:00 - 16:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">16:00 - 17:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">17:00 - 18:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">18:00 - 19:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">19:00 - 20:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">20:00 - 21:00<br><span class="price">80K</span></div>
                     <div class="time-slot-cell">21:00 - 22:00<br><span class="price">60K</span></div>
                   </div>
                 </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Notification Section: Hoạt động của sân -->
  <div class="notification-section" id="notification-section">
    <div class="container">
      <h2 class="section-title">Hoạt động của sân</h2>
      <div class="activities-container">
        <?php if (!empty($courtActivities)): ?>
          <?php foreach ($courtActivities as $activity): 
            $date = new DateTime($activity['created_at']);
            $formattedDate = $date->format('jS F, Y');
          ?>
          <div class="activity-card">
            <div class="activity-image-container">
              <?php if (!empty($activity['image_path'])): ?>
                <img src="<?php echo htmlspecialchars($activity['image_path']); ?>" alt="<?php echo htmlspecialchars($activity['title']); ?>" class="activity-image">
              <?php else: ?>
                <img src="assets/images/banner.png" alt="<?php echo htmlspecialchars($activity['title']); ?>" class="activity-image">
              <?php endif; ?>
            </div>
            <div class="activity-content">
              <h3><?php echo htmlspecialchars($activity['title']); ?></h3>
              <div class="activity-meta">
                By Admin / <?php echo $formattedDate; ?>
              </div>
              <p><?php echo mb_substr(htmlspecialchars($activity['content']), 0, 120); ?>...</p>
              <a href="#" class="activity-link">Read More</a>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="activity-card">
            <div class="activity-image-container">
              <img src="assets/images/default_activity.jpg" alt="Không có thông báo" class="activity-image">
            </div>
            <div class="activity-content">
              <h3>Không có thông báo</h3>
              <div class="activity-meta">
                By Admin / <?php echo date('jS F, Y'); ?>
              </div>
              <p>Hiện tại chưa có thông báo hoạt động nào của sân.</p>
              <a href="#" class="activity-link">Read More</a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Customer Reviews Section -->
  <div class="reviews-section" id="customer-reviews">
    <div class="container">
      <h2 class="reviews-title">Đánh giá từ khách hàng</h2>
      <div class="reviews-grid">
        <?php if (!empty($customerReviews)): ?>
          <?php foreach ($customerReviews as $review): ?>
          <div class="review-card">
            <div class="review-header">
              <div class="reviewer-info">
                <div class="reviewer-avatar">
                  <img src="/placeholder.svg?height=50&width=50" alt="<?php echo htmlspecialchars($review['username']); ?>">
                </div>
                <div class="reviewer-details">
                  <h4><?php echo htmlspecialchars($review['username']); ?></h4>
                  <p>Khách hàng</p>
                </div>
              </div>
              <div class="rating">
                <span class="stars">
                  <?php 
                  for ($i = 1; $i <= 5; $i++) {
                      if ($i <= $review['rating']) {
                          echo '★';
                      } else {
                          echo '☆';
                      }
                  }
                  ?>
                </span>
              </div>
            </div>
            <p class="review-text">"<?php echo htmlspecialchars($review['comment']); ?>"</p>
            <span class="review-date">
              <?php 
              $date = new DateTime($review['created_at']);
              $now = new DateTime();
              $diff = $date->diff($now);
              
              if ($diff->days == 0) {
                  echo 'Hôm nay';
              } elseif ($diff->days == 1) {
                  echo 'Hôm qua';
              } elseif ($diff->days < 7) {
                  echo $diff->days . ' ngày trước';
              } elseif ($diff->days < 30) {
                  echo floor($diff->days / 7) . ' tuần trước';
              } else {
                  echo floor($diff->days / 30) . ' tháng trước';
              }
              ?>
            </span>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="review-card">
            <div class="review-header">
              <div class="reviewer-info">
                <div class="reviewer-avatar">
                  <img src="/placeholder.svg?height=50&width=50" alt="Chưa có đánh giá">
                </div>
                <div class="reviewer-details">
                  <h4>Chưa có đánh giá</h4>
                  <p>Hãy là người đầu tiên đánh giá</p>
                </div>
              </div>
              <div class="rating">
                <span class="stars">☆☆☆☆☆</span>
              </div>
            </div>
            <p class="review-text">"Chưa có đánh giá nào. Hãy thử dịch vụ của chúng tôi và đưa ra đánh giá!"</p>
            <span class="review-date">Chưa có</span>
          </div>
        <?php endif; ?>
      </div>
      
    </div>
  </div>

  <!-- Contact Section -->
  <div class="contact-section" id="contact-section">
    <div class="container">
      <div class="contact-header">
        <h2>Liên Hệ Với Chúng Tôi</h2>
        <p>Chúng Tôi Luôn Lắng Nghe Và Sẵn Sàng Hỗ Trợ Bạn. Hãy Chia Sẻ Với Chúng Tôi Những Điều Bạn Quan Tâm.</p>
      </div>

      <div class="contact-container">
        <div class="contact-info">
          <h3><i class="fas fa-info-circle"></i> Thông Tin Liên Hệ</h3>
          
          <div class="info-item">
            <i class="fas fa-map-marker-alt"></i>
            <div>
              <h4>Địa Chỉ</h4>
              <p>Số 6, Đường Trần Văn Ơn, Thành Phố Thủ Dầu Một, Tỉnh Bình Dương</p>
            </div>
          </div>

          <div class="info-item">
            <i class="fas fa-phone"></i>
            <div>
              <h4>Điện Thoại</h4>
              <p>+84 123 456 789</p>
              <p>+84 987 654 321</p>
            </div>
          </div>

          <div class="info-item">
            <i class="fas fa-envelope"></i>
            <div>
              <h4>Email</h4>
              <p>Info@hpbadminton.com</p>
              <p>Support@hpbadminton.com</p>
            </div>
          </div>

          <div class="info-item">
            <i class="fas fa-clock"></i>
            <div>
              <h4>Giờ Mở Cửa</h4>
              <p>Thứ 2 - Thứ 6: 9:00 - 22:00</p>
              <p>Thứ 7 - Chủ Nhật: 10:00 - 23:00</p>
            </div>
          </div>

          <div class="social-links">
            <a href="#" title="Facebook"><i class="fab fa-facebook"></i></a>
            <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
            <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
            <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
          </div>
        </div>

        <div class="contact-form-section">
          <h3><i class="fas fa-paper-plane"></i> Gửi Tin Nhắn</h3>
          <p class="form-subtitle">Nội Dung Tin Nhắn</p>

          <?php if ($contact_message): ?>
          <div class="alert <?php echo $contact_message_type === 'success' ? 'alert-success' : 'alert-error'; ?>">
              <?php echo $contact_message; ?>
          </div>
          <?php endif; ?>

          <form method="POST" class="contact-form">
              <input type="hidden" name="contact_form" value="1">
              <div class="form-row">
                  <div class="form-group">
                      <label for="name">Họ và tên *</label>
                      <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($contact_name ?? ''); ?>" required>
                  </div>
                  <div class="form-group">
                      <label for="email">Email *</label>
                      <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($contact_email ?? ''); ?>" required>
                  </div>
              </div>

              <div class="form-row">
                  <div class="form-group">
                      <label for="phone">Số điện thoại *</label>
                      <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($contact_phone ?? ''); ?>" required>
                  </div>
                  <div class="form-group">
                      <label for="subject">Chủ đề *</label>
                      <input type="text" id="subject" name="subject" value="<?php echo htmlspecialchars($contact_subject ?? ''); ?>" required>
                  </div>
              </div>

              <div class="form-group">
                  <label for="message">Tin nhắn *</label>
                  <textarea id="message" name="message" rows="6" placeholder="Hãy Chia Sẻ Với Chúng Tôi Câu Hỏi Hoặc Phản Hồi Của Bạn..." required><?php echo htmlspecialchars($contact_message_content ?? ''); ?></textarea>
              </div>

              <button type="submit" class="submit-btn">
                  <i class="fas fa-paper-plane"></i> Gửi Tin Nhắn
              </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <?php include 'includes/footer.php'; ?>

  <script>
    // Tạo ngày hiện tại một cách chính xác để tránh vấn đề múi giờ
    const today = new Date();
    const year = today.getFullYear();
    const month = today.getMonth();
    const date = today.getDate();
    const currentWeekStart = new Date(year, month, date);
    
    // Debug: Log the initial week start
    console.log('Today raw:', today.toString());
    console.log('Date components:', { year, month, date });
    console.log('Initial currentWeekStart:', currentWeekStart.toISOString().split('T')[0]);
    console.log('currentWeekStart local:', currentWeekStart.toLocaleDateString('sv-SE')); // Định dạng YYYY-MM-DD
    

    
    // Đảm bảo tuần bắt đầu từ ngày hiện tại, không phải đầu tuần
    let currentCourt = '<?php echo $defaultCourt ? $defaultCourt['court_id'] : ''; ?>' // Added current court tracking
    let currentBookings = [] // Biến mới để lưu trữ dữ liệu booking

    // Vietnamese day names array for dynamic day calculation
    const dayNames = ["CN", "T2", "T3", "T4", "T5", "T6", "T7"]

    // Bản đồ giá theo khung giờ cho từng sân (được nhúng từ PHP)
    const courtTimePricing = <?php echo json_encode($courtTimePricing, JSON_UNESCAPED_UNICODE); ?>

    // Hàm lấy giá theo giờ dựa vào sân và giờ bắt đầu (HH:mm)
    function getHourlyPriceForCourt(courtId, hhmm) {
      try {
        const rules = courtTimePricing[String(courtId)] || []
        if (!rules.length) return null
        // So sánh bằng chuỗi HH:mm vì các mốc đều nguyên giờ
        for (const rule of rules) {
          if (hhmm >= rule.start_time && hhmm < rule.end_time) {
            return rule.price_per_hour
          }
        }
        return null
      } catch (e) {
        return null
      }
    }

    // Tính tổng tiền theo khung giờ (cộng từng giờ)
    function computeTotalPrice(courtId, startHHmm, endHHmm) {
      if (!courtId || !startHHmm || !endHHmm) return 0
      // Chuyển về số giờ
      const startHour = parseInt(startHHmm.split(':')[0], 10)
      const endHour = parseInt(endHHmm.split(':')[0], 10)
      if (isNaN(startHour) || isNaN(endHour) || endHour <= startHour) return 0
      let total = 0
      for (let h = startHour; h < endHour; h++) {
        const hh = String(h).padStart(2, '0') + ':00'
        const p = getHourlyPriceForCourt(courtId, hh)
        if (p != null && !isNaN(p)) total += Number(p)
      }
      return total
    }

    function toggleCourtDropdown() {
      const dropdown = document.getElementById('courtDropdown')
      const arrow = document.getElementById('dropdownArrow')
      
      dropdown.classList.toggle('show')
      arrow.classList.toggle('rotated')
    }

    // Function to scroll to reviews section
    function scrollToReviews(event) {
      event.preventDefault();
      const reviewsSection = document.getElementById('customer-reviews');
      if (reviewsSection) {
        reviewsSection.scrollIntoView({ 
          behavior: 'smooth',
          block: 'start'
        });
      }
    }

    // Function to scroll to booking section
    function scrollToBooking(event) {
      event.preventDefault();
      const bookingSection = document.getElementById('booking-section');
      if (bookingSection) {
        bookingSection.scrollIntoView({ 
          behavior: 'smooth',
          block: 'start'
        });
      }
    }

    // Function to scroll to activities section
    function scrollToActivities(event) {
      event.preventDefault();
      const activitiesSection = document.getElementById('notification-section');
      if (activitiesSection) {
        activitiesSection.scrollIntoView({ 
          behavior: 'smooth',
          block: 'start'
        });
      }
    }

    // Function to scroll to contact section
    function scrollToContact(event) {
      event.preventDefault();
      const contactSection = document.getElementById('contact-section');
      if (contactSection) {
        contactSection.scrollIntoView({ 
          behavior: 'smooth',
          block: 'start'
        });
      }
    }

         function selectCourt(courtId, courtName, status) {
       // Kiểm tra nếu sân đang bảo trì
       if (status === 'maintenance') {
         alert('⚠️ Sân ' + courtName + ' đang bảo trì!\n\nVui lòng chọn sân khác hoặc liên hệ với chúng tôi để biết thêm thông tin.');
         return;
       }
       
       console.log('Selecting court:', courtId, courtName);
       currentCourt = courtId
       document.getElementById('selectedCourt').textContent = courtName
       
       // Update active state
       document.querySelectorAll('.court-option').forEach(option => {
         option.classList.remove('active')
       })
       event.target.classList.add('active')
       
       // Close dropdown
       document.getElementById('courtDropdown').classList.remove('show')
       document.getElementById('dropdownArrow').classList.remove('rotated')
       
       // Update schedule display for selected court
       console.log('Updating schedule for court:', courtId);
       updateScheduleForCourt(courtId)
     }

    // function updateScheduleForCourt(courtId) {
    //   // Load booking data for the selected court
    //   const startDate = currentWeekStart.toISOString().split('T')[0];
    //   const endDate = new Date(currentWeekStart);
    //   endDate.setDate(endDate.getDate() + 6);
    //   const endDateStr = endDate.toISOString().split('T')[0];
      
    //   fetch(`get_bookings.php?start_date=${startDate}&end_date=${endDateStr}&court_id=${courtId}`)
    //     .then(response => response.json())
    //     .then(data => {
    //       if (data.success) {
    //         currentBookings = data.bookings; // Lưu booking để sử dụng khi chuyển đổi khung giờ
    //         updateTimeSlots(currentBookings);
    //       } else {
    //         console.error('Error loading bookings:', data.error);
    //       }
    //     })
    //     .catch(error => {
    //       console.error('Error:', error);
    //     });
    // }

    function updateScheduleForCourt(courtId) {
      // Show loading indicator
      showLoadingIndicator();
      
      // Load booking data for the selected court
      const startDate = currentWeekStart.toLocaleDateString('sv-SE'); // Sử dụng format local
      const endDate = new Date(currentWeekStart);
      endDate.setDate(endDate.getDate() + 6);
      const endDateStr = endDate.toLocaleDateString('sv-SE');
      
      console.log('Loading bookings for court:', courtId, 'from', startDate, 'to', endDateStr);
      
      fetch(`get_bookings.php?start_date=${startDate}&end_date=${endDateStr}&court_id=${courtId}`)
        .then(response => {
          if (!response.ok) {
            throw new Error('Network response was not ok');
          }
          return response.json();
        })
        .then(data => {
          console.log('Response data:', data);
          if (data.success) {
            currentBookings = data.bookings; // Lưu booking để sử dụng khi chuyển đổi khung giờ
            console.log('Loaded bookings for court', courtId, ':', currentBookings);
            updateTimeSlots(currentBookings);
          } else {
            console.error('Error loading bookings:', data.error);
            // Fallback to empty bookings if there's an error
            currentBookings = [];
            updateTimeSlots([]);
          }
        })
        .catch(error => {
          console.error('Error fetching bookings:', error);
          // Fallback to empty bookings if there's an error
          currentBookings = [];
          updateTimeSlots([]);
        })
        .finally(() => {
          // Đảm bảo luôn ẩn loading indicator dù có lỗi hay không
          setTimeout(() => {
            hideLoadingIndicator();
          }, 100);
        });
    }

    function updateTimeSlots(bookings) {
  console.log('Updating time slots with bookings:', bookings);
  
  try {
    const now = new Date();
    
    // Lấy khung thời gian hiện tại (sáng hoặc chiều)
    const isAfternoon = document.getElementById('afternoonSchedule') && 
                      document.getElementById('afternoonSchedule').style.display !== 'none';
    const activeSlots = isAfternoon ? 
      document.querySelectorAll('#afternoonSchedule .time-slot-cell') : 
      document.querySelectorAll('#morningSchedule .time-slot-cell');
    
    const slotsPerDay = isAfternoon ? 8 : 9;
    
    console.log(`Processing ${activeSlots.length} slots for ${isAfternoon ? 'afternoon' : 'morning'} schedule`);
    
    // Xử lý các slot trong khung thời gian đang hiển thị
    activeSlots.forEach((slot, index) => {
      try {
        // Reset tất cả các class và style về mặc định
        slot.className = 'time-slot-cell'; // Reset tất cả class
        slot.style.removeProperty('background');
        slot.style.removeProperty('color');
        slot.style.removeProperty('opacity');
        slot.style.removeProperty('cursor');
        slot.style.removeProperty('pointer-events');
        
        // Xóa thuộc tính data-was-cancelled nếu có
        slot.removeAttribute('data-was-cancelled');
        
        // Tính toán ngày và giờ cho slot này
        const dayIndex = Math.floor(index / slotsPerDay);
        const timeIndex = index % slotsPerDay;
        
        // Tạo đối tượng Date cho slot hiện tại
        const slotDate = new Date(currentWeekStart);
        slotDate.setDate(currentWeekStart.getDate() + dayIndex);
        
        // Trích xuất giờ từ nội dung của slot
        const timeText = slot.textContent.trim().split('\n')[0];
        const hourMatch = timeText.match(/(\d+):00/);
        
        if (hourMatch) {
          const hours = parseInt(hourMatch[1], 10);
          slotDate.setHours(hours, 0, 0, 0);
          
          const priceSpan = slot.querySelector('.price');
          
          console.log(`Processing slot ${index}: Day ${dayIndex}, Hour ${hours}, Date: ${slotDate.toLocaleDateString()}`);
          
          // Kiểm tra nếu slot này đã qua thời gian hiện tại
          if (slotDate < now) {
            // Đánh dấu là slot quá khứ
            slot.classList.add('past');
            if (priceSpan) {
              priceSpan.textContent = 'Quá hạn';
            }
            console.log(`Slot ${index} marked as past`);
          } else {
            // Cập nhật giá theo khung giờ cho sân hiện tại
            if (priceSpan) {
              const hh = String(hours).padStart(2, '0') + ':00'
              const price = getHourlyPriceForCourt(currentCourt, hh)
              if (price != null && !isNaN(price)) {
                priceSpan.textContent = (parseInt(price, 10)).toLocaleString('vi-VN').replace(/\./g, ',').replace(/,/g, '.') + 'đ'
              } else {
                // Fallback: sáng 60K, chiều 80K như cũ
                const isMorning = hours >= 5 && hours < 14
                priceSpan.textContent = isMorning ? '60K' : '80K'
              }
            }
            
            // Tìm booking cho slot này
            const booking = bookings && bookings.find(b => {
              const bookingDate = new Date(b.booking_date);
              const bookingStartTime = b.start_time;
              const bookingEndTime = b.end_time;
              
              // So sánh ngày
              const isSameDate = bookingDate.getDate() === slotDate.getDate() && 
                               bookingDate.getMonth() === slotDate.getMonth() &&
                               bookingDate.getFullYear() === slotDate.getFullYear();
              
              if (!isSameDate) return false;
              
              // Chuyển đổi thời gian slot thành số để so sánh dễ dàng hơn
              const slotStart = hours; // Ví dụ: 6 cho slot 6:00-7:00
              const slotEnd = hours + 1; // Ví dụ: 7 cho slot 6:00-7:00
              
              // Chuyển đổi booking time thành số
              const bookingStart = parseInt(bookingStartTime.split(':')[0]); // Ví dụ: "06:00" -> 6
              const bookingEnd = parseInt(bookingEndTime.split(':')[0]); // Ví dụ: "07:00" -> 7
              
              // Kiểm tra overlap: slot bị overlap nếu slot start time nằm trong khoảng booking
              const isOverlap = slotStart >= bookingStart && slotStart < bookingEnd;
              
              if (isOverlap) {
                console.log(`Found booking overlap for slot ${index} (${slotStart}:00-${slotEnd}:00) with booking (${bookingStart}:00-${bookingEnd}:00):`, b);
              }
              
              return isOverlap;
            });
            
            if (booking) {
              // Slot đã được đặt - áp dụng class tương ứng
              if (booking.status === 'confirmed') {
                slot.classList.add('booked');
                if (priceSpan) {
                  priceSpan.textContent = 'Đã đặt';
                }
                console.log(`Slot ${index} marked as booked`);
              } else if (booking.status === 'pending') {
                slot.classList.add('pending');
                if (priceSpan) {
                  priceSpan.textContent = 'Chờ duyệt';
                }
                console.log(`Slot ${index} marked as pending`);
              } else if (booking.status === 'cancelled' || booking.status === 'completed') {
                // Slot bị hủy hoặc đã hoàn thành - có thể đặt lại
                slot.classList.add('available');
                if (priceSpan) {
                  const hh = String(hours).padStart(2, '0') + ':00'
                  const price = getHourlyPriceForCourt(currentCourt, hh)
                  if (price != null && !isNaN(price)) {
                    priceSpan.textContent = (parseInt(price, 10)).toLocaleString('vi-VN').replace(/\./g, ',').replace(/,/g, '.') + 'đ'
                  } else {
                    const isMorning = hours >= 5 && hours < 14
                    priceSpan.textContent = isMorning ? '60K' : '80K'
                  }
                }
                console.log(`Slot ${index} was ${booking.status} and is now available for re-booking`);
              } else {
                // Các trạng thái khác (unavailable, etc.)
                slot.classList.add('unavailable');
                if (priceSpan) {
                  priceSpan.textContent = 'Không khả dụng';
                }
                console.log(`Slot ${index} marked as unavailable`);
              }
            } else {
              // Slot chưa được đặt - có thể click
              slot.classList.add('available');
              console.log(`Slot ${index} marked as available`);
            }
          }
        }
      } catch (slotError) {
        console.error(`Error processing slot ${index}:`, slotError);
        // Continue processing other slots even if one fails
      }
    });
  } catch (error) {
    console.error('Error in updateTimeSlots:', error);
  } finally {
    // Luôn ẩn loading indicator dù có lỗi hay không
    hideLoadingIndicator();
    console.log('Time slots update completed');
  }
}

    document.addEventListener('click', function(event) {
      const courtSelector = document.querySelector('.court-selector')
      if (!courtSelector.contains(event.target)) {
        document.getElementById('courtDropdown').classList.remove('show')
        document.getElementById('dropdownArrow').classList.remove('rotated')
      }
    })

    function formatDate(date) {
      const day = date.getDate()
      const month = date.getMonth() + 1
      return `${day}/${month}`
    }

         function updateWeekDisplay() {
       const weekEnd = new Date(currentWeekStart)
       weekEnd.setDate(currentWeekStart.getDate() + 6)

       // Update the date range display
       const dateRangeSpan = document.querySelector(".date-range-display")
       if (dateRangeSpan) {
         dateRangeSpan.textContent = `Từ ngày ${formatDate(currentWeekStart)} đến ngày ${formatDate(weekEnd)}`
       }

       // Get today's date for comparison
       const today = new Date()
       today.setHours(0, 0, 0, 0)

       // Update individual day labels
       const dayCells = document.querySelectorAll(".day-cell")
       dayCells.forEach((cell, index) => {
         const currentDate = new Date(currentWeekStart)
         currentDate.setDate(currentWeekStart.getDate() + index)

         const dayOfWeek = currentDate.getDay() // 0 = Sunday, 1 = Monday, ..., 6 = Saturday
         const dayName = dayNames[dayOfWeek]
         const dateStr = formatDate(currentDate)

         // Update the day name and date in the HTML
         const daySpan = cell.querySelector(`#day${index + 1}`)
         const dateSpan = cell.querySelector(`#date${index + 1}`)
         
         if (daySpan) daySpan.textContent = dayName
         if (dateSpan) dateSpan.textContent = dateStr

         // Highlight current day (today) instead of first day of week
         if (currentDate.getTime() === today.getTime()) {
           cell.style.background = "#007bff"
           cell.style.color = "#fff"
         } else {
           cell.style.background = "#f8f9fa"
           cell.style.border = "2px solid #ddd"
           cell.style.color = "#666"
         }
       })
       
       // Update navigation buttons state
       updateNavigationButtons()
     }

    function updateNavigationButtons() {
      const prevBtn = document.querySelector('.nav-btn.prev')
      const nextBtn = document.querySelector('.nav-btn.next')
      
      if (!prevBtn || !nextBtn) return
      
      const today = new Date()
      today.setHours(0, 0, 0, 0)
      
      // Tính ngày bắt đầu tuần hiện tại
      const todayWeekStart = new Date(today)
      
      // Tính ngày bắt đầu tuần tiếp theo (tuần tối đa được phép xem)
      const maxWeekStart = new Date(todayWeekStart)
      maxWeekStart.setDate(maxWeekStart.getDate() + 7)
      
      // Disable/Enable nút Previous
      if (currentWeekStart.getTime() <= todayWeekStart.getTime()) {
        prevBtn.disabled = true
        prevBtn.style.opacity = '0.5'
        prevBtn.style.cursor = 'not-allowed'
        prevBtn.title = 'Chỉ được xem từ tuần hiện tại'
      } else {
        prevBtn.disabled = false
        prevBtn.style.opacity = '1'
        prevBtn.style.cursor = 'pointer'
        prevBtn.title = 'Xem tuần trước'
      }
      
      // Disable/Enable nút Next
      if (currentWeekStart.getTime() >= maxWeekStart.getTime()) {
        nextBtn.disabled = true
        nextBtn.style.opacity = '0.5'
        nextBtn.style.cursor = 'not-allowed'
        nextBtn.title = 'Chỉ được xem đến tuần tiếp theo'
      } else {
        nextBtn.disabled = false
        nextBtn.style.opacity = '1'
        nextBtn.style.cursor = 'pointer'
        nextBtn.title = 'Xem tuần tiếp theo'
      }
    }

    function navigateWeek(direction) {
      // direction: -1 for previous week, 1 for next week
      
      // Kiểm tra nút navigation có bị disable không
      const prevBtn = document.querySelector('.nav-btn.prev')
      const nextBtn = document.querySelector('.nav-btn.next')
      
      if (direction === -1 && prevBtn && prevBtn.disabled) {
        return // Không thực hiện nếu nút bị disable
      }
      if (direction === 1 && nextBtn && nextBtn.disabled) {
        return // Không thực hiện nếu nút bị disable
      }
      
      const today = new Date()
      today.setHours(0, 0, 0, 0)
      
      // Tính ngày bắt đầu tuần hiện tại (ngày hôm nay)
      const todayWeekStart = new Date(today)
      
      // Tính tuần mới nếu điều hướng
      const newWeekStart = new Date(currentWeekStart)
      newWeekStart.setDate(newWeekStart.getDate() + direction * 7)
      
      // Kiểm tra giới hạn: chỉ được xem tuần hiện tại và tuần tiếp theo
      if (direction === -1) {
        // Nếu muốn quay lại tuần trước
        if (newWeekStart.getTime() < todayWeekStart.getTime()) {
          alert('Chỉ có thể xem tuần hiện tại và tuần tiếp theo!')
          return
        }
      } else if (direction === 1) {
        // Nếu muốn đi tới tuần sau
        const maxWeekStart = new Date(todayWeekStart)
        maxWeekStart.setDate(maxWeekStart.getDate() + 7) // Tuần tiếp theo
        
        if (newWeekStart.getTime() > maxWeekStart.getTime()) {
          alert('Chỉ có thể xem tuần hiện tại và tuần tiếp theo!')
          return
        }
      }

      // Nếu hợp lệ, cho phép điều hướng
      currentWeekStart.setDate(currentWeekStart.getDate() + direction * 7)
      updateWeekDisplay()

      // Reload booking data for the new week
      if (currentCourt) {
        // Show loading indicator
        showLoadingIndicator()
        // Reload booking data for the new week
        updateScheduleForCourt(currentCourt)
      } else {
        // Update time slots with empty booking data
        updateTimeSlots([])
      }
    }

    // Function to show loading indicator
    function showLoadingIndicator() {
      // Hide any existing loading indicators first
      hideLoadingIndicator()
      
      // Find the currently visible schedule (morning or afternoon)
      const morningSchedule = document.getElementById('morningSchedule')
      const afternoonSchedule = document.getElementById('afternoonSchedule')
      
      let targetSchedule = null
      if (morningSchedule && morningSchedule.style.display !== 'none') {
        targetSchedule = morningSchedule
      } else if (afternoonSchedule && afternoonSchedule.style.display !== 'none') {
        targetSchedule = afternoonSchedule
      }
      
      if (!targetSchedule) return
      
      // Add blur effect and disable pointer events to the schedule
      targetSchedule.style.filter = 'blur(2px)'
      targetSchedule.style.pointerEvents = 'none'
      targetSchedule.style.opacity = '0.6'
      
      // Create overlay element for the schedule
      const overlay = document.createElement('div')
      overlay.id = 'scheduleLoadingOverlay'
      overlay.style.cssText = `
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.8);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        border-radius: 8px;
        pointer-events: none;
      `
      
      // Create loading content with "loading 3 dots" animation
      const loadingContent = document.createElement('div')
      loadingContent.style.cssText = `
        text-align: center;
        color: #007bff;
        background: white;
        padding: 20px 30px;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        pointer-events: none;
      `
      
      // Create animated dots
      const dots = document.createElement('div')
      dots.style.cssText = `
        font-size: 24px;
        font-weight: bold;
        color: #007bff;
        margin-bottom: 10px;
      `
      dots.innerHTML = 'Loading<span class="dot1">.</span><span class="dot2">.</span><span class="dot3">.</span>'
      
      // Add CSS for dot animation
      const style = document.createElement('style')
      style.textContent = `
        @keyframes dotAnimation {
          0%, 20% { opacity: 0; }
          50% { opacity: 1; }
          100% { opacity: 0; }
        }
        .dot1 { animation: dotAnimation 1.4s infinite; }
        .dot2 { animation: dotAnimation 1.4s infinite 0.2s; }
        .dot3 { animation: dotAnimation 1.4s infinite 0.4s; }
      `
      document.head.appendChild(style)
      
      loadingContent.appendChild(dots)
      loadingContent.innerHTML += '<div style="font-size: 14px; color: #6c757d; margin-top: 5px;">Đang tải lịch đặt sân...</div>'
      
      overlay.appendChild(loadingContent)
      
      // Set target schedule to relative position if not already
      if (getComputedStyle(targetSchedule).position === 'static') {
        targetSchedule.style.position = 'relative'
      }
      
      // Add overlay to target schedule
      targetSchedule.appendChild(overlay)
      
      // Set timeout to auto-hide loading after 10 seconds (fallback)
      setTimeout(() => {
        console.log('Loading timeout reached, force hiding indicator')
        hideLoadingIndicator()
      }, 10000)
    }

    // Function to hide loading indicator
    function hideLoadingIndicator() {
      try {
        // Remove overlay if exists
        const overlay = document.getElementById('scheduleLoadingOverlay')
        if (overlay) {
          overlay.remove()
        }
        
        // Restore normal state of both schedules
        const morningSchedule = document.getElementById('morningSchedule')
        const afternoonSchedule = document.getElementById('afternoonSchedule')
        
        if (morningSchedule) {
          morningSchedule.style.filter = ''
          morningSchedule.style.pointerEvents = ''
          morningSchedule.style.opacity = ''
        }
        
        if (afternoonSchedule) {
          afternoonSchedule.style.filter = ''
          afternoonSchedule.style.pointerEvents = ''
          afternoonSchedule.style.opacity = ''
        }
        
        // Remove any additional loading overlays that might exist
        const additionalOverlays = document.querySelectorAll('[id*="Loading"], [class*="loading"]')
        additionalOverlays.forEach(overlay => {
          if (overlay.id.includes('scheduleLoading') || overlay.className.includes('schedule-loading')) {
            overlay.remove()
          }
        })
        
        console.log('Loading indicator hidden successfully')
      } catch (error) {
        console.error('Error hiding loading indicator:', error)
        // Force remove any loading elements as fallback
        try {
          const allLoadingElements = document.querySelectorAll('[id*="scheduleLoadingOverlay"], .schedule-loading-overlay')
          allLoadingElements.forEach(el => el.remove())
        } catch (fallbackError) {
          console.error('Fallback removal also failed:', fallbackError)
        }
      }
    }

    function showMorningFrame() {
  document.getElementById("morningSchedule").style.display = "block";
  document.getElementById("afternoonSchedule").style.display = "none";
  document.getElementById("morningBtn").classList.add("active");
  document.getElementById("morningBtn").classList.remove("inactive");
  document.getElementById("afternoonBtn").classList.remove("active");
  document.getElementById("afternoonBtn").classList.add("inactive");
  updateTimeSlots(currentBookings); // Sử dụng dữ liệu booking đã lưu
}

function showAfternoonFrame() {
  document.getElementById("morningSchedule").style.display = "none";
  document.getElementById("afternoonSchedule").style.display = "block";
  document.getElementById("afternoonBtn").classList.add("active");
  document.getElementById("afternoonBtn").classList.remove("inactive");
  document.getElementById("morningBtn").classList.remove("active");
  document.getElementById("morningBtn").classList.add("inactive");
  updateTimeSlots(currentBookings); // Sử dụng dữ liệu booking đã lưu
}

    document.addEventListener("DOMContentLoaded", () => {
  // Removed sessionStorage booking popup check to prevent duplicate popups
  // Now only using PHP session-based pending booking

  // Add smooth scrolling to containers
  const containers = document.querySelectorAll(".time-slots-container");
  containers.forEach((container) => {
    container.style.scrollBehavior = "smooth";
  });
  
  // Fix for elements with Lỗi: class - since we've just successfully booked
  const specificErrorElement = document.querySelector('[class*="Lỗi"], [class*="lỗi"], .loi');
  if (specificErrorElement) {
    console.log('Found specific error element on page load, checking if popup is showing...');
    // Check if success popup is being shown (we have a success message in session)
    const successPopupElements = document.querySelectorAll('.success-popup, .success-popup-overlay');
    if (successPopupElements.length > 0) {
      console.log('Success popup is showing, hiding error element');
      specificErrorElement.style.display = 'none';
    }
  }

  // Kiểm tra thời gian hiện tại để chọn khung giờ phù hợp
  const currentHour = new Date().getHours();
  
  if (currentHour >= 14 && currentHour <= 22) {
    // Nếu thời gian hiện tại từ 14h-22h thì hiển thị khung chiều
    showAfternoonFrame();
  } else {
    // Các thời gian còn lại hiển thị khung sáng
    showMorningFrame();
  }

  updateWeekDisplay();
  
      // Load initial booking data
    if (currentCourt) {
      console.log('Initial load for court:', currentCourt);
      updateScheduleForCourt(currentCourt);
    } else {
      console.log('No court selected, showing empty slots');
      updateTimeSlots([]);
    }
    
    // Cập nhật trạng thái navigation buttons khi load trang
    setTimeout(updateNavigationButtons, 100);

    // Function to open login popup for logged-out users
    function openLoginPopup(selectedDate, startTime, endTime) {
      console.log('Opening login popup with:', selectedDate, startTime, endTime);
      // Create popup modal
      const popup = document.createElement('div');
      popup.className = 'booking-popup-overlay';
      popup.innerHTML = `
        <div class="booking-popup">
          <div class="popup-header">
            <h3>Đăng nhập để đặt sân</h3>
            <button class="close-popup" onclick="closeLoginPopup()">
              <i class="fas fa-times"></i>
            </button>
          </div>
          <div class="popup-content">
            <div class="selected-time-info">
              <i class="fas fa-calendar-alt"></i>
              <strong>Thời gian đã chọn:</strong> ${selectedDate} từ ${startTime} đến ${endTime}
            </div>
            <div style="text-align: center; margin: 20px 0;">
              <i class="fas fa-user-lock" style="font-size: 3rem; color: #4ecdc4; margin-bottom: 15px;"></i>
              <p style="color: #666; margin-bottom: 20px;">Vui lòng đăng nhập để tiếp tục đặt sân</p>
            </div>
            
            <!-- Thêm div để hiển thị thông báo lỗi -->
            <div id="loginErrorMessage" style="display: none; background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center;">
            </div>
            
            <form id="popupLoginForm">
              <input type="hidden" name="redirect_booking" value="1">
              <input type="hidden" name="selected_date" value="${selectedDate}">
              <input type="hidden" name="selected_start_time" value="${startTime}">
              <input type="hidden" name="selected_end_time" value="${endTime}">
              
              <div>
                <input type="text" name="username" placeholder="Tên đăng nhập" required>
              </div>
              
              <div>
                <input type="password" name="password" placeholder="Mật khẩu" required>
              </div>
              
              <div class="popup-buttons">
                <button type="button" class="cancel-btn" onclick="closeLoginPopup()">
                  <i class="fas fa-times"></i> Hủy
                </button>
                <button type="submit" class="submit-btn" id="popupLoginBtn">
                  <i class="fas fa-sign-in-alt"></i> Đăng nhập
                </button>
              </div>
            </form>
            
            <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
              <p style="color: #666; margin-bottom: 10px;">Chưa có tài khoản?</p>
              <a href="login_register.php?register=true" class="btn btn-secondary" style="text-decoration: none;">
                <i class="fas fa-user-plus"></i> Đăng ký ngay
              </a>
            </div>
          </div>
        </div>
      `;
      
      document.body.appendChild(popup);
      
      // Add event listener for form submission
      const loginForm = document.getElementById('popupLoginForm');
      const loginBtn = document.getElementById('popupLoginBtn');
      const errorDiv = document.getElementById('loginErrorMessage');
      
      loginForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Show loading state
        loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang đăng nhập...';
        loginBtn.disabled = true;
        
        // Hide previous error messages
        errorDiv.style.display = 'none';
        
        // Get form data
        const formData = new FormData(this);
        
        // Submit via AJAX
        fetch('login_process.php', {
          method: 'POST',
          body: formData,
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          }
        })
        .then(response => response.json())
        .then(result => {
          if (result.success) {
            // Login successful
            console.log('Login successful, reloading page...');
            
            // Reload page to update session state
            // PHP session will handle the pending booking popup
            window.location.reload();
          } else {
            // Login failed
            console.log('Login failed:', result.message);
            
            // Reset button state
            loginBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Đăng nhập';
            loginBtn.disabled = false;
            
            // Show error message
            errorDiv.textContent = result.message || 'Đăng nhập thất bại. Vui lòng kiểm tra lại thông tin.';
            errorDiv.style.display = 'block';
          }
        })
        .catch(error => {
          console.error('Login error:', error);
          
          // Reset button state
          loginBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Đăng nhập';
          loginBtn.disabled = false;
          
          // Show error message
          errorDiv.textContent = 'Có lỗi xảy ra. Vui lòng thử lại.';
          errorDiv.style.display = 'block';
        });
      });
      
      // Add fade-in animation
      setTimeout(() => {
        popup.style.opacity = '1';
        popup.querySelector('.booking-popup').style.transform = 'translateY(0)';
      }, 10);
    }

    // Function to close login popup
    function closeLoginPopup() {
      const popup = document.querySelector('.booking-popup-overlay');
      if (popup) {
        popup.style.opacity = '0';
        popup.querySelector('.booking-popup').style.transform = 'translateY(-50px)';
        setTimeout(() => {
          popup.remove();
        }, 300);
      }
    }

    // Function to handle time slot clicks and open booking popup
    function handleTimeSlotClick(event) {
      console.log('Time slot clicked!'); // Debug log
      const timeSlot = event.currentTarget;
      
      // Check if slot is disabled
      if (timeSlot.classList.contains('past') || 
          timeSlot.classList.contains('booked') || 
          timeSlot.classList.contains('pending')) {
        console.log('Slot is past/booked/pending, ignoring click');
        return;
      }
      
      // Allow clicking on available slots (including cancelled slots that are now available)
      if (!timeSlot.classList.contains('available')) {
        console.log('Slot is not available for booking, ignoring click');
        return;
      }
      
      // Extract time information from the slot
      const timeText = timeSlot.textContent.trim().split('\n')[0];
      const timeMatch = timeText.match(/(\d+):00 - (\d+):00/);
      
      if (!timeMatch) {
        console.log('No time match found in slot text:', timeText);
        return;
      }
      
      const startHour = timeMatch[1];
      const endHour = timeMatch[2];
      console.log('Extracted time:', startHour, 'to', endHour);
      
      // Find the day index for this slot - chỉ tính trong khung giờ hiện tại
      const isAfternoon = document.getElementById('afternoonSchedule').style.display !== 'none';
      const currentSchedule = isAfternoon ? '#afternoonSchedule' : '#morningSchedule';
      const currentSlots = Array.from(document.querySelectorAll(`${currentSchedule} .time-slot-cell`));
      const slotIndex = currentSlots.indexOf(timeSlot);
      
      // Calculate which day this slot belongs to
      const slotsPerDay = isAfternoon ? 8 : 9;
      const dayIndex = Math.floor(slotIndex / slotsPerDay);
      
      console.log('Slot calculation:', {
        isAfternoon,
        slotIndex,
        slotsPerDay,
        dayIndex,
        totalSlotsInSchedule: currentSlots.length
      });
      
      // Calculate the date for this slot
      const slotDate = new Date(currentWeekStart);
      slotDate.setDate(currentWeekStart.getDate() + dayIndex);
      
      // Sử dụng local date format thay vì ISO để tránh vấn đề múi giờ
      const year = slotDate.getFullYear();
      const month = String(slotDate.getMonth() + 1).padStart(2, '0');
      const day = String(slotDate.getDate()).padStart(2, '0');
      const dateString = `${year}-${month}-${day}`;
      
      console.log('Final date calculation:', {
        currentWeekStartOriginal: currentWeekStart.toISOString().split('T')[0],
        currentWeekStartLocal: currentWeekStart.toLocaleDateString('sv-SE'),
        currentWeekStartGetDate: currentWeekStart.getDate(),
        dayIndex,
        calculatedDate: currentWeekStart.getDate() + dayIndex,
        slotDateBeforeFormat: slotDate.toString(),
        slotDateLocal: slotDate.toLocaleDateString('sv-SE'),
        slotDate: slotDate.toISOString().split('T')[0],
        finalDateString: dateString,
        dateComponents: { year, month, day }
      });
      
      // Check if user is logged in
      <?php if(!isset($_SESSION['user_id'])): ?>
      console.log('User not logged in, showing login popup');
      // Show login popup for logged-out users
      openLoginPopup(dateString, startHour + ':00', endHour + ':00');
      <?php else: ?>
      console.log('User logged in, showing booking popup');
      // Open booking popup with pre-filled data for logged-in users
      // Truyền thêm thông tin sân hiện tại vào popup
      openBookingPopup(dateString, startHour + ':00', endHour + ':00', currentCourt);
      <?php endif; ?>
    }

    // Add click event listeners to time slot cells
    function addTimeSlotClickListeners() {
      const timeSlots = document.querySelectorAll('.time-slot-cell');
      console.log('Found', timeSlots.length, 'time slots to add listeners to');
      timeSlots.forEach((slot, index) => {
        // Remove existing listeners to prevent duplicates
        slot.removeEventListener('click', handleTimeSlotClick);
        // Add new listener
        slot.addEventListener('click', handleTimeSlotClick);
        console.log('Added click listener to slot', index);
      });
    }

    // Initial setup
    addTimeSlotClickListeners();

    // Re-add listeners when schedule updates
    const originalUpdateTimeSlots = updateTimeSlots;
    updateTimeSlots = function(bookings) {
      originalUpdateTimeSlots(bookings);
      // Add a small delay to ensure DOM is updated
      setTimeout(addTimeSlotClickListeners, 100);
      
      // Log the update for debugging
      console.log('Time slots updated with bookings:', bookings);
    };

    // Also add listeners when DOM is fully loaded
    document.addEventListener('DOMContentLoaded', function() {
      console.log('DOM loaded, adding time slot listeners');
      setTimeout(addTimeSlotClickListeners, 200);
      

    });
  });

  // User dropdown functionality
  function toggleUserDropdown() {
    const dropdown = document.getElementById('userDropdown');
    const arrow = document.querySelector('.user-avatar .dropdown-arrow');
    
    dropdown.classList.toggle('show');
    arrow.classList.toggle('rotated');
  }

     // Close dropdown when clicking outside
   document.addEventListener('click', function(event) {
     const userAvatar = document.querySelector('.user-avatar');
     const dropdown = document.getElementById('userDropdown');
     
     if (userAvatar && !userAvatar.contains(event.target) && dropdown) {
       dropdown.classList.remove('show');
       const arrow = document.querySelector('.user-avatar .dropdown-arrow');
       if (arrow) arrow.classList.remove('rotated');
     }
   });

   // Booking form functionality
   <?php if(isset($_SESSION['user_id'])): ?>
   document.addEventListener('DOMContentLoaded', function() {
     const startTimeSelect = document.getElementById('startTime');
     const endTimeSelect = document.getElementById('endTime');
     const courtSelect = document.getElementById('courtSelect');
     const pricePreview = document.getElementById('pricePreview');
     const totalPriceSpan = document.getElementById('totalPrice');
     const submitBtn = document.getElementById('submitBtn');
     const bookingForm = document.getElementById('bookingForm');

     // Function to update time slot availability in main form
     function updateFormTimeSlotAvailability() {
       const selectedDate = document.getElementById('bookingDate').value;
       const selectedCourt = courtSelect.value;
       
       if (!selectedDate || !selectedCourt) return;
       
       // Get current bookings for the selected date and court
       fetch(`get_bookings.php?start_date=${selectedDate}&end_date=${selectedDate}&court_id=${selectedCourt}`)
         .then(response => response.json())
         .then(data => {
           if (data.success) {
             const bookings = data.bookings;
             
             // Update start time options
             updateTimeSelectOptions(startTimeSelect, bookings, 'start');
             // Update end time options
             updateTimeSelectOptions(endTimeSelect, bookings, 'end');
           }
         })
         .catch(error => {
           console.error('Error fetching bookings for main form:', error);
         });
     }

     // Function to update time select options based on availability
     function updateTimeSelectOptions(timeSelect, bookings, type) {
       const currentValue = timeSelect.value;
       const options = timeSelect.querySelectorAll('option');
       
       options.forEach(option => {
         if (option.value === '') return; // Skip placeholder option
         
         const time = option.value;
         const isBooked = isTimeSlotBooked(time, bookings, type);
         
         if (isBooked) {
           option.disabled = true;
           option.setAttribute('data-booked', 'true');
           option.style.color = '#999';
           option.style.backgroundColor = '#f8f9fa';
           option.textContent = option.textContent + ' (Đã đặt)';
         } else {
           option.disabled = false;
           option.removeAttribute('data-booked');
           option.style.color = '';
           option.style.backgroundColor = '';
           option.textContent = option.textContent.replace(' (Đã đặt)', '');
         }
       });
       
       // If current value is now disabled, clear it
       if (timeSelect.value && timeSelect.querySelector(`option[value="${timeSelect.value}"]`).disabled) {
         timeSelect.value = '';
         calculatePrice();
         validateForm();
       }
     }

     // Function to check if a time slot is booked
     function isTimeSlotBooked(time, bookings, type) {
       return bookings.some(booking => {
         // Bỏ qua các booking đã bị hủy
         if (booking.status === 'cancelled') {
           return false;
         }
         
         if (type === 'start') {
           // For start time, check if the slot conflicts with existing bookings
           const startHour = parseInt(time.split(':')[0]);
           const endHour = parseInt(time.split(':')[0]) + 1;
           
           return booking.start_time <= time && booking.end_time > time;
         } else {
           // For end time, check if the slot conflicts with existing bookings
           const startHour = parseInt(time.split(':')[0]);
           
           return booking.start_time < time && booking.end_time >= time;
         }
       });
     }

     // Calculate total price based on time duration
     function calculatePrice() {
       const startTime = startTimeSelect.value;
       const endTime = endTimeSelect.value;
       const selectedOption = courtSelect.options[courtSelect.selectedIndex];
       const courtId = selectedOption ? selectedOption.value : null;
       
       if (startTime && endTime && courtId) {
         const start = new Date(`2000-01-01 ${startTime}`);
         const end = new Date(`2000-01-01 ${endTime}`);
         
         if (end <= start) {
           totalPriceSpan.textContent = 'Thời gian không hợp lệ';
           pricePreview.style.display = 'block';
           return 0;
         }
         
         const totalPrice = computeTotalPrice(courtId, startTime, endTime);
         totalPriceSpan.textContent = (parseInt(totalPrice, 10)).toLocaleString('vi-VN') + 'đ';
         pricePreview.style.display = 'block';
         
         return totalPrice;
       } else {
         pricePreview.style.display = 'none';
         return 0;
       }
     }

     // Check if form is valid
     function validateForm() {
       const date = document.getElementById('bookingDate').value;
       const startTime = startTimeSelect.value;
       const endTime = endTimeSelect.value;
       const court = courtSelect.value;
       
       const isValid = date && startTime && endTime && court;
       submitBtn.disabled = !isValid;
       
       return isValid;
     }

     // Event listeners
     startTimeSelect.addEventListener('change', function() {
       calculatePrice();
       validateForm();
     });

     endTimeSelect.addEventListener('change', function() {
       // Kiểm tra thời gian hợp lệ
       const startTime = startTimeSelect.value;
       const endTime = endTimeSelect.value;
       
       if (startTime && endTime) {
         const start = new Date(`2000-01-01 ${startTime}`);
         const end = new Date(`2000-01-01 ${endTime}`);
         
         if (end <= start) {
           alert('Giờ kết thúc phải sau giờ bắt đầu!');
           endTimeSelect.value = '';
           return;
         }
       }
       
       calculatePrice();
       validateForm();
     });

     courtSelect.addEventListener('change', function() {
       updateFormTimeSlotAvailability();
       calculatePrice();
       validateForm();
     });

     document.getElementById('bookingDate').addEventListener('change', function() {
       updateFormTimeSlotAvailability();
       validateForm();
     });

     // Form submission
     bookingForm.addEventListener('submit', function(e) {
       const pm = document.getElementById('paymentMethod');
       const isVNPay = pm && pm.value === 'vnpay';
       if (!validateForm()) {
         e.preventDefault();
         alert('Vui lòng điền đầy đủ thông tin bắt buộc!');
         return;
       }

       // Cho VNPay: submit bình thường để server redirect
       if (isVNPay) {
         // Store booking data in sessionStorage for later use
         const bookingData = {
           customer_name: document.querySelector('input[name="customer_name"]').value,
           court_id: document.getElementById('courtSelect').value,
           court_name: document.querySelector('#courtSelect option:checked').textContent.split(' - ')[0],
           booking_date: document.getElementById('bookingDate').value,
           start_time: document.getElementById('startTime').value,
           end_time: document.getElementById('endTime').value,
           total_price: calculatePrice(),
           payment_method: pm.value
         };
         
         sessionStorage.setItem('pending_booking_data', JSON.stringify(bookingData));
         console.log('Stored booking data for online payment:', bookingData);
         return;
       }

       // Show loading state
       submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
       submitBtn.disabled = true;

       // Submit form via AJAX
       const formData = new FormData(this);
       
       fetch('process_booking.php', {
         method: 'POST',
         body: formData,
         headers: {
           'X-Requested-With': 'XMLHttpRequest' // Đánh dấu request là AJAX
         }
       })
       .then(response => {
         if (!response.ok) {
           throw new Error('Network response was not ok');
         }
         return response.json();
       })
       .then(result => {
         console.log('Form submission result:', result);
         
         // Reset button state
         submitBtn.innerHTML = '<i class="fas fa-calendar-check"></i> Đặt sân ngay';
         submitBtn.disabled = false;
         
         // Check if booking was successful
         if (result.success) {
           // Clear any error messages and refresh court data
           refreshCourtDataAndClearErrors();
           
           // Sử dụng dữ liệu từ phản hồi JSON
           const bookingId = result.booking_id;
           const courtName = result.court_name;
           const totalPrice = result.total_price;
           
           console.log('Preparing success popup data:', {
             booking_id: bookingId,
             court_name: courtName,
             booking_date: document.getElementById('bookingDate').value,
             start_time: document.getElementById('startTime').value,
             end_time: document.getElementById('endTime').value,
             customer_name: document.querySelector('input[name="customer_name"]').value,
             total_price: totalPrice,
             payment_method: (document.getElementById('paymentMethod') && document.getElementById('paymentMethod').value) || 'cod'
           });
           
           // Show success popup
           showSuccessPopup({
             booking_id: bookingId,
             court_name: courtName,
             booking_date: result.booking_date || document.getElementById('bookingDate').value,
             start_time: result.start_time || document.getElementById('startTime').value,
             end_time: result.end_time || document.getElementById('endTime').value,
             customer_name: document.querySelector('input[name="customer_name"]').value,
             total_price: totalPrice,
             payment_method: result.payment_method || (document.getElementById('paymentMethod') && document.getElementById('paymentMethod').value) || 'cod'
           });
           
           // Reset form
           this.reset();
           document.querySelector('#pricePreview').innerHTML = '<strong>Tổng tiền: <span id="totalPrice">0đ</span></strong>';
           document.querySelector('#pricePreview').style.display = 'none';
           
           // Refresh court data and clear errors
           setTimeout(() => refreshCourtDataAndClearErrors(), 500);
           
           // Reset submit button state
           submitBtn.disabled = true;
           
           // Note: Court data will be reloaded automatically by showSuccessPopup
            // No need to reload here to avoid duplicate reloads
         } else {
           // If there's an error, show error message
           console.error('Booking failed:', result);
           alert('Có lỗi xảy ra khi đặt sân. Vui lòng thử lại!');
         }
       })
       .catch(error => {
         console.error('Error:', error);
         // Reset button state
         submitBtn.innerHTML = '<i class="fas fa-calendar-check"></i> Đặt sân ngay';
         submitBtn.disabled = false;
         alert('Có lỗi xảy ra. Vui lòng thử lại!');
       });
     });

     // Set minimum date to today
     const today = new Date().toISOString().split('T')[0];
     document.getElementById('bookingDate').min = today;
     
     // Check availability when form loads
     setTimeout(() => {
       if (document.getElementById('bookingDate').value && courtSelect.value) {
         updateFormTimeSlotAvailability();
       }
     }, 500);
   });

   // Check for pending booking after login and open popup
   <?php if($pendingBooking): ?>
   document.addEventListener('DOMContentLoaded', function() {
     // Wait a bit for the page to fully load
     setTimeout(() => {
       openBookingPopup('<?php echo $pendingBooking['date']; ?>', '<?php echo $pendingBooking['start_time']; ?>', '<?php echo $pendingBooking['end_time']; ?>');
     }, 500);
   });
   <?php endif; ?>

       // Function to open time slot selector
    function openTimeSlotSelector() {
      // Scroll to calendar section
      document.querySelector('.booking-calendar').scrollIntoView({
        behavior: 'smooth'
      });
    }

    // Function to open booking popup
    function openBookingPopup(selectedDate, startTime, endTime, selectedCourtId = null) {
      console.log('🔴 openBookingPopup called at:', new Date().toLocaleTimeString(), { selectedDate, startTime, endTime, selectedCourtId });
      console.trace('Call stack:');
      
      // Ensure selectedDate is in YYYY-MM-DD format for HTML date input
      let formattedDate = selectedDate;
      if (selectedDate && typeof selectedDate === 'string') {
        // If date is in DD/MM/YYYY format, convert to YYYY-MM-DD
        if (selectedDate.includes('/')) {
          const parts = selectedDate.split('/');
          if (parts.length === 3) {
            formattedDate = `${parts[2]}-${parts[1].padStart(2, '0')}-${parts[0].padStart(2, '0')}`;
          }
        }
        // If date is already in YYYY-MM-DD format, use as is
        else if (selectedDate.includes('-')) {
          formattedDate = selectedDate;
        }
      }
      
      console.log('Formatted date for popup:', formattedDate);
      
      // Sử dụng sân được chọn hoặc sân hiện tại
      const courtToUse = selectedCourtId || currentCourt;
      
      // Create popup modal
      const popup = document.createElement('div');
      popup.className = 'booking-popup-overlay';
      popup.innerHTML = `
        <div class="booking-popup">
          <div class="popup-header">
            <h3>Đặt sân cầu lông</h3>
            <button class="close-popup" onclick="closeBookingPopup()">
              <i class="fas fa-times"></i>
            </button>
          </div>
          <div class="popup-content">
            <div class="selected-time-info">
              <i class="fas fa-calendar-alt"></i>
              <strong>Thời gian đã chọn:</strong> ${formattedDate} từ ${startTime} đến ${endTime}
            </div>
            <form id="popupBookingForm" method="POST" action="process_booking.php">
              <div>
                <input type="text" name="customer_name" placeholder="Họ và tên" 
                       value="<?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : ''; ?>" readonly>
                <small style="color: #666; font-size: 0.8rem;">
                  <i class="fas fa-info-circle"></i> Thông tin từ tài khoản của bạn
                </small>
              </div>
              
              <div>
                <input type="tel" name="customer_phone" placeholder="Số điện thoại" 
                       value="<?php echo isset($_SESSION['phone']) ? htmlspecialchars($_SESSION['phone']) : ''; ?>" readonly>
              </div>
              
              <div>
                <input type="date" name="booking_date" value="${formattedDate}" readonly>
                <small style="color: #666; font-size: 0.8rem;">
                  <i class="fas fa-info-circle"></i> Ngày đã chọn từ lịch
                </small>
              </div>
              
              <div class="time-input-group">
                <div class="time-input">
                  <label for="popupStartTime">Giờ bắt đầu:</label>
                  <select name="start_time" id="popupStartTime" required>
                    <option value="">Chọn giờ bắt đầu</option>
                    <option value="05:00" ${startTime === '05:00' ? 'selected' : ''}>05:00</option>
                    <option value="06:00" ${startTime === '06:00' ? 'selected' : ''}>06:00</option>
                    <option value="07:00" ${startTime === '07:00' ? 'selected' : ''}>07:00</option>
                    <option value="08:00" ${startTime === '08:00' ? 'selected' : ''}>08:00</option>
                    <option value="09:00" ${startTime === '09:00' ? 'selected' : ''}>09:00</option>
                    <option value="10:00" ${startTime === '10:00' ? 'selected' : ''}>10:00</option>
                    <option value="11:00" ${startTime === '11:00' ? 'selected' : ''}>11:00</option>
                    <option value="12:00" ${startTime === '12:00' ? 'selected' : ''}>12:00</option>
                    <option value="13:00" ${startTime === '13:00' ? 'selected' : ''}>13:00</option>
                    <option value="14:00" ${startTime === '14:00' ? 'selected' : ''}>14:00</option>
                    <option value="15:00" ${startTime === '15:00' ? 'selected' : ''}>15:00</option>
                    <option value="16:00" ${startTime === '16:00' ? 'selected' : ''}>16:00</option>
                    <option value="17:00" ${startTime === '17:00' ? 'selected' : ''}>17:00</option>
                    <option value="18:00" ${startTime === '18:00' ? 'selected' : ''}>18:00</option>
                    <option value="19:00" ${startTime === '19:00' ? 'selected' : ''}>19:00</option>
                    <option value="20:00" ${startTime === '20:00' ? 'selected' : ''}>20:00</option>
                    <option value="21:00" ${startTime === '21:00' ? 'selected' : ''}>21:00</option>
                  </select>
                </div>
                
                <div class="time-input">
                  <label for="popupEndTime">Giờ kết thúc:</label>
                  <select name="end_time" id="popupEndTime" required>
                    <option value="">Chọn giờ kết thúc</option>
                    <option value="06:00" ${endTime === '06:00' ? 'selected' : ''}>06:00</option>
                    <option value="07:00" ${endTime === '07:00' ? 'selected' : ''}>07:00</option>
                    <option value="08:00" ${endTime === '08:00' ? 'selected' : ''}>08:00</option>
                    <option value="09:00" ${endTime === '09:00' ? 'selected' : ''}>09:00</option>
                    <option value="10:00" ${endTime === '10:00' ? 'selected' : ''}>10:00</option>
                    <option value="11:00" ${endTime === '11:00' ? 'selected' : ''}>11:00</option>
                    <option value="12:00" ${endTime === '12:00' ? 'selected' : ''}>12:00</option>
                    <option value="13:00" ${endTime === '13:00' ? 'selected' : ''}>13:00</option>
                    <option value="14:00" ${endTime === '14:00' ? 'selected' : ''}>14:00</option>
                    <option value="15:00" ${endTime === '15:00' ? 'selected' : ''}>15:00</option>
                    <option value="16:00" ${endTime === '16:00' ? 'selected' : ''}>16:00</option>
                    <option value="17:00" ${endTime === '17:00' ? 'selected' : ''}>17:00</option>
                    <option value="18:00" ${endTime === '18:00' ? 'selected' : ''}>18:00</option>
                    <option value="19:00" ${endTime === '19:00' ? 'selected' : ''}>19:00</option>
                    <option value="20:00" ${endTime === '20:00' ? 'selected' : ''}>20:00</option>
                    <option value="21:00" ${endTime === '21:00' ? 'selected' : ''}>21:00</option>
                    <option value="22:00" ${endTime === '22:00' ? 'selected' : ''}>22:00</option>
                  </select>
                </div>
              </div>
              
              <div>
                <select name="court_id" id="popupCourtSelect" required>
                  <option value="">Chọn sân</option>
                  <?php foreach ($courts as $court): ?>
                    <option value="<?php echo $court['court_id']; ?>" 
                            ${courtToUse === '<?php echo $court['court_id']; ?>' ? 'selected' : ''}>
                      <?php echo htmlspecialchars($court['court_name']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              
              <div>
                <textarea name="notes" placeholder="Ghi chú (tùy chọn)" rows="4"></textarea>
              </div>
              
              <div class="price-preview" id="popupPricePreview" style="display: none;">
                <strong>Tổng tiền: <span id="popupTotalPrice">0đ</span></strong>
              </div>
              
              <div>
                <label for="popupPaymentMethod" style="display:block; margin-bottom:6px; color:#555;">Phương thức thanh toán</label>
                <select name="payment_method" id="popupPaymentMethod" required>
                  <option value="cod" selected>Thanh toán tại sân</option>
                  <option value="vnpay">VNPay</option>
                </select>
              </div>
              
              <div class="popup-buttons">
                <button type="button" class="cancel-btn" onclick="closeBookingPopup()">
                  <i class="fas fa-times"></i> Hủy
                </button>
                <button type="submit" class="submit-btn" id="popupSubmitBtn" disabled>
                  <i class="fas fa-check"></i> Đặt sân
                </button>
              </div>
            </form>
          </div>
        </div>
      `;
      
      document.body.appendChild(popup);
      
      // Add event listeners for popup form
      setupPopupFormHandlers();
    }

    // Function to close booking popup
    function closeBookingPopup() {
      const popup = document.querySelector('.booking-popup-overlay');
      if (popup) {
        popup.remove();
      }
    }

    // Function to setup popup form handlers
    function setupPopupFormHandlers() {
      const startTimeSelect = document.getElementById('popupStartTime');
      const endTimeSelect = document.getElementById('popupEndTime');
      const courtSelect = document.getElementById('popupCourtSelect');
      const pricePreview = document.getElementById('popupPricePreview');
      const totalPriceSpan = document.getElementById('popupTotalPrice');
      const submitBtn = document.getElementById('popupSubmitBtn');
      const bookingForm = document.getElementById('popupBookingForm');

      // Function to update time slot availability in form
      function updateFormTimeSlotAvailability() {
        const selectedDate = document.querySelector('input[name="booking_date"]').value;
        const selectedCourt = courtSelect.value;
        
        if (!selectedDate || !selectedCourt) return;
        
        // Get current bookings for the selected date and court
        fetch(`get_bookings.php?start_date=${selectedDate}&end_date=${selectedDate}&court_id=${selectedCourt}`)
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              const bookings = data.bookings;
              
              // Update start time options
              updateTimeSelectOptions(startTimeSelect, bookings, 'start');
              // Update end time options
              updateTimeSelectOptions(endTimeSelect, bookings, 'end');
            }
          })
          .catch(error => {
            console.error('Error fetching bookings for form:', error);
          });
      }

      // Function to update time select options based on availability
      function updateTimeSelectOptions(timeSelect, bookings, type) {
        const currentValue = timeSelect.value;
        const options = timeSelect.querySelectorAll('option');
        
        options.forEach(option => {
          if (option.value === '') return; // Skip placeholder option
          
          const time = option.value;
          const isBooked = isTimeSlotBooked(time, bookings, type);
          
                     if (isBooked) {
             option.disabled = true;
             option.setAttribute('data-booked', 'true');
             option.style.color = '#999';
             option.style.backgroundColor = '#f8f9fa';
             option.textContent = option.textContent + ' (Đã đặt)';
           } else {
             option.disabled = false;
             option.removeAttribute('data-booked');
             option.style.color = '';
             option.style.backgroundColor = '';
             option.textContent = option.textContent.replace(' (Đã đặt)', '');
           }
        });
        
        // If current value is now disabled, clear it
        if (timeSelect.value && timeSelect.querySelector(`option[value="${timeSelect.value}"]`).disabled) {
          timeSelect.value = '';
          calculatePopupPrice();
          validatePopupForm();
        }
      }

      // Function to check if a time slot is booked
      function isTimeSlotBooked(time, bookings, type) {
        return bookings.some(booking => {
          // Bỏ qua các booking đã bị hủy
          if (booking.status === 'cancelled') {
            return false;
          }
          
          if (type === 'start') {
            // For start time, check if the slot conflicts with existing bookings
            const startHour = parseInt(time.split(':')[0]);
            const endHour = parseInt(time.split(':')[0]) + 1;
            
            return booking.start_time <= time && booking.end_time > time;
          } else {
            // For end time, check if the slot conflicts with existing bookings
            const startHour = parseInt(time.split(':')[0]);
            
            return booking.start_time < time && booking.end_time >= time;
          }
        });
      }

      // Calculate total price based on time duration
      function calculatePopupPrice() {
        const startTime = startTimeSelect.value;
        const endTime = endTimeSelect.value;
        const selectedOption = courtSelect.options[courtSelect.selectedIndex];
        const courtId = selectedOption ? selectedOption.value : null;
        
        if (startTime && endTime && courtId) {
          const start = new Date(`2000-01-01 ${startTime}`);
          const end = new Date(`2000-01-01 ${endTime}`);
          
          if (end <= start) {
            totalPriceSpan.textContent = 'Thời gian không hợp lệ';
            pricePreview.style.display = 'block';
            return 0;
          }
          
          const totalPrice = computeTotalPrice(courtId, startTime, endTime);
          totalPriceSpan.textContent = (parseInt(totalPrice, 10)).toLocaleString('vi-VN') + 'đ';
          pricePreview.style.display = 'block';
          
          return totalPrice;
        } else {
          pricePreview.style.display = 'none';
          return 0;
        }
      }

      // Check if popup form is valid
      function validatePopupForm() {
        const startTime = startTimeSelect.value;
        const endTime = endTimeSelect.value;
        const court = courtSelect.value;
        
        const isValid = startTime && endTime && court;
        submitBtn.disabled = !isValid;
        
        return isValid;
      }

      // Event listeners for popup form
      startTimeSelect.addEventListener('change', function() {
        calculatePopupPrice();
        validatePopupForm();
      });

      endTimeSelect.addEventListener('change', function() {
        // Kiểm tra thời gian hợp lệ
        const startTime = startTimeSelect.value;
        const endTime = endTimeSelect.value;
        
        if (startTime && endTime) {
          const start = new Date(`2000-01-01 ${startTime}`);
          const end = new Date(`2000-01-01 ${endTime}`);
          
          if (end <= start) {
            alert('Giờ kết thúc phải sau giờ bắt đầu!');
            endTimeSelect.value = '';
            return;
          }
        }
        
        calculatePopupPrice();
        validatePopupForm();
      });

      courtSelect.addEventListener('change', function() {
        updateFormTimeSlotAvailability();
        calculatePopupPrice();
        validatePopupForm();
      });

      // Form submission
      bookingForm.addEventListener('submit', function(e) {
        const pm = document.getElementById('popupPaymentMethod');
        const isVNPay = pm && pm.value === 'vnpay';
        
        if (!validatePopupForm()) {
          e.preventDefault();
          alert('Vui lòng điền đầy đủ thông tin bắt buộc!');
          return;
        }

        // Cho VNPay: submit bình thường để server redirect
        if (isVNPay) {
          return;
        }

        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
        submitBtn.disabled = true;

        // Submit form via AJAX
        const formData = new FormData(this);
        
        fetch('process_booking.php', {
          method: 'POST',
          body: formData,
          headers: {
            'X-Requested-With': 'XMLHttpRequest' // Đánh dấu request là AJAX
          }
        })
        .then(response => {
          if (!response.ok) {
            throw new Error('Network response was not ok');
          }
          return response.json();
        })
        .then(result => {
          console.log('Popup form submission result:', result);
          
          // Reset button state
          submitBtn.innerHTML = '<i class="fas fa-check"></i> Đặt sân';
          submitBtn.disabled = false;
          
          // Check if booking was successful
          if (result.success) {
            // Clear any error messages and refresh court data
            refreshCourtDataAndClearErrors();
            
            // Use data from JSON response
            const bookingId = result.booking_id;
            const courtName = result.court_name;
            const totalPrice = result.total_price;
            
            // Get booking date from the selected-time-info text if input is empty
            let finalDate = document.querySelector('input[name="booking_date"]').value;
            if (!finalDate) {
              // Extract date from selected-time-info text
              const timeInfoText = document.querySelector('.selected-time-info').textContent;
              const dateMatch = timeInfoText.match(/(\d{4}-\d{2}-\d{2})/);
              if (dateMatch) {
                finalDate = dateMatch[1];
              }
            }
            
            console.log('Preparing success popup data from popup form:', {
              booking_id: bookingId,
              court_name: courtName,
              booking_date: finalDate,
              start_time: startTimeSelect.value,
              end_time: endTimeSelect.value,
              customer_name: document.querySelector('input[name="customer_name"]').value,
              total_price: totalPrice,
              payment_method: (document.getElementById('popupPaymentMethod') && document.getElementById('popupPaymentMethod').value) || 'cod'
            });
            
            // Close the booking popup first
            closeBookingPopup();
            
            // Show success popup
            setTimeout(() => {
              showSuccessPopup({
                booking_id: bookingId,
                court_name: courtName,
                booking_date: result.booking_date || finalDate,
                start_time: result.start_time || startTimeSelect.value,
                end_time: result.end_time || endTimeSelect.value,
                customer_name: document.querySelector('input[name="customer_name"]').value,
                total_price: totalPrice,
                payment_method: result.payment_method || (document.getElementById('popupPaymentMethod') && document.getElementById('popupPaymentMethod').value) || 'cod'
              });
              
                             // Note: Court data will be reloaded automatically by showSuccessPopup
               // No need to reload here to avoid duplicate reloads
            }, 300);
            
          } else {
            // If there's an error, show error message
            console.error('Popup booking failed:', result);
            alert('Có lỗi xảy ra khi đặt sân. Vui lòng thử lại!');
          }
        })
        .catch(error => {
          console.error('Error submitting popup form:', error);
          // Reset button state
          submitBtn.innerHTML = '<i class="fas fa-check"></i> Đặt sân';
          submitBtn.disabled = false;
          alert('Có lỗi xảy ra. Vui lòng thử lại!');
        });
      });

      // Initial calculation and availability check
      calculatePopupPrice();
      validatePopupForm();
      
      // Check availability when form opens
      setTimeout(() => {
        updateFormTimeSlotAvailability();
      }, 100);
    }
   <?php endif; ?>

   // Function to show success popup
   function showSuccessPopup(bookingData) {
     console.log('Showing success popup with data:', bookingData);
     
     // Add class to body to hide all error messages via CSS
     document.body.classList.add('showing-success-popup');
     
     // Debug date information
     console.log('Date debugging:');
     console.log('- Raw booking_date:', bookingData.booking_date);
     console.log('- Type of booking_date:', typeof bookingData.booking_date);
     console.log('- Is valid date string:', bookingData.booking_date && typeof bookingData.booking_date === 'string');
     
     // Test date formatting
     if (bookingData.booking_date) {
       const testDate = new Date(bookingData.booking_date);
       console.log('- Test Date object:', testDate);
       console.log('- Is valid Date:', !isNaN(testDate.getTime()));
       console.log('- Date string:', testDate.toString());
     }
     
     // Validate required data
     if (!bookingData.booking_id || !bookingData.court_name) {
       console.error('Missing required booking data:', bookingData);
       alert('Có lỗi xảy ra khi hiển thị thông tin đặt sân!');
       return;
     }
     
     // Remove any existing popup first
     const existingPopup = document.querySelector('.success-popup-overlay');
     if (existingPopup) {
       existingPopup.remove();
     }
     
     // Create popup modal
     const popup = document.createElement('div');
     popup.className = 'success-popup-overlay';
     popup.style.cssText = `
       position: fixed;
       top: 0;
       left: 0;
       width: 100%;
       height: 100%;
       background: rgba(0, 0, 0, 0.6);
       display: flex;
       align-items: center;
       justify-content: center;
       z-index: 10000;
       opacity: 0;
       transition: opacity 0.3s ease;
     `;
     popup.innerHTML = `
       <div class="success-popup" style="
         background: white;
         border-radius: 15px;
         padding: 0;
         max-width: 500px;
         width: 90%;
         max-height: 90vh;
         overflow-y: auto;
         transform: translateY(-50px) scale(0.9);
         transition: all 0.3s ease;
         box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
         position: relative;
       ">
         <div class="success-popup-header">
           <h3>
             <i class="fas fa-check-circle success-icon"></i>
             Đặt sân thành công!
           </h3>
           <button class="close-success-popup" onclick="closeSuccessPopup()">
             <i class="fas fa-times"></i>
           </button>
         </div>
         <div class="success-popup-content">
           <p style="font-size: 1.1rem; color: #28a745; margin-bottom: 20px;">
             <i class="fas fa-thumbs-up"></i>
             Cảm ơn bạn đã tin tưởng dịch vụ của chúng tôi!
           </p>
           
           <div class="booking-details">
             <div class="booking-detail-row">
               <span class="booking-detail-label">Mã đặt sân:</span>
               <span class="booking-id">#${bookingData.booking_id}</span>
             </div>
             <div class="booking-detail-row">
               <span class="booking-detail-label">Sân:</span>
               <span class="booking-detail-value">${bookingData.court_name}</span>
             </div>
             <div class="booking-detail-row">
               <span class="booking-detail-label">Ngày:</span>
               <span class="booking-detail-value">${formatDateSimple(bookingData.booking_date)}</span>
             </div>
             <div class="booking-detail-row">
               <span class="booking-detail-label">Giờ:</span>
               <span class="booking-detail-value">${bookingData.start_time} - ${bookingData.end_time}</span>
             </div>
             <div class="booking-detail-row">
               <span class="booking-detail-label">Tổng tiền:</span>
               <span class="booking-detail-value" style="font-size: 1.2rem; font-weight: bold;">
                 ${parseInt(bookingData.total_price).toLocaleString('vi-VN')}đ
               </span>
             </div>
            <div class="booking-detail-row payment-method-row">
             <span class="booking-detail-label">Phương thức thanh toán:</span>
             <span class="booking-detail-value">${
               bookingData.payment_method === 'vnpay' ? 'VNPay' : 
               'Thanh toán tại sân'
             }</span>
            </div>
           </div>
           
           <p style="color: #6c757d; font-size: 0.9rem; margin: 20px 0;">
             <i class="fas fa-info-circle"></i>
             Booking của bạn đang chờ xác nhận. Chúng tôi sẽ liên hệ với bạn trong thời gian sớm nhất.
           </p>
           
           <div class="success-actions">
             <a href="my_bookings.php" class="success-btn primary">
               <i class="fas fa-calendar-check"></i>
               Xem booking của tôi
             </a>
             <button onclick="closeSuccessPopup()" class="success-btn secondary">
               <i class="fas fa-times"></i>
               Đóng
             </button>
           </div>
         </div>
       </div>
     `;
     
     // Add popup to body
     document.body.appendChild(popup);
     
     // Force reflow to ensure DOM is ready
     popup.offsetHeight;
     
     // Add fade-in animation with delay
     setTimeout(() => {
       popup.style.opacity = '1';
       const successPopup = popup.querySelector('.success-popup');
       if (successPopup) {
         successPopup.style.transform = 'translateY(0) scale(1)';
       }
       console.log('Success popup shown successfully');
     }, 150);
     
     // Auto close after 15 seconds (increased from 10)
     setTimeout(() => {
       if (popup.parentNode) {
         closeSuccessPopup();
       }
     }, 15000);
     
     // Add click outside to close functionality
     popup.addEventListener('click', function(e) {
       if (e.target === popup) {
         closeSuccessPopup();
       }
     });
     
     // Add ESC key to close functionality
     const handleEscKey = function(e) {
       if (e.key === 'Escape') {
         closeSuccessPopup();
         document.removeEventListener('keydown', handleEscKey);
       }
     };
     document.addEventListener('keydown', handleEscKey);
     
     // Auto reload court data after showing success popup
     // This will update the time slots to show the newly booked slot
     setTimeout(() => {
       console.log('Auto reloading court data after successful booking...');
       refreshCourtDataAndClearErrors();
     }, 1000); // Wait 1 second after popup shows to reload data
   }

   // Function to close success popup
   function closeSuccessPopup() {
     console.log('Closing success popup');
     
     // Remove class from body
     document.body.classList.remove('showing-success-popup');
     const popup = document.querySelector('.success-popup-overlay');
     if (popup) {
       // Smooth fade-out animation
       popup.style.opacity = '0';
       const successPopup = popup.querySelector('.success-popup');
       if (successPopup) {
         successPopup.style.transform = 'translateY(-50px) scale(0.9)';
       }
       
       // Wait for animation to complete then remove
       setTimeout(() => {
         if (popup.parentNode) {
           popup.remove();
           console.log('Success popup removed successfully');
           
           // Refresh court data and clear errors
           refreshCourtDataAndClearErrors();
         }
       }, 300);
     }
   }
   
   // Function to refresh court data and clear error messages
   function refreshCourtDataAndClearErrors() {
     console.log('Refreshing court data and clearing errors');
     
     // Clear any error messages
     const errorAlerts = document.querySelectorAll('.alert.alert-danger');
     errorAlerts.forEach(alert => {
       console.log('Removing error alert:', alert);
       alert.style.display = 'none';
     });
     
     // Also clear error messages in form sections
     const errorSections = document.querySelectorAll('.booking-section .alert-danger, .booking-section .loi');
     errorSections.forEach(section => {
       console.log('Hiding error section:', section);
       section.style.display = 'none';
     });
     
     // Hide any error messages that might be in a parent container
     const errorContainers = document.querySelectorAll('.loi, [class*="lỗi"], [class*="Lỗi"]');
     errorContainers.forEach(container => {
       console.log('Hiding error container:', container);
       container.style.display = 'none';
     });
     
     // Specific selector for the error box seen in screenshot
     const specificErrorBoxes = document.querySelectorAll('[class*="lỗi"], .alert');
     specificErrorBoxes.forEach(box => {
       console.log('Hiding specific error box:', box);
       box.style.display = 'none';
     });
     
     // Reload court data
     if (currentCourt) {
       console.log('Reloading data for court:', currentCourt);
       showLoadingIndicator();
       updateScheduleForCourt(currentCourt);
     }
   }

   // Function to format date to Vietnamese format
   function formatDateVN(dateString) {
     console.log('Formatting date:', dateString);
     
     if (!dateString) {
       console.warn('No date string provided');
       return 'Chưa có ngày';
     }
     
     try {
       // Handle different date formats
       let date;
       
       if (typeof dateString === 'string') {
         // If it's already a valid date string, use it directly
         if (dateString.includes('-')) {
           date = new Date(dateString);
         } else {
           // Try to parse other formats
           date = new Date(dateString);
         }
       } else {
         date = new Date(dateString);
       }
       
       // Check if date is valid
       if (isNaN(date.getTime())) {
         console.warn('Invalid date:', dateString);
         return 'Ngày không hợp lệ';
       }
       
       console.log('Parsed date:', date);
       
       // Format to Vietnamese locale
       let formattedDate;
       
       try {
         formattedDate = date.toLocaleDateString('vi-VN', {
           weekday: 'long',
           year: 'numeric',
           month: 'long',
           day: 'numeric'
         });
       } catch (localeError) {
         console.warn('Locale formatting failed, using fallback:', localeError);
         // Fallback formatting
         const days = ['Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
         const months = [
           'Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6',
           'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'
         ];
         
         const dayName = days[date.getDay()];
         const monthName = months[date.getMonth()];
         const day = date.getDate();
         const year = date.getFullYear();
         
         formattedDate = `${dayName}, ${day} ${monthName} năm ${year}`;
       }
       
       console.log('Formatted date:', formattedDate);
       return formattedDate;
       
     } catch (error) {
       console.error('Error formatting date:', error);
       return 'Lỗi định dạng ngày';
     }
   }
   
   // Alternative simple date formatting function
   function formatDateSimple(dateString) {
     console.log('formatDateSimple called with:', dateString);
     
     if (!dateString) {
       console.warn('No date string provided to formatDateSimple');
       return 'Chưa có ngày';
     }
     
     try {
       const date = new Date(dateString);
       
       if (isNaN(date.getTime())) {
         console.warn('Invalid date in formatDateSimple:', dateString);
         return 'Ngày không hợp lệ';
       }
       
       // Simple format: DD/MM/YYYY
       const day = String(date.getDate()).padStart(2, '0');
       const month = String(date.getMonth() + 1).padStart(2, '0');
       const year = date.getFullYear();
       
       const result = `${day}/${month}/${year}`;
       console.log('formatDateSimple result:', result);
       return result;
       
     } catch (error) {
       console.error('Error in simple date formatting:', error);
       return 'Lỗi ngày';
     }
   }

   // Check for booking success and show popup
   <?php if(isset($bookingSuccess) && isset($bookingSuccess['show_popup'])): ?>
   document.addEventListener('DOMContentLoaded', function() {
     // Wait a bit for the page to fully load
     setTimeout(() => {
       showSuccessPopup({
         booking_id: '<?php echo $bookingSuccess['booking_id']; ?>',
         court_name: '<?php echo addslashes($bookingSuccess['court_name']); ?>',
         booking_date: '<?php echo $bookingSuccess['booking_date']; ?>',
         start_time: '<?php echo $bookingSuccess['start_time']; ?>',
         end_time: '<?php echo $bookingSuccess['end_time']; ?>',
         total_price: '<?php echo $bookingSuccess['total_price']; ?>',
         payment_method: '<?php echo $bookingSuccess['payment_method']; ?>'
       });
     }, 500);
   });
   <?php endif; ?>

   // Back to Top Button Functionality
   document.addEventListener('DOMContentLoaded', function() {
     console.log('DOM loaded, initializing back to top button...');
     const backToTopBtn = document.getElementById('backToTopBtn');
     console.log('Back to top button element:', backToTopBtn);
     
     if (backToTopBtn) {
       console.log('Back to top button found successfully!');
       
       // Show button immediately for testing
       backToTopBtn.style.display = 'flex';
       backToTopBtn.style.opacity = '1';
       backToTopBtn.style.visibility = 'visible';
       backToTopBtn.style.transform = 'translateY(0)';
       
       // Show/hide button based on scroll position
       window.addEventListener('scroll', function() {
         console.log('Scroll detected, pageYOffset:', window.pageYOffset);
         if (window.pageYOffset > 300) { // Show after scrolling 300px
           backToTopBtn.classList.add('show');
           console.log('Adding show class');
         } else {
           backToTopBtn.classList.remove('show');
           console.log('Removing show class');
         }
       });
       
       // Smooth scroll to top function
       function scrollToTop() {
         console.log('Scroll to top clicked!');
         window.scrollTo({
           top: 0,
           behavior: 'smooth'
         });
       }
       
       // Add click event
       backToTopBtn.addEventListener('click', scrollToTop);
       
       console.log('Back to top button initialized successfully');
     } else {
       console.error('Back to top button not found!');
     }
   });


   </script>
   
   <!-- Back to Top Button -->
   <button class="back-to-top" id="backToTopBtn" title="Lên đầu trang" 
           style="position: fixed; bottom: 30px; right: 30px; width: 50px; height: 50px; 
                  background: linear-gradient(45deg, #667eea, #764ba2); color: white; 
                  border: none; border-radius: 50%; display: flex; align-items: center; 
                  justify-content: center; font-size: 18px; cursor: pointer; 
                  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3); opacity: 1; 
                  visibility: visible; z-index: 9999; transition: all 0.3s ease;">
     <i class="fas fa-chevron-up"></i>
   </button>
</body>
</html>