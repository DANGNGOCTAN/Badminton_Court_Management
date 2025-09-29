<?php
/**
 * Session Bridge - Giúp duy trì session giữa các domain và redirect
 * Lưu session data vào database để có thể khôi phục sau khi redirect từ VNPay
 * 
 * Hỗ trợ:
 * 1. Lưu trữ session vào database
 * 2. Khôi phục session từ database theo session ID
 * 3. Khôi phục session từ database theo user ID (fallback khi session ID thay đổi)
 * 4. Cơ chế dọn dẹp session tự động
 * 
 * @version 2.0
 * @created 2023-07-10
 * @updated 2023-07-12
 */

// Cấu hình session
ini_set('session.cookie_lifetime', 86400); // 1 ngày
ini_set('session.gc_maxlifetime', 86400);  // 1 ngày
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);

// Khởi tạo session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Kết nối database
require_once __DIR__ . '/config/database.php';

/**
 * Tạo bảng session_data nếu chưa tồn tại
 * @return bool True nếu bảng đã tồn tại hoặc được tạo thành công
 */
function ensure_session_table_exists() {
    global $pdo;
    
    try {
        // Kiểm tra xem bảng session_data đã tồn tại chưa
        $stmt = $pdo->query("SHOW TABLES LIKE 'session_data'");
        if ($stmt->rowCount() === 0) {
            // Tạo bảng nếu chưa tồn tại
            $pdo->exec("
                CREATE TABLE session_data (
                    session_id VARCHAR(255) PRIMARY KEY,
                    user_id INT DEFAULT NULL,
                    session_data TEXT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    expires INT UNSIGNED NOT NULL,
                    INDEX idx_user_id (user_id),
                    INDEX idx_expires (expires)
                )
            ");
            
            // Ghi log
            error_log("[" . date('Y-m-d H:i:s') . "] INFO: Đã tạo bảng session_data");
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("[" . date('Y-m-d H:i:s') . "] ERROR: Không thể tạo bảng session_data: " . $e->getMessage());
        return false;
    }
}

/**
 * Ghi log với định dạng chuẩn hóa
 * @param string $message Nội dung log
 * @param string $type Loại log (INFO, ERROR, WARNING, SUCCESS)
 */
function session_bridge_log($message, $type = 'INFO') {
    $log_file = __DIR__ . '/vnpay_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[{$timestamp}] {$type}: SESSION_BRIDGE - {$message}\n";
    
    // Ghi log
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

/**
 * Lưu session hiện tại vào database
 * @param int $user_id ID người dùng (tùy chọn, tự động lấy từ $_SESSION nếu không cung cấp)
 * @return string Session ID đã lưu
 */
function save_session_data($user_id = null) {
    global $pdo;
    
    // Đảm bảo bảng session_data tồn tại
    if (!ensure_session_table_exists()) {
        session_bridge_log("Không thể lưu session vì bảng session_data không tồn tại", "ERROR");
        return session_id();
    }
    
    $session_id = session_id();
    $session_data = json_encode($_SESSION);
    $expires = time() + 86400; // Hết hạn sau 1 ngày
    
    // Nếu không cung cấp user_id, lấy từ session
    if ($user_id === null && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    
    try {
        // Thêm hoặc cập nhật dữ liệu session
        $stmt = $pdo->prepare("
            REPLACE INTO session_data (session_id, user_id, session_data, expires)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$session_id, $user_id, $session_data, $expires]);
        
        session_bridge_log("Đã lưu session ID: {$session_id}, User ID: {$user_id}, Expires: " . date('Y-m-d H:i:s', $expires), "SUCCESS");
        return $session_id;
    } catch (PDOException $e) {
        session_bridge_log("Không thể lưu session data: " . $e->getMessage(), "ERROR");
        return $session_id;
    }
}

/**
 * Khôi phục session từ database theo session ID
 * @param string $session_id ID phiên cần khôi phục
 * @return bool True nếu khôi phục thành công
 */
function restore_session_data($session_id) {
    global $pdo;
    
    session_bridge_log("Đang khôi phục session cho ID: {$session_id}", "INFO");
    
    try {
        // Tìm session data dựa trên session_id
        $stmt = $pdo->prepare("
            SELECT session_data, user_id FROM session_data
            WHERE session_id = ? AND expires > ?
        ");
        $stmt->execute([$session_id, time()]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && isset($result['session_data'])) {
            // Khôi phục session
            $session_data = json_decode($result['session_data'], true);
            if (is_array($session_data)) {
                // Lưu session cũ để debug
                $old_session = $_SESSION;
                
                // Khôi phục session
                $_SESSION = array_merge($_SESSION, $session_data);
                
                session_bridge_log("Đã khôi phục session thành công cho ID: {$session_id}, User ID: {$result['user_id']}", "SUCCESS");
                return true;
            } else {
                session_bridge_log("Không thể decode session_data: " . $result['session_data'], "ERROR");
            }
        } else {
            session_bridge_log("Không tìm thấy session data cho ID: {$session_id}", "WARNING");
        }
        
        return false;
    } catch (PDOException $e) {
        session_bridge_log("Không thể khôi phục session data: " . $e->getMessage(), "ERROR");
        return false;
    }
}

/**
 * Khôi phục session từ database theo user ID (fallback khi session ID thay đổi)
 * @param int $user_id ID người dùng cần khôi phục session
 * @return bool True nếu khôi phục thành công
 */
function restore_session_by_user_id($user_id) {
    global $pdo;
    
    if (!$user_id) {
        session_bridge_log("Không thể khôi phục session vì user_id không hợp lệ", "ERROR");
        return false;
    }
    
    session_bridge_log("Đang khôi phục session cho User ID: {$user_id}", "INFO");
    
    try {
        // Tìm session mới nhất của user
        $stmt = $pdo->prepare("
            SELECT session_data FROM session_data
            WHERE user_id = ? AND expires > ?
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$user_id, time()]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && isset($result['session_data'])) {
            // Khôi phục session
            $session_data = json_decode($result['session_data'], true);
            if (is_array($session_data)) {
                // Khôi phục session
                $_SESSION = array_merge($_SESSION, $session_data);
                
                // Đảm bảo session_id hiện tại được lưu
                save_session_data($user_id);
                
                session_bridge_log("Đã khôi phục session thành công cho User ID: {$user_id}", "SUCCESS");
                return true;
            } else {
                session_bridge_log("Không thể decode session_data cho User ID: {$user_id}", "ERROR");
            }
        } else {
            session_bridge_log("Không tìm thấy session data cho User ID: {$user_id}", "WARNING");
        }
        
        return false;
    } catch (PDOException $e) {
        session_bridge_log("Không thể khôi phục session data theo user_id: " . $e->getMessage(), "ERROR");
        return false;
    }
}

/**
 * Khôi phục session từ database theo transaction ID (fallback khi session và user ID đều không có)
 * @param string $vnp_TxnRef Transaction ID của VNPay
 * @return bool True nếu khôi phục thành công
 */
function restore_session_by_transaction($vnp_TxnRef) {
    global $pdo;
    
    if (!$vnp_TxnRef) {
        session_bridge_log("Không thể khôi phục session vì vnp_TxnRef không hợp lệ", "ERROR");
        return false;
    }
    
    session_bridge_log("Đang khôi phục session cho Transaction ID: {$vnp_TxnRef}", "INFO");
    
    try {
        // Tìm booking và account_id từ transaction ID
        $stmt = $pdo->prepare("
            SELECT b.account_id, a.username, a.email, a.role
            FROM booking b
            JOIN account a ON b.account_id = a.account_id
            WHERE b.payment_transaction_id = ?
            LIMIT 1
        ");
        $stmt->execute([$vnp_TxnRef]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            // Thiết lập session với thông tin người dùng
            $_SESSION['user_id'] = $result['account_id'];
            $_SESSION['username'] = $result['username'];
            $_SESSION['email'] = $result['email'];
            $_SESSION['role'] = $result['role'];
            
            // Lưu session mới
            save_session_data($result['account_id']);
            
            session_bridge_log("Đã khôi phục session thành công cho Transaction ID: {$vnp_TxnRef}, User ID: {$result['account_id']}", "SUCCESS");
            return true;
        } else {
            session_bridge_log("Không tìm thấy thông tin booking cho Transaction ID: {$vnp_TxnRef}", "WARNING");
        }
        
        return false;
    } catch (PDOException $e) {
        session_bridge_log("Không thể khôi phục session từ transaction: " . $e->getMessage(), "ERROR");
        return false;
    }
}

/**
 * Xóa session data hết hạn khỏi database
 */
function cleanup_expired_sessions() {
    global $pdo;
    
    try {
        // Đảm bảo bảng session_data tồn tại
        if (ensure_session_table_exists()) {
            // Xóa các session đã hết hạn
            $stmt = $pdo->prepare("DELETE FROM session_data WHERE expires < ?");
            $result = $stmt->execute([time()]);
            $count = $stmt->rowCount();
            
            if ($count > 0) {
                session_bridge_log("Đã dọn dẹp {$count} session hết hạn", "INFO");
            }
        }
    } catch (PDOException $e) {
        session_bridge_log("Không thể dọn dẹp session hết hạn: " . $e->getMessage(), "ERROR");
    }
}

// Định kỳ dọn dẹp session hết hạn (chạy với xác suất 5%)
if (rand(1, 100) <= 5) {
    cleanup_expired_sessions();
}

// Trả về các hàm public
return [
    'save_session_data' => 'save_session_data',
    'restore_session_data' => 'restore_session_data',
    'restore_session_by_user_id' => 'restore_session_by_user_id',
    'restore_session_by_transaction' => 'restore_session_by_transaction'
];
