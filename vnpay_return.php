<?php
/**
 * VNPay Return - Xử lý kết quả thanh toán từ cổng thanh toán VNPay
 * 
 * File này xử lý callback khi người dùng hoàn tất quá trình thanh toán từ VNPay và được chuyển hướng
 * trở lại trang web. Chức năng chính bao gồm:
 * 1. Khôi phục session của người dùng
 * 2. Xác thực giao dịch thanh toán
 * 3. Cập nhật trạng thái đơn đặt sân
 * 4. Thông báo kết quả cho người dùng
 */

// Ghi log với định dạng chuẩn hóa
function vnpay_log($message, $type = 'INFO') {
    $log_file = __DIR__ . '/vnpay_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[{$timestamp}] {$type}: VNPAY_RETURN - {$message}\n";
    
    // Ghi log
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

// Bắt đầu ghi log
vnpay_log("Bắt đầu xử lý callback từ VNPay", "INFO");
vnpay_log("GET Params: " . json_encode($_GET), "INFO");

// Cấu hình session để hoạt động tốt với redirect từ VNPay
ini_set('session.cookie_lifetime', 86400); // 1 ngày
ini_set('session.gc_maxlifetime', 86400);  // 1 ngày 
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
session_start();

require_once __DIR__ . '/config/database.php';
$session_bridge = require_once __DIR__ . '/session_bridge.php';

// Ghi log trạng thái session ban đầu
vnpay_log("Session ID ban đầu: " . session_id(), "INFO");
vnpay_log("Session data ban đầu: " . json_encode($_SESSION), "INFO");

// Get response data from VNPay
$vnp_ResponseCode = $_GET['vnp_ResponseCode'] ?? '';
$vnp_TxnRef = $_GET['vnp_TxnRef'] ?? '';
$vnp_Amount = $_GET['vnp_Amount'] ?? '';
$vnp_SecureHash = $_GET['vnp_SecureHash'] ?? '';
$vnp_OrderInfo = $_GET['vnp_OrderInfo'] ?? '';
$vnp_BankCode = $_GET['vnp_BankCode'] ?? '';
$vnp_PayDate = $_GET['vnp_PayDate'] ?? '';
$vnp_TransactionNo = $_GET['vnp_TransactionNo'] ?? '';

// 1. KHÔI PHỤC SESSION - sử dụng nhiều cách khác nhau
$session_restored = false;

// 1.1. Khôi phục theo session_token trong URL (cách 1)
$session_token = $_GET['session_token'] ?? '';
if (!empty($session_token)) {
    vnpay_log("Thử khôi phục session từ token trong URL: " . $session_token, "INFO");
    $session_restored = restore_session_data($session_token);
    
    if ($session_restored) {
        vnpay_log("Session đã được khôi phục thành công từ token URL", "SUCCESS");
    } else {
        vnpay_log("Không thể khôi phục session từ token URL", "WARNING");
    }
}

// 1.2. Khôi phục theo session ID trong cookie (cách 2)
if (!$session_restored && isset($_COOKIE['PHPSESSID'])) {
    $cookie_session_id = $_COOKIE['PHPSESSID'];
    if ($cookie_session_id != session_id()) {
        vnpay_log("Session ID trong cookie khác với session hiện tại, thử khôi phục", "INFO");
        $session_restored = restore_session_data($cookie_session_id);
        
        if ($session_restored) {
            vnpay_log("Session đã được khôi phục thành công từ cookie", "SUCCESS");
        } else {
            vnpay_log("Không thể khôi phục session từ cookie", "WARNING");
        }
    }
}

// 1.3. Khôi phục theo vnp_TxnRef (cách 3 - sử dụng transaction ID)
if (!$session_restored && !empty($vnp_TxnRef)) {
    vnpay_log("Thử khôi phục session từ transaction ID: " . $vnp_TxnRef, "INFO");
    $session_restored = restore_session_by_transaction($vnp_TxnRef);
    
    if ($session_restored) {
        vnpay_log("Session đã được khôi phục thành công từ transaction ID", "SUCCESS");
    } else {
        vnpay_log("Không thể khôi phục session từ transaction ID", "WARNING");
    }
}

// Ghi log trạng thái session sau khi khôi phục
vnpay_log("Session sau khi thử khôi phục - ID: " . session_id() . ", Restored: " . ($session_restored ? 'true' : 'false'), "INFO");
vnpay_log("Session data sau khi khôi phục: " . json_encode($_SESSION), "INFO");

// Lấy booking ID từ vnp_OrderInfo nếu session bị mất
$booking_id = 0;
if (isset($_GET['vnp_OrderInfo']) && preg_match('/Dat san cau long\s+(\d+)/', $_GET['vnp_OrderInfo'], $matches)) {
    $booking_id = (int)$matches[1];
    vnpay_log("Đã lấy được booking_id từ vnp_OrderInfo: " . $booking_id, "INFO");
}

// Load VNPay config
$vnpayConfig = require __DIR__ . '/config/vnpay.php';

// 2. XÁC THỰC GIAO DỊCH
vnpay_log("Bắt đầu xác thực giao dịch VNPay", "INFO");

// 2.1. Verify secure hash
$inputData = array();
foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) == "vnp_") {
        $inputData[$key] = $value;
    }
}

