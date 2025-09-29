<?php
session_start();
require_once 'config/database.php';

$error_login = '';
$error_register = '';
$success = '';

// Xử lý đăng nhập
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error_login = 'Vui lòng nhập đầy đủ thông tin!';
    } else {
        $stmt = $pdo->prepare("SELECT a.*, r.role_name FROM account a JOIN role r ON a.role_id = r.role_id WHERE a.username = ? AND a.status = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['account_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['user_image'] = $user['user_image'] ?? 'user_default.png';
            
            header('Location: index.php');
            exit();
        } else {
            $error_login = 'Tên đăng nhập hoặc mật khẩu không đúng!';
        }
    }
}

// Xử lý đăng ký
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['reg_username'] ?? '');
    $password = $_POST['reg_password'] ?? '';
    $confirm_password = $_POST['reg_confirm_password'] ?? '';
    $email = trim($_POST['reg_email'] ?? '');
    $phone = trim($_POST['reg_phone'] ?? '');
    
    // Validation
    if (empty($username) || empty($password) || empty($email)) {
        $error_register = 'Vui lòng nhập đầy đủ thông tin bắt buộc!';
    } elseif ($password !== $confirm_password) {
        $error_register = 'Mật khẩu xác nhận không khớp!';
    } elseif (strlen($password) < 6) {
        $error_register = 'Mật khẩu phải có ít nhất 6 ký tự!';
    } else {
        // Kiểm tra username đã tồn tại chưa
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM account WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error_register = 'Tên đăng nhập đã tồn tại!';
        } else {
            // Kiểm tra email đã tồn tại chưa
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM account WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $error_register = 'Email đã được sử dụng!';
            } else {
                // Tạo tài khoản mới
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO account (username, password, email, phone, role_id) VALUES (?, ?, ?, ?, 2)");
                
                if ($stmt->execute([$username, $hashed_password, $email, $phone])) {
                    $success = 'Đăng ký thành công! Vui lòng đăng nhập.';
                } else {
                    $error_register = 'Có lỗi xảy ra, vui lòng thử lại!';
                }
            }
        }
    }

    // Nếu đăng ký thành công, hiển thị form đăng nhập
    $active_panel = $success ? '' : 'right-panel-active';
} else {
    // Mặc định hiển thị form đăng nhập, trừ khi có tham số register=true
    $active_panel = isset($_GET['register']) && $_GET['register'] == 'true' ? 'right-panel-active' : '';
}

