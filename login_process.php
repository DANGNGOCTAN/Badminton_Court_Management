<?php
session_start();
require_once 'config/database.php';

// Set content type to JSON
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in response, but log them

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate input
    if (empty($username) || empty($password)) {
        echo json_encode([
            'success' => false,
            'message' => 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.'
        ]);
        exit;
    }
    
    try {
        // Log the login attempt
        error_log("Login attempt for username: " . $username);
        
        // Check user credentials - JOIN with role table to get role name
        $stmt = $pdo->prepare("SELECT a.account_id, a.username, a.password, a.email, a.phone, a.user_image, r.role_name as role 
                              FROM account a 
                              LEFT JOIN role r ON a.role_id = r.role_id 
                              WHERE (a.username = ? OR a.email = ?) AND a.status = 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        error_log("User found: " . ($user ? 'Yes' : 'No'));
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            error_log("Password verified successfully for user: " . $user['username']);
            
            $_SESSION['user_id'] = $user['account_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['phone'] = $user['phone'];
            $_SESSION['user_image'] = $user['user_image'] ?: 'user_default.png';
            
            // Check if this is a booking redirect
            if (isset($_POST['redirect_booking']) && $_POST['redirect_booking'] == '1') {
                // Store booking info in session for after login
                if (isset($_POST['selected_date']) && isset($_POST['selected_start_time']) && isset($_POST['selected_end_time'])) {
                    $_SESSION['pending_booking'] = [
                        'date' => $_POST['selected_date'],
                        'start_time' => $_POST['selected_start_time'],
                        'end_time' => $_POST['selected_end_time']
                    ];
                    error_log("Stored pending booking: " . json_encode($_SESSION['pending_booking']));
                }
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Đăng nhập thành công!',
                'user' => [
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ]);
        } else {
            // Login failed
            error_log("Login failed for username: " . $username . " - " . ($user ? 'Password incorrect' : 'User not found'));
            echo json_encode([
                'success' => false,
                'message' => 'Tên đăng nhập hoặc mật khẩu không đúng.'
            ]);
        }
    } catch (PDOException $e) {
        // Database error
        error_log("Login database error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi kết nối cơ sở dữ liệu: ' . $e->getMessage()
        ]);
    } catch (Exception $e) {
        // General error
        error_log("Login general error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
        ]);
    }
} else {
    // Invalid request method
    echo json_encode([
        'success' => false,
        'message' => 'Phương thức request không hợp lệ.'
    ]);
}
?>
