<?php
// Include database configuration
$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';

// Hàm lấy thông tin sân (chỉ sân available)
function getCourtInfo() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM court WHERE status = 'available'");
    return $stmt->fetchAll();
}

// Hàm lấy thông tin sân để hiển thị (bao gồm cả maintenance)
function getCourtsForDisplay() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM court ORDER BY court_id");
    return $stmt->fetchAll();
}

// Hàm lấy tất cả sân (bao gồm cả maintenance)

// Hàm lấy thông tin hoạt động của sân/thông báo
function getCourtActivities() {
    global $pdo;
    
    // Lấy các thông báo chung của hệ thống (account_id là NULL) để hiển thị ở trang chủ
    $stmt = $pdo->query("SELECT * FROM notification 
                        WHERE account_id IS NULL 
                        ORDER BY created_at DESC 
                        LIMIT 3");
    return $stmt->fetchAll();
}
function getAllCourts() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM court ORDER BY court_id");
    return $stmt->fetchAll();
}

// Hàm lấy thống kê đặt sân theo giờ (chỉ booking đang hoạt động)
function getBookingStats() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT 
            HOUR(start_time) as hour,
            COUNT(*) as booking_count
        FROM booking 
        WHERE status IN ('pending', 'confirmed')
        GROUP BY HOUR(start_time)
        ORDER BY hour
    ");
    return $stmt->fetchAll();
}

// Hàm lấy đánh giá từ khách hàng
function getCustomerReviews() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT 
            f.rating,
            f.comment,
            f.created_at,
            a.username,
            a.email
        FROM feedback f
        JOIN account a ON f.account_id = a.account_id
        WHERE f.comment IS NOT NULL AND f.comment != ''
        ORDER BY f.created_at DESC
        LIMIT 4
    ");
    return $stmt->fetchAll();
}

// Hàm lấy thông tin khuyến mãi
function getActivePromotions() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT * FROM promotion 
        WHERE status = 1 
        AND start_date <= NOW() 
        AND end_date >= NOW()
        ORDER BY start_date DESC
        LIMIT 1
    ");
    return $stmt->fetch();
}

// Hàm lấy tất cả thông tin khuyến mãi
function getAllPromotions() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT * FROM promotion 
        ORDER BY status DESC, start_date DESC
    ");
    return $stmt->fetchAll();
}

// Hàm lấy thông tin khuyến mãi theo ID
function getPromotionById($id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM promotion 
        WHERE promotion_id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Hàm lấy thông tin đặt sân theo ngày và giờ (chỉ những booking đang hoạt động)
function getBookingsByDateRange($startDate, $endDate) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT 
            b.booking_id,
            b.booking_date,
            b.start_time,
            b.end_time,
            b.status,
            b.court_id,
            c.court_name
        FROM booking b
        JOIN court c ON b.court_id = c.court_id
        WHERE b.booking_date BETWEEN ? AND ?
        AND b.status IN ('pending', 'confirmed')
        ORDER BY b.booking_date, b.start_time
    ");
    $stmt->execute([$startDate, $endDate]);
    return $stmt->fetchAll();
}

// Hàm lấy thông tin phụ kiện
function getAccessories() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM accessory WHERE stock_quantity > 0 ORDER BY name");
    return $stmt->fetchAll();
}

// Hàm lấy thông tin thuê đồ
function getRentalItems() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM rental_item WHERE status = 'available' AND stock_quantity > 0");
    return $stmt->fetchAll();
}

// Hàm tính tổng đánh giá
function getAverageRating() {
    global $pdo;
    $stmt = $pdo->query("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM feedback");
    return $stmt->fetch();
}

// Hàm lấy thông tin thống kê tổng quan
function getGeneralStats() {
    global $pdo;
    $stats = [];
    
    // Tổng số sân (tất cả)
    $stmt = $pdo->query("SELECT COUNT(*) as total_courts FROM court");
    $stats['total_courts'] = $stmt->fetch()['total_courts'];
    
    // Số sân có sẵn
    $stmt = $pdo->query("SELECT COUNT(*) as available_courts FROM court WHERE status = 'available'");
    $stats['available_courts'] = $stmt->fetch()['available_courts'];
    
    // Số sân bảo trì
    $stmt = $pdo->query("SELECT COUNT(*) as maintenance_courts FROM court WHERE status = 'maintenance'");
    $stats['maintenance_courts'] = $stmt->fetch()['maintenance_courts'];
    
    // Tổng số đặt sân hôm nay
    $stmt = $pdo->query("SELECT COUNT(*) as today_bookings FROM booking WHERE booking_date = CURDATE()");
    $stats['today_bookings'] = $stmt->fetch()['today_bookings'];
    
    // Tổng số khách hàng
    $stmt = $pdo->query("SELECT COUNT(*) as total_customers FROM account WHERE role_id = 2");
    $stats['total_customers'] = $stmt->fetch()['total_customers'];
    
    return $stats;
}

// [DISABLED] Hàm lấy đánh giá trung bình của từng sân
// Đã chuyển sang hệ thống đánh giá cửa hàng, không cần function này nữa
function getCourtRatings() {
    global $pdo;
    // Trả về danh sách sân với rating mặc định 0
    $stmt = $pdo->query("
        SELECT 
            c.court_id,
            c.court_name,
            0 as avg_rating,
            0 as total_ratings
        FROM court c
        ORDER BY c.court_name
    ");
    return $stmt->fetchAll();
}

// [DISABLED] Hàm kiểm tra user đã đánh giá sân trong 30 ngày qua chưa
// Đã chuyển sang hệ thống đánh giá cửa hàng, không cần function này nữa
function hasRecentRating($user_id, $court_id, $days = 30) {
    return false; // Luôn trả về false vì không còn đánh giá theo sân
}

// [DISABLED] Hàm lấy đánh giá gần nhất của user cho sân
// Đã chuyển sang hệ thống đánh giá cửa hàng, không cần function này nữa
function getUserRecentRating($user_id, $court_id, $days = 30) {
    return false; // Luôn trả về false vì không còn đánh giá theo sân
}

// [DISABLED] Hàm lấy tất cả đánh giá của một sân với thông tin user
// Đã chuyển sang hệ thống đánh giá cửa hàng, không cần function này nữa
function getCourtFeedbacks($court_id, $limit = 10) {
    return []; // Trả về mảng rỗng vì không còn đánh giá theo sân
}

// [DISABLED] Hàm cập nhật đánh giá sân (tạo mới hoặc cập nhật)
// Đã chuyển sang hệ thống đánh giá cửa hàng, không cần function này nữa
function updateCourtRating($user_id, $court_id, $rating, $comment = '') {
    return ['success' => false, 'error' => 'Hệ thống đánh giá sân đã được thay thế bằng đánh giá cửa hàng'];
}

// [DISABLED] Hàm lấy sân mà user đã đặt để có thể đánh giá
// Đã chuyển sang hệ thống đánh giá cửa hàng, không cần function này nữa
function getUserBookedCourts($user_id) {
    return []; // Trả về mảng rỗng vì không còn đánh giá theo sân
}
?>