// Nếu có lỗi đăng ký, hiển thị form đăng ký
if (!empty($error_register)) {
    $active_panel = 'right-panel-active';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập/Đăng Ký - HP Badminton</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <style>
        @import url('https://fonts.googleapis.com/css?family=Montserrat:400,800');

        .login-page {
            background: #f6f5f7;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            font-family: 'Montserrat', sans-serif;
            min-height: calc(100vh - 150px);
            margin: 0;
            padding: 50px 0 0 0;
        }

        .login-container * {
            box-sizing: border-box;
        }

        .login-container h1 {
            font-weight: bold;
            margin: 0;
        }

        .login-container h2 {
            text-align: center;
        }

        .login-container p {
            font-size: 14px;
            font-weight: 100;
            line-height: 20px;
            letter-spacing: 0.5px;
            margin: 20px 0 30px;
        }

        .login-container span {
            font-size: 12px;
        }

        .login-container a {
            color: #333;
            font-size: 14px;
            text-decoration: none;
            margin: 15px 0;
        }

        .login-container button {
            border-radius: 20px;
            border: 1px solid #FF4B2B;
            background-color: #FF4B2B;
            color: #FFFFFF;
            font-size: 12px;
            font-weight: bold;
            padding: 12px 45px;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: transform 80ms ease-in;
            cursor: pointer;
        }

        .login-container button:active {
            transform: scale(0.95);
        }

        .login-container button:focus {
            outline: none;
        }

        .login-container button.ghost {
            background-color: transparent;
            border-color: #FFFFFF;
        }

        .login-container form {
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 0 50px;
            height: 100%;
            text-align: center;
        }

        .login-container input {
            background-color: #eee;
            border: none;
            padding: 12px 15px;
            margin: 8px 0;
            width: 100%;
        }

        .login-container .container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 14px 28px rgba(0,0,0,0.25), 
                    0 10px 10px rgba(0,0,0,0.22);
            position: relative;
            overflow: hidden;
            width: 768px;
            max-width: 100%;
            min-height: 480px;
        }

        .login-container .form-container {
            position: absolute;
            top: 0;
            height: 100%;
            transition: all 0.6s ease-in-out;
        }

        .login-container .sign-in-container {
            left: 0;
            width: 50%;
            z-index: 2;
        }

        .login-container .container.right-panel-active .sign-in-container {
            transform: translateX(100%);
        }

        .login-container .sign-up-container {
            left: 0;
            width: 50%;
            opacity: 0;
            z-index: 1;
        }

        .login-container .container.right-panel-active .sign-up-container {
            transform: translateX(100%);
            opacity: 1;
            z-index: 5;
            animation: show 0.6s;
        }

        @keyframes show {
            0%, 49.99% {
                opacity: 0;
                z-index: 1;
            }
            
            50%, 100% {
                opacity: 1;
                z-index: 5;
            }
        }

        .login-container .message {
            padding: 8px;
            margin: 10px 0;
            border-radius: 5px;
            font-size: 14px;
            width: 100%;
        }

        .login-container .error-message {
            color: #ff3333;
            background-color: rgba(255, 51, 51, 0.1);
        }

        .login-container .success-message {
            color: #33cc33;
            background-color: rgba(51, 204, 51, 0.1);
        }

        .login-container .social-container {
            margin: 20px 0;
        }

        .login-container .social-container a {
            border: 1px solid #DDDDDD;
            border-radius: 50%;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            margin: 0 5px;
            height: 40px;
            width: 40px;
        }

        .login-container .overlay-container {
            position: absolute;
            top: 0;
            left: 50%;
            width: 50%;
            height: 100%;
            overflow: hidden;
            transition: transform 0.6s ease-in-out;
            z-index: 100;
        }

        .login-container .container.right-panel-active .overlay-container{
            transform: translateX(-100%);
        }

        .login-container .overlay {
            background: #FF416C;
            background: -webkit-linear-gradient(to right, #FF4B2B, #FF416C);
            background: linear-gradient(to right, #FF4B2B, #FF416C);
            background-repeat: no-repeat;
            background-size: cover;
            background-position: 0 0;
            color: #FFFFFF;
            position: relative;
            left: -100%;
            height: 100%;
            width: 200%;
            transform: translateX(0);
            transition: transform 0.6s ease-in-out;
        }

        .login-container .container.right-panel-active .overlay {
            transform: translateX(50%);
        }

        .login-container .overlay-panel {
            position: absolute;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 0 40px;
            text-align: center;
            top: 0;
            height: 100%;
            width: 50%;
            transform: translateX(0);
            transition: transform 0.6s ease-in-out;
        }

        .login-container .overlay-left {
            transform: translateX(-20%);
        }

        .login-container .container.right-panel-active .overlay-left {
            transform: translateX(0);
        }

        .login-container .overlay-right {
            right: 0;
            transform: translateX(0);
        }

        .login-container .container.right-panel-active .overlay-right {
            transform: translateX(20%);
        }

        .login-container .form-scroll {
            overflow-y: auto;
            max-height: 100%;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                width: 90%;
            }
        }

        @media (max-width: 580px) {
            .container {
                min-height: auto;
                height: 100vh;
                margin-top: 20px;
            }
            
            .form-container, .overlay-container {
                position: relative;
                width: 100%;
                left: 0;
                height: auto;
            }
            
            .overlay-container {
                margin-top: 20px;
            }
            
            .overlay {
                left: 0;
                width: 100%;
            }
            
            .overlay-panel {
                width: 100%;
                padding: 20px;
            }
            
            .container.right-panel-active .sign-in-container,
            .container.right-panel-active .sign-up-container {
                transform: none;
            }
            
            .sign-in-container {
                display: block;
            }
            
            .container.right-panel-active .sign-in-container {
                display: none;
            }
            
            .sign-up-container {
                opacity: 1;
                z-index: 5;
                display: none;
            }
            
            .container.right-panel-active .sign-up-container {
                display: block;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="login-page">
        <div class="login-container">
            <div class="container <?php echo $active_panel; ?>" id="container">
        <!-- Form Đăng Nhập -->
        <div class="form-container sign-in-container">
            <form method="POST">
                <h1>Đăng Nhập</h1>
                
                <?php if ($error_login): ?>
                    <div class="message error-message"><?php echo $error_login; ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="message success-message"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="social-container">
                    <a href="#" class="social"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social"><i class="fab fa-google-plus-g"></i></a>
                    <a href="#" class="social"><i class="fab fa-linkedin-in"></i></a>
                </div>
                <span>hoặc sử dụng tài khoản của bạn</span>
                <input type="text" name="username" placeholder="Tên đăng nhập" />
                <input type="password" name="password" placeholder="Mật khẩu" />
                <a href="#">Quên mật khẩu?</a>
                <button type="submit" name="login">Đăng Nhập</button>
            </form>
        </div>
        
        <!-- Form Đăng Ký -->
        <div class="form-container sign-up-container">
            <div class="form-scroll">
                <form method="POST">
                    <h1>Đăng Ký</h1>
                    
                    <?php if ($error_register): ?>
                        <div class="message error-message"><?php echo $error_register; ?></div>
                    <?php endif; ?>
                    
                    <div class="social-container">
                        <a href="#" class="social"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social"><i class="fab fa-google-plus-g"></i></a>
                        <a href="#" class="social"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                    <span>hoặc sử dụng email của bạn để đăng ký</span>
                    <input type="text" name="reg_username" placeholder="Tên đăng nhập" required />
                    <input type="email" name="reg_email" placeholder="Email" required />
                    <input type="password" name="reg_password" placeholder="Mật khẩu" required />
                    <input type="password" name="reg_confirm_password" placeholder="Xác nhận mật khẩu" required />
                    <input type="tel" name="reg_phone" placeholder="Số điện thoại (tùy chọn)" />
                    <button type="submit" name="register">Đăng Ký</button>
                </form>
            </div>
        </div>
        
        <!-- Overlay Panel -->
        <div class="overlay-container">
            <div class="overlay">
                <div class="overlay-panel overlay-left">
                    <h1>Chào Mừng Trở Lại!</h1>
                    <p>Để giữ kết nối với chúng tôi, vui lòng đăng nhập bằng thông tin cá nhân của bạn</p>
                    <button class="ghost" id="signIn">Đăng Nhập</button>
                </div>
                <div class="overlay-panel overlay-right">
                    <h1>Xin Chào!</h1>
                    <p>Nhập thông tin cá nhân của bạn và bắt đầu hành trình với chúng tôi</p>
                    <button class="ghost" id="signUp">Đăng Ký</button>
                </div>
            </div>
        </div>
        </div>
    </div>

    <script>
        const signUpButton = document.getElementById('signUp');
        const signInButton = document.getElementById('signIn');
        const container = document.getElementById('container');

        signUpButton.addEventListener('click', () => {
            container.classList.add('right-panel-active');
        });

        signInButton.addEventListener('click', () => {
            container.classList.remove('right-panel-active');
        });
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