// Remove vnp_SecureHash from input data for verification
unset($inputData['vnp_SecureHash']);

// Sort input data by key
ksort($inputData);

// Create query string for hash verification
$query = "";
$i = 0;
$hashdata = "";
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashdata .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}

// Calculate secure hash
$vnp_SecureHash_verify = hash_hmac('sha512', $hashdata, $vnpayConfig['vnp_HashSecret']);

// Check if hash matches
if ($vnp_SecureHash !== $vnp_SecureHash_verify) {
    vnpay_log("Xác thực chữ ký thất bại - Hash không khớp", "ERROR");
    $_SESSION['booking_errors'] = ['Chữ ký VNPay không hợp lệ, giao dịch có thể đã bị giả mạo'];
    header('Location: index.php#booking-section');
    exit();
}

vnpay_log("Xác thực chữ ký thành công", "SUCCESS");

// 2.2. Lấy thông tin booking từ session hoặc database
vnpay_log("Kiểm tra thông tin booking trong session", "INFO");

// Khởi tạo biến để lưu thông tin booking
$pending = null;

// Kiểm tra nếu có thông tin booking trong session
if (isset($_SESSION['vnpay_pending'])) {
    vnpay_log("Tìm thấy thông tin booking trong session", "SUCCESS");
    $pending = $_SESSION['vnpay_pending'];
} else {
    vnpay_log("Không tìm thấy thông tin booking trong session, thử khôi phục từ database", "WARNING");
    
    // 2.2.1. Sử dụng booking_id từ vnp_OrderInfo
    if ($booking_id <= 0) {
        // Thử lấy từ vnp_TxnRef
        $vnp_TxnRef_parts = explode('_', $vnp_TxnRef);
        if (count($vnp_TxnRef_parts) > 1) {
            $booking_id = (int)$vnp_TxnRef_parts[0];
            vnpay_log("Lấy booking_id từ vnp_TxnRef: " . $booking_id, "INFO");
        }
    }
    
    // 2.2.2. Truy vấn database để lấy thông tin booking
    if ($booking_id > 0) {
        try {
            // Lấy thông tin booking từ database
            $stmt = $pdo->prepare("
                SELECT b.booking_id, b.account_id, b.total_price as amount, c.court_name, 
                       b.booking_date, b.start_time, b.end_time, b.status,
                       a.username, a.email
                FROM booking b
                JOIN court c ON b.court_id = c.court_id
                JOIN account a ON b.account_id = a.account_id
                WHERE b.booking_id = ?
            ");
            $stmt->execute([$booking_id]);
            $bookingInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($bookingInfo) {
                vnpay_log("Khôi phục thành công thông tin booking từ database: " . json_encode($bookingInfo), "SUCCESS");
                
                // Nếu booking không còn ở trạng thái pending, kiểm tra xem đã được xử lý hay chưa
                if ($bookingInfo['status'] !== 'pending') {
                    vnpay_log("Booking đã ở trạng thái: " . $bookingInfo['status'] . ", có thể đã được xử lý trước đó", "WARNING");
                    
                    // Nếu đã được confirm, chuyển về trang thành công
                    if ($bookingInfo['status'] === 'confirmed') {
                        $_SESSION['booking_success'] = [
                            'message' => 'Đơn đặt sân đã được xác nhận trước đó!',
                            'booking_id' => $bookingInfo['booking_id'],
                            'court_name' => $bookingInfo['court_name'],
                            'booking_date' => $bookingInfo['booking_date'],
                            'start_time' => $bookingInfo['start_time'],
                            'end_time' => $bookingInfo['end_time'],
                            'total_price' => $bookingInfo['amount'],
                            'payment_method' => 'vnpay',
                            'transaction_id' => $vnp_TransactionNo,
                            'bank_code' => $vnp_BankCode,
                            'show_popup' => true
                        ];
                        header('Location: index.php#booking-section');
                        exit();
                    }
                }
                
                $pending = [
                    'booking_id' => $bookingInfo['booking_id'],
                    'amount' => $bookingInfo['amount'],
                    'court_name' => $bookingInfo['court_name'],
                    'booking_date' => $bookingInfo['booking_date'],
                    'start_time' => $bookingInfo['start_time'],
                    'end_time' => $bookingInfo['end_time'],
                    'account_id' => $bookingInfo['account_id'],
                    'username' => $bookingInfo['username'],
                    'email' => $bookingInfo['email']
                ];
                
                // Khôi phục session user nếu chưa có
                if (!isset($_SESSION['user_id'])) {
                    vnpay_log("Khôi phục thông tin user từ booking", "INFO");
                    $_SESSION['user_id'] = $bookingInfo['account_id'];
                    $_SESSION['username'] = $bookingInfo['username'];
                    $_SESSION['email'] = $bookingInfo['email'];
                }
                
                // Lưu lại vào session để code phía dưới có thể xử lý
                $_SESSION['vnpay_pending'] = $pending;
            } else {
                throw new Exception("Không tìm thấy booking với ID: " . $booking_id);
            }
        } catch (Exception $e) {
            vnpay_log("Lỗi khôi phục booking: " . $e->getMessage(), "ERROR");
            $_SESSION['booking_errors'] = ['Không tìm thấy thông tin thanh toán: ' . $e->getMessage()];
            header('Location: index.php#booking-section');
            exit();
        }
    } else {
        vnpay_log("Không thể xác định booking_id từ các thông tin có sẵn", "ERROR");
        $_SESSION['booking_errors'] = ['Không tìm thấy thông tin thanh toán và không thể xác định booking_id'];
        header('Location: index.php#booking-section');
        exit();
    }
}

// 2.3. Verify amount (VNPay returns amount in cents)
$expectedAmount = (int)$pending['amount'] * 100;
if ((int)$vnp_Amount !== $expectedAmount) {
    vnpay_log("Số tiền không khớp: Nhận được " . $vnp_Amount . ", mong đợi " . $expectedAmount, "WARNING");
    
    // Nếu thanh toán thành công mặc dù số tiền không khớp, vẫn xác nhận đơn hàng
    if ($vnp_ResponseCode == '00') {
        vnpay_log("Thanh toán vẫn thành công mặc dù số tiền không khớp, tiếp tục xử lý", "WARNING");
    } else {
        $_SESSION['booking_errors'] = ['Số tiền thanh toán không khớp với giá trị đơn hàng'];
        header('Location: index.php#booking-section');
        exit();
    }
}

// 3. XỬ LÝ KẾT QUẢ THANH TOÁN
try {
    // 3.1. Lưu lại session hiện tại sau khi đã khôi phục thành công
    if (isset($_SESSION['user_id'])) {
        vnpay_log("Lưu session đã khôi phục vào database", "INFO");
        save_session_data();
    }

    // 3.2. Kiểm tra kết quả thanh toán
    if ($vnp_ResponseCode == '00') {
        vnpay_log("Thanh toán VNPay thành công - cập nhật thông tin thanh toán cho booking_id: " . $pending['booking_id'], "SUCCESS");
        
        // 3.2.1. Payment successful - update payment info only, keep status pending for admin approval
        $stmt = $pdo->prepare("
            UPDATE booking 
            SET payment_method = 'vnpay',
                payment_transaction_id = ?,
                payment_bank_code = ?,
                payment_date = ?,
                updated_at = NOW()
            WHERE booking_id = ?
        ");
        
        $stmt->execute([
            $vnp_TransactionNo,
            $vnp_BankCode,
            date('Y-m-d H:i:s', strtotime($vnp_PayDate)),
            $pending['booking_id']
        ]);
        
        vnpay_log("Đã cập nhật thông tin thanh toán - booking vẫn chờ admin xác nhận", "SUCCESS");
        
        // 3.2.2. Clear VNPay pending session
        unset($_SESSION['vnpay_pending']);
        
        // 3.2.3. Set success message
        $_SESSION['booking_success'] = [
            'message' => 'Thanh toán VNPay thành công! Đặt sân của bạn đang chờ admin xác nhận.',
            'booking_id' => $pending['booking_id'],
            'court_name' => $pending['court_name'],
            'booking_date' => $pending['booking_date'],
            'start_time' => $pending['start_time'],
            'end_time' => $pending['end_time'],
            'total_price' => $pending['amount'],
            'payment_method' => 'vnpay',
            'transaction_id' => $vnp_TransactionNo,
            'bank_code' => $vnp_BankCode,
            'show_popup' => true,
            'payment_status' => 'Đã thanh toán - Chờ xác nhận'
        ];
        
        // 3.2.4. Lưu session cuối cùng trước khi redirect
        save_session_data();
        
        vnpay_log("Xử lý thanh toán hoàn tất, chuyển hướng về trang chủ", "SUCCESS");
        header('Location: index.php#booking-section');
        exit();
    } else {
        // 3.3. Payment failed
        vnpay_log("Thanh toán thất bại với mã lỗi: " . $vnp_ResponseCode, "ERROR");
        
        $errorMessages = [
            '07' => 'Trừ tiền thành công. Giao dịch bị nghi ngờ (liên quan tới lừa đảo, giao dịch bất thường).',
            '09' => 'Giao dịch không thành công do: Thẻ/Tài khoản của khách hàng chưa đăng ký dịch vụ InternetBanking (E-Banking).',
            '13' => 'Giao dịch không thành công do Quý khách nhập sai mật khẩu xác thực giao dịch (OTP). Xin quý khách vui lòng thực hiện lại giao dịch.',
            '24' => 'Giao dịch không thành công do "Khách hàng hủy giao dịch".',
            '51' => 'Giao dịch không thành công do: Tài khoản của quý khách không đủ số dư để thực hiện giao dịch.',
            '65' => 'Giao dịch không thành công do: Tài khoản của Quý khách đã bị khóa.',
            '75' => 'Ngân hàng thanh toán đang bảo trì.',
            '79' => 'Giao dịch không thành công do: KH nhập sai mật khẩu thanh toán.',
            '99' => 'Các lỗi khác (lỗi còn lại, không có trong danh sách mã lỗi đã liệt kê).'
        ];
        
        $errorMessage = $errorMessages[$vnp_ResponseCode] ?? 'Thanh toán thất bại với mã lỗi: ' . $vnp_ResponseCode;
        vnpay_log("Chi tiết lỗi: " . $errorMessage, "ERROR");
        
        // 3.3.1. Update booking status to failed
        $stmt = $pdo->prepare("
            UPDATE booking 
            SET status = 'payment_failed', 
                payment_method = 'vnpay',
                payment_transaction_id = ?,
                payment_bank_code = ?,
                payment_date = ?,
                updated_at = NOW()
            WHERE booking_id = ?
        ");
        
        $stmt->execute([
            $vnp_TransactionNo,
            $vnp_BankCode,
            date('Y-m-d H:i:s', strtotime($vnp_PayDate)),
            $pending['booking_id']
        ]);
        
        vnpay_log("Đã cập nhật trạng thái booking thành payment_failed", "INFO");
        
        // 3.3.2. Clear VNPay pending session
        unset($_SESSION['vnpay_pending']);
        
        // 3.3.3. Set error message
        $_SESSION['booking_errors'] = [$errorMessage];
        
        // 3.3.4. Lưu session cuối cùng trước khi redirect
        save_session_data();
        
        vnpay_log("Xử lý thanh toán thất bại hoàn tất, chuyển hướng về trang chủ", "INFO");
        header('Location: index.php#booking-section');
        exit();
    }
} catch (Exception $e) {
    vnpay_log("Lỗi xử lý thanh toán: " . $e->getMessage(), "ERROR");
    $_SESSION['booking_errors'] = ['Có lỗi xảy ra khi xử lý thanh toán: ' . $e->getMessage()];
    
    // Lưu session cuối cùng trước khi redirect
    if (isset($_SESSION['user_id'])) {
        save_session_data();
    }
    
    header('Location: index.php#booking-section');
    exit();
}
?>
