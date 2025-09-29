<?php
// VNPay IPN (Instant Payment Notification) Handler
// This file handles server-to-server notifications from VNPay

require_once __DIR__ . '/config/database.php';

// Load VNPay config
$vnpayConfig = require __DIR__ . '/config/vnpay.php';

// Get POST data from VNPay
$inputData = array();
foreach ($_POST as $key => $value) {
    if (substr($key, 0, 4) == "vnp_") {
        $inputData[$key] = $value;
    }
}

// Log IPN data for debugging
error_log("VNPay IPN received: " . json_encode($inputData));

// Verify secure hash
$vnp_SecureHash = $_POST['vnp_SecureHash'] ?? '';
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
    error_log("VNPay IPN: Invalid signature");
    http_response_code(400);
    echo "INVALID_SIGNATURE";
    exit();
}

// Extract payment information
$vnp_ResponseCode = $_POST['vnp_ResponseCode'] ?? '';
$vnp_TxnRef = $_POST['vnp_TxnRef'] ?? '';
$vnp_Amount = $_POST['vnp_Amount'] ?? '';
$vnp_OrderInfo = $_POST['vnp_OrderInfo'] ?? '';
$vnp_BankCode = $_POST['vnp_BankCode'] ?? '';
$vnp_PayDate = $_POST['vnp_PayDate'] ?? '';
$vnp_TransactionNo = $_POST['vnp_TransactionNo'] ?? '';

// Extract booking ID from TxnRef (format: HP_booking_id_timestamp)
$txnRefParts = explode('_', $vnp_TxnRef);
if (count($txnRefParts) < 2) {
    error_log("VNPay IPN: Invalid TxnRef format: " . $vnp_TxnRef);
    http_response_code(400);
    echo "INVALID_TXNREF";
    exit();
}

$bookingId = $txnRefParts[1];

try {
    // Check if payment was successful
    if ($vnp_ResponseCode == '00') {
        // Payment successful - update payment info only, keep status pending for admin approval
        $stmt = $pdo->prepare("
            UPDATE booking 
            SET payment_method = 'vnpay',
                payment_transaction_id = ?,
                payment_bank_code = ?,
                payment_date = ?,
                updated_at = NOW()
            WHERE booking_id = ? AND status = 'pending'
        ");
        
        $result = $stmt->execute([
            $vnp_TransactionNo,
            $vnp_BankCode,
            date('Y-m-d H:i:s', strtotime($vnp_PayDate)),
            $bookingId
        ]);
        
        if ($stmt->rowCount() > 0) {
            error_log("VNPay IPN: Booking {$bookingId} payment info updated - still pending admin approval");
            echo "OK";
        } else {
            error_log("VNPay IPN: Booking {$bookingId} not found or already processed");
            echo "BOOKING_NOT_FOUND";
        }
        
    } else {
        // Payment failed - update booking status
        $stmt = $pdo->prepare("
            UPDATE booking 
            SET status = 'payment_failed', 
                payment_method = 'vnpay',
                payment_transaction_id = ?,
                payment_bank_code = ?,
                payment_date = ?,
                updated_at = NOW()
            WHERE booking_id = ? AND status = 'pending'
        ");
        
        $result = $stmt->execute([
            $vnp_TransactionNo,
            $vnp_BankCode,
            date('Y-m-d H:i:s', strtotime($vnp_PayDate)),
            $bookingId
        ]);
        
        if ($stmt->rowCount() > 0) {
            error_log("VNPay IPN: Booking {$bookingId} marked as payment failed");
            echo "PAYMENT_FAILED";
        } else {
            error_log("VNPay IPN: Booking {$bookingId} not found or already processed");
            echo "BOOKING_NOT_FOUND";
        }
    }
    
} catch (Exception $e) {
    error_log("VNPay IPN Error: " . $e->getMessage());
    http_response_code(500);
    echo "INTERNAL_ERROR";
    exit();
}
?>
