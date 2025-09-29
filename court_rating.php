<?php
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';
require_once 'includes/data_functions.php';

$page_title = "Đánh giá cửa hàng";
$success_message = '';
$error_message = '';

// Xử lý gửi đánh giá
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating'])) {
    $overall_rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);
    $user_id = $_SESSION['user_id'];
    
    try {
        // Kiểm tra xem user đã hoàn thành ít nhất một booking chưa
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as completed_bookings 
            FROM booking 
            WHERE account_id = ? AND status = 'completed'
        ");
        $stmt->execute([$user_id]);
        $completed_bookings = $stmt->fetch()['completed_bookings'];
        
        if ($completed_bookings == 0) {
            $error_message = "Bạn chỉ có thể đánh giá cửa hàng sau khi đã sử dụng dịch vụ và hoàn thành ít nhất một lần đặt sân.";
        } else {
            // Kiểm tra xem đã có đánh giá tổng thể chưa
            $stmt = $pdo->prepare("
                SELECT feedback_id, rating, comment 
                FROM feedback 
                WHERE account_id = ?
                LIMIT 1
            ");
            $stmt->execute([$user_id]);
            $existing_feedback = $stmt->fetch();
            
            if ($existing_feedback) {
                // Đã có đánh giá -> cập nhật
                $stmt = $pdo->prepare("
                    UPDATE feedback 
                    SET rating = ?, comment = ?, updated_at = NOW() 
                    WHERE feedback_id = ?
                ");
                $stmt->execute([$overall_rating, $comment, $existing_feedback['feedback_id']]);
                $success_message = "Cảm ơn bạn! Đánh giá cửa hàng của bạn đã được cập nhật thành công.";
            } else {
                // Chưa có đánh giá -> tạo mới
                $stmt = $pdo->prepare("
                    INSERT INTO feedback (account_id, rating, comment, created_at) 
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([$user_id, $overall_rating, $comment]);
                $success_message = "Cảm ơn bạn đã đánh giá! Ý kiến của bạn sẽ giúp chúng tôi cải thiện chất lượng dịch vụ.";
            }
        }
    } catch (PDOException $e) {
        $error_message = "Có lỗi xảy ra: " . $e->getMessage();
    }
}

// Lấy số lượng booking đã hoàn thành của user
$stmt = $pdo->prepare("
    SELECT COUNT(*) as completed_bookings 
    FROM booking 
    WHERE account_id = ? AND status = 'completed'
");
$stmt->execute([$_SESSION['user_id']]);
$user_completed_bookings = $stmt->fetch()['completed_bookings'];

// Lấy đánh giá hiện tại của user (nếu có)
$stmt = $pdo->prepare("
    SELECT rating, comment, created_at, updated_at
    FROM feedback 
    WHERE account_id = ?
    LIMIT 1
");
$stmt->execute([$_SESSION['user_id']]);
$user_current_rating = $stmt->fetch();

// Lấy thống kê đánh giá tổng thể của cửa hàng
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_ratings,
        AVG(rating) as average_rating,
        SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as rating_5,
        SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as rating_4,
        SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as rating_3,
        SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as rating_2,
        SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as rating_1
    FROM feedback
");
$stmt->execute();
$store_stats = $stmt->fetch();

// Lấy một số đánh giá gần đây để hiển thị
$stmt = $pdo->prepare("
    SELECT f.rating, f.comment, f.created_at, a.username
    FROM feedback f
    INNER JOIN account a ON f.account_id = a.account_id
    WHERE f.comment IS NOT NULL AND f.comment != ''
    ORDER BY f.created_at DESC
    LIMIT 5
");
$stmt->execute();
$recent_reviews = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - HP Badminton</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Court Rating page specific styles */
        .rating-main-content {
            background: #f8f9fa;
            min-height: calc(100vh - 400px);
            padding: 20px 0;
        }
        
        .rating-page-title {
            color: #333;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .star-rating {
            font-size: 2rem;
            cursor: pointer;
        }

        .star-rating .star {
            color: #ddd;
            transition: color 0.2s;
            margin-right: 0.2rem;
        }

        .star-rating .star:hover,
        .star-rating .star.active {
            color: #ffd700;
        }

        .rating-breakdown {
            text-align: left;
        }

        .review-item {
            border-left: 3px solid #ffc107 !important;
            background-color: #f8f9fa;
        }

        .progress {
            height: 8px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="rating-main-content">
        <div class="container">
            <h2 class="rating-page-title"><i class="fas fa-star"></i> Đánh Giá HP Badminton</h2>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Form đánh giá -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-edit"></i> Đánh giá cửa hàng của chúng tôi</h5>
                </div>
                <div class="card-body">
                    <?php if ($user_completed_bookings == 0): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-info-circle fa-3x mb-3"></i>
                            <h5>Chưa thể đánh giá</h5>
                            <p>Bạn cần hoàn thành ít nhất một lần đặt sân để có thể đánh giá cửa hàng.</p>
                            <a href="booking.php" class="btn btn-primary">
                                <i class="fas fa-calendar-plus"></i> Đặt sân ngay
                            </a>
                        </div>
                    <?php else: ?>
                        <form method="POST" id="ratingForm">
                            <?php if ($user_current_rating): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> 
                                    <strong>Bạn đã đánh giá cửa hàng này:</strong> 
                                    <?php echo $user_current_rating['rating']; ?>/5 ⭐ 
                                    vào ngày <?php echo date('d/m/Y H:i', strtotime($user_current_rating['created_at'])); ?>
                                    <?php if ($user_current_rating['updated_at'] != $user_current_rating['created_at']): ?>
                                        <br><small>Cập nhật lần cuối: <?php echo date('d/m/Y H:i', strtotime($user_current_rating['updated_at'])); ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-4">
                                <label class="form-label"><strong>Đánh giá tổng thể của bạn:</strong></label>
                                <div id="starRating" class="star-rating mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="far fa-star star" data-rating="<?php echo $i; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <input type="hidden" id="rating" name="rating" required 
                                       value="<?php echo $user_current_rating['rating'] ?? ''; ?>">
                                <small class="text-muted">Nhấp vào ngôi sao để đánh giá từ 1-5 sao</small>
                            </div>
                            
                            <div class="mb-4">
                                <label for="comment" class="form-label">Chia sẻ trải nghiệm của bạn (tùy chọn):</label>
                                <textarea class="form-control" id="comment" name="comment" rows="4" 
                                          placeholder="Chia sẻ trải nghiệm của bạn về HP Badminton: chất lượng sân, dịch vụ, giá cả, nhân viên..."><?php echo htmlspecialchars($user_current_rating['comment'] ?? ''); ?></textarea>
                            </div>
                            
                            <button type="submit" name="submit_rating" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane"></i> 
                                <?php echo $user_current_rating ? 'Cập nhật đánh giá' : 'Gửi đánh giá'; ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Thống kê và đánh giá -->
        <div class="col-lg-4">
            <!-- Thống kê tổng quan -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-chart-bar"></i> Thống kê đánh giá</h5>
                </div>
                <div class="card-body text-center">
                    <?php if ($store_stats['total_ratings'] > 0): ?>
                        <div class="mb-3">
                            <h2 class="text-warning">
                                <i class="fas fa-star"></i> 
                                <?php echo number_format($store_stats['average_rating'], 1); ?>/5
                            </h2>
                            <p class="text-muted">Từ <?php echo $store_stats['total_ratings']; ?> đánh giá</p>
                        </div>
                        
                        <!-- Biểu đồ đánh giá -->
                        <div class="rating-breakdown">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <?php 
                                $count = $store_stats["rating_$i"];
                                $percentage = $store_stats['total_ratings'] > 0 ? ($count / $store_stats['total_ratings']) * 100 : 0;
                                ?>
                                <div class="d-flex align-items-center mb-1">
                                    <span class="me-2"><?php echo $i; ?>⭐</span>
                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                        <div class="progress-bar bg-warning" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <span class="text-muted small"><?php echo $count; ?></span>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-muted py-3">
                            <i class="fas fa-star fa-3x mb-2"></i>
                            <p>Chưa có đánh giá nào</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Đánh giá gần đây -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-comments"></i> Đánh giá gần đây</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_reviews)): ?>
                        <?php foreach ($recent_reviews as $review): ?>
                            <div class="review-item mb-3 p-3 border-start border-warning">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <strong><?php echo htmlspecialchars($review['username']); ?></strong>
                                    <small class="text-muted"><?php echo date('d/m/Y', strtotime($review['created_at'])); ?></small>
                                </div>
                                <div class="mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa<?php echo $i <= $review['rating'] ? 's' : 'r'; ?> fa-star text-warning"></i>
                                    <?php endfor; ?>
                                </div>
                                <p class="mb-0 small text-muted"><?php echo htmlspecialchars($review['comment']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">Chưa có đánh giá nào.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/home.js"></script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    const stars = document.querySelectorAll('.star');
    const ratingInput = document.getElementById('rating');
    
    // Khởi tạo rating hiện tại nếu có
    const currentRating = ratingInput.value;
    if (currentRating) {
        updateStars(parseInt(currentRating));
    }
    
    // Xử lý khi nhấp vào sao
    stars.forEach(star => {
        star.addEventListener('click', function() {
            const rating = parseInt(this.dataset.rating);
            ratingInput.value = rating;
            updateStars(rating);
        });
        
        // Hiệu ứng hover
        star.addEventListener('mouseenter', function() {
            const rating = parseInt(this.dataset.rating);
            highlightStars(rating);
        });
    });
    
    // Reset khi rời khỏi vùng rating
    document.querySelector('.star-rating').addEventListener('mouseleave', function() {
        const currentRating = parseInt(ratingInput.value) || 0;
        updateStars(currentRating);
    });
    
    function updateStars(rating) {
        stars.forEach((star, index) => {
            if (index < rating) {
                star.classList.remove('far');
                star.classList.add('fas', 'active');
            } else {
                star.classList.remove('fas', 'active');
                star.classList.add('far');
            }
        });
    }
    
    function highlightStars(rating) {
        stars.forEach((star, index) => {
            if (index < rating) {
                star.classList.remove('far');
                star.classList.add('fas');
                star.style.color = '#ffd700';
            } else {
                star.classList.remove('fas');
                star.classList.add('far');
                star.style.color = '#ddd';
            }
        });
    }
});
</script>
</body>
</html>
