<?php
/**
 * VNPay Create - Tạo URL thanh toán và chuyển hướng người dùng đến cổng thanh toán VNPay
 * 
 * File này thực hiện các chức năng:
 * 1. Lấy thông tin đặt sân từ session
 * 2. Tạo URL thanh toán với VNPay
 * 3. Lưu session vào database để khôi phục sau khi thanh toán
 * 4. Chuyển hướng người dùng đến cổng thanh toán VNPay
 */

// Ghi log với định dạng chuẩn hóa
function vnpay_log($message, $type = 'INFO') {
    $log_file = __DIR__ . '/vnpay_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[{$timestamp}] {$type}: VNPAY_CREATE - {$message}\n";
    
    // Ghi log
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

// Bắt đầu ghi log
vnpay_log("Khởi tạo thanh toán VNPay", "INFO");

// Cấu hình session để hoạt động tốt với redirect từ VNPay
ini_set('session.cookie_lifetime', 86400); // 1 ngày
ini_set('session.gc_maxlifetime', 86400);  // 1 ngày 
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
session_start();

require_once __DIR__ . '/config/database.php';

// 1. KIỂM TRA THÔNG TIN ĐẶT SÂN
// Ensure we have a pending booking in session to pay
if (!isset($_SESSION['pending_payment']) || !is_array($_SESSION['pending_payment'])) {
    vnpay_log("Không tìm thấy thông tin đặt sân trong session", "ERROR");
    header('Location: index.php');
    exit();
}

// Lấy thông tin đặt sân
$pending = $_SESSION['pending_payment'];
vnpay_log("Thông tin đặt sân: " . json_encode($pending), "INFO");

// 2. LƯU SESSION VÀO DATABASE
// Sử dụng session bridge để lưu session vào database
$session_bridge = require_once __DIR__ . '/session_bridge.php';

// Ghi log thông tin session trước khi lưu
vnpay_log("Session trước khi lưu - ID: " . session_id() . ", User ID: " . ($_SESSION['user_id'] ?? 'không có'), "INFO");

// Lưu session hiện tại vào database với user_id
$current_session_id = save_session_data($_SESSION['user_id'] ?? null);
vnpay_log("Đã lưu session vào database với ID: " . $current_session_id, "SUCCESS");

// 3. CHUẨN BỊ THÔNG TIN THANH TOÁN VNPAY
// Load VNPay config
$vnpayConfig = require __DIR__ . '/config/vnpay.php';

// VNPay parameters
$vnp_TmnCode = $vnpayConfig['vnp_TmnCode'];
$vnp_HashSecret = $vnpayConfig['vnp_HashSecret'];
$vnp_Url = $vnpayConfig['vnp_Url'];
$vnp_ReturnUrl = $vnpayConfig['vnp_ReturnUrl'];

// Generate unique transaction reference
$vnp_TxnRef = $pending['booking_id'] . '_' . time();
vnpay_log("Mã giao dịch (vnp_TxnRef): " . $vnp_TxnRef, "INFO");

// Generate order info
$vnp_OrderInfo = 'Dat san cau long ' . $pending['booking_id'];
$vnp_OrderType = 'other';
$vnp_Amount = (int)$pending['total_price'] * 100; // VNPay expects amount in VND cents

// Additional parameters
$vnp_Locale = $vnpayConfig['vnp_Locale'];
$vnp_IpAddr = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
if (strpos($vnp_IpAddr, ':') !== false) { // e.g., ::1 (IPv6 localhost)
    $vnp_IpAddr = '127.0.0.1';
}
// 4. CHUẨN BỊ THAM SỐ THỜI GIAN
// Use Vietnam timezone for VNPay (GMT+7) to avoid immediate timeout
$vnTimezone = new DateTimeZone('Asia/Ho_Chi_Minh');
$nowVN = new DateTime('now', $vnTimezone);
$vnp_CreateDate = $nowVN->format('YmdHis');
$expireVN = clone $nowVN;
$expireVN->modify('+15 minutes');
$vnp_ExpireDate = $expireVN->format('YmdHis');

vnpay_log("Thời gian tạo giao dịch: " . $vnp_CreateDate . ", hết hạn: " . $vnp_ExpireDate, "INFO");

// 5. TẠO URL TRẢ VỀ VỚI SESSION TOKEN
// Thêm session token vào return URL để khôi phục session khi quay về
$returnUrl = $vnpayConfig['vnp_ReturnUrl'] . (strpos($vnpayConfig['vnp_ReturnUrl'], '?') !== false ? '&' : '?') 
    . 'session_token=' . urlencode($current_session_id);

vnpay_log("URL trả về với session token: " . $returnUrl, "INFO");

// 6. TẠO CÁC THAM SỐ THANH TOÁN
// Create input data array
$inputData = array(
    "vnp_Version" => $vnpayConfig['vnp_Version'],
    "vnp_TmnCode" => $vnp_TmnCode,
    "vnp_Amount" => $vnp_Amount,
    "vnp_Command" => $vnpayConfig['vnp_Command'],
    "vnp_CreateDate" => $vnp_CreateDate,
    "vnp_CurrCode" => 'VND',
    "vnp_IpAddr" => $vnp_IpAddr,
    "vnp_Locale" => $vnp_Locale,
    "vnp_OrderInfo" => $vnp_OrderInfo,
    "vnp_OrderType" => $vnp_OrderType,
    "vnp_ReturnUrl" => $returnUrl,
    "vnp_TxnRef" => $vnp_TxnRef,
    "vnp_ExpireDate" => $vnp_ExpireDate,
);

// 7. TẠO CHỮ KÝ SỐ
// Sort input data by key (ascending)
ksort($inputData);

// Build hash data string with urlencode per VNPay sample (spaces encoded as +)
$hashdata = '';
$i = 0;
foreach ($inputData as $key => $value) {
    $hashdata .= ($i ? '&' : '') . urlencode($key) . '=' . urlencode($value);
    $i = 1;
}

// Create secure hash
$vnp_SecureHash = strtoupper(hash_hmac('sha512', $hashdata, $vnp_HashSecret));

// Build query string using default encoding (space as +) and append signature
$query = http_build_query($inputData) . '&vnp_SecureHash=' . $vnp_SecureHash;

// 8. LƯU THÔNG TIN ĐẶT SÂN VÀO SESSION
// Store booking info in session for return handling
$_SESSION['vnpay_pending'] = [
    'booking_id' => $pending['booking_id'],
    'txn_ref' => $vnp_TxnRef,
    'amount' => $pending['total_price'],
    'court_name' => $pending['court_name'],
    'booking_date' => $pending['booking_date'],
    'start_time' => $pending['start_time'],
    'end_time' => $pending['end_time'],
];

// Lưu session_id vào session để khôi phục khi quay lại
$_SESSION['session_token'] = $current_session_id;

// 9. LƯU SESSION MỚI NHẤT VÀO DATABASE
// Lưu lại session sau khi đã cập nhật thông tin vnpay_pending
save_session_data($_SESSION['user_id'] ?? null);

// Ghi log session cuối cùng trước khi chuyển hướng
vnpay_log("Session cuối cùng trước khi redirect - ID: " . session_id() . ", User ID: " . ($_SESSION['user_id'] ?? 'không có'), "INFO");

// 10. TẠO URL CHUYỂN HƯỚNG ĐẾN VNPAY
// Build final URL
$vnp_Url .= "?" . $query;
vnpay_log("URL thanh toán: " . $vnp_Url, "INFO");

// 11. CHUYỂN HƯỚNG NGƯỜI DÙNG ĐẾN VNPAY
vnpay_log("Chuyển hướng người dùng đến cổng thanh toán VNPay", "SUCCESS");
header('Location: ' . $vnp_Url);
exit();
exit();
?>
