<?php
require_once 'config/database.php';

echo "=== KIỂM TRA DATABASE ===\n\n";

try {
    // 1. Kiểm tra các sân
    echo "1. DANH SÁCH SÂN:\n";
    $courts_sql = "SELECT court_id, court_name, status FROM courts ORDER BY court_name";
    $courts_stmt = $pdo->prepare($courts_sql);
    $courts_stmt->execute();
    $courts = $courts_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($courts as $court) {
        echo "- {$court['court_name']} (ID: {$court['court_id']}, Status: {$court['status']})\n";
    }
    
    // 2. Kiểm tra booking ngày 18/09/2025
    echo "\n2. BOOKING NGÀY 18/09/2025:\n";
    $booking_sql = "
        SELECT b.booking_id, c.court_name, b.booking_date, b.start_time, b.end_time, b.status
        FROM bookings b
        JOIN courts c ON b.court_id = c.court_id
        WHERE b.booking_date = '2025-09-18'
        ORDER BY b.start_time
    ";
    $booking_stmt = $pdo->prepare($booking_sql);
    $booking_stmt->execute();
    $bookings = $booking_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($bookings)) {
        echo "- Không có booking nào ngày 18/09/2025\n";
    } else {
        foreach ($bookings as $booking) {
            echo "- {$booking['court_name']}: {$booking['start_time']} - {$booking['end_time']} (Status: {$booking['status']})\n";
        }
    }
    
    // 3. Kiểm tra booking trong khung 15:00-17:00 ngày 18/09
    echo "\n3. BOOKING KHUNG 15:00-17:00 NGÀY 18/09/2025:\n";
    $specific_sql = "
        SELECT c.court_name, b.start_time, b.end_time, b.status
        FROM bookings b
        JOIN courts c ON b.court_id = c.court_id
        WHERE b.booking_date = '2025-09-18'
        AND b.status IN ('confirmed', 'pending')
        AND (
            (b.start_time < '17:00:00' AND b.end_time > '15:00:00') OR
            (b.start_time < '15:00:00' AND b.end_time > '15:00:00') OR
            (b.start_time >= '15:00:00' AND b.end_time <= '17:00:00')
        )
        ORDER BY b.start_time
    ";
    $specific_stmt = $pdo->prepare($specific_sql);
    $specific_stmt->execute();
    $specific_bookings = $specific_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($specific_bookings)) {
        echo "- Không có booking nào trong khung 15:00-17:00\n";
        echo "- Có nghĩa là TẤT CẢ SÂN TRỐNG trong khung giờ này!\n";
    } else {
        foreach ($specific_bookings as $booking) {
            echo "- {$booking['court_name']}: {$booking['start_time']} - {$booking['end_time']} (Status: {$booking['status']})\n";
        }
    }
    
    // 4. Test logic AI
    echo "\n4. TEST LOGIC AI:\n";
    
    // Lấy tất cả sân active
    $all_courts_sql = "SELECT court_id, court_name FROM courts WHERE status = 'active' ORDER BY court_name";
    $all_courts_stmt = $pdo->prepare($all_courts_sql);
    $all_courts_stmt->execute();
    $all_courts = $all_courts_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "- Tổng số sân active: " . count($all_courts) . "\n";
    
    // Lấy sân đã đặt trong khung 15:00-17:00 ngày 18/09
    $booked_sql = "
        SELECT DISTINCT court_id 
        FROM bookings 
        WHERE booking_date = '2025-09-18'
        AND status IN ('confirmed', 'pending')
        AND (
            (start_time < '17:00:00' AND end_time > '15:00:00') OR
            (start_time < '15:00:00' AND end_time > '15:00:00') OR
            (start_time >= '15:00:00' AND end_time <= '17:00:00')
        )
    ";
    $booked_stmt = $pdo->prepare($booked_sql);
    $booked_stmt->execute();
    $booked_courts = $booked_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "- Số sân đã đặt trong khung 15:00-17:00: " . count($booked_courts) . "\n";
    
    // Tính sân trống
    $available_courts = [];
    foreach ($all_courts as $court) {
        if (!in_array($court['court_id'], $booked_courts)) {
            $available_courts[] = $court;
        }
    }
    
    echo "- Số sân trống: " . count($available_courts) . "\n";
    
    if (!empty($available_courts)) {
        echo "- Sân trống: ";
        $names = array_map(function($c) { return $c['court_name']; }, $available_courts);
        echo implode(', ', $names) . "\n";
    }
    
} catch (Exception $e) {
    echo "LỖI: " . $e->getMessage() . "\n";
}
?>