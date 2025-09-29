<?php
// VNPay payment configuration
// Replace the below with your actual VNPay credentials

return [
    // VNPay credentials
    'vnp_TmnCode' => 'YCQ86PQG', // Mã website tại VNPAY 
    'vnp_HashSecret' => '1VBIGAJLK0LWCWRGSFT5IM4AENLDBXQ8', // Chuỗi bí mật
    'vnp_Url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html', // URL thanh toán sandbox
    'vnp_ReturnUrl' => 'http://127.0.0.1/HP_badminton/vnpay_return.php', // URL return
    'vnp_IpnUrl' => 'http://127.0.0.1/HP_badminton/vnpay_ipn.php', // URL IPN
    
    // Environment settings
    'environment' => 'sandbox', // 'sandbox' or 'live'
    
    // Currency and locale
    'vnp_CurrCode' => 'VND',
    'vnp_Locale' => 'vn',
    
    // Default settings
    'vnp_Command' => 'pay',
    'vnp_Version' => '2.1.0',
];
?>
