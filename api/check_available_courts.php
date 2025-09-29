<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

function checkAvailableCourts($date, $start_time, $end_time) {
    global $pdo;
    
    try {
        // Lấy tất cả sân
        $courts_sql = "SELECT court_id, court_name FROM court WHERE status = 'available' ORDER BY court_name";
        $courts_stmt = $pdo->prepare($courts_sql);
        $courts_stmt->execute();
        $all_courts = $courts_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Lấy các sân đã được đặt trong khung giờ yêu cầu
        $booked_sql = "
            SELECT DISTINCT court_id 
            FROM booking 
            WHERE booking_date = ? 
            AND status IN ('confirmed', 'pending')
            AND (
                (start_time < ? AND end_time > ?) OR
                (start_time < ? AND end_time > ?) OR
                (start_time >= ? AND end_time <= ?)
            )
        ";
        
        $booked_stmt = $pdo->prepare($booked_sql);
        $booked_stmt->execute([
            $date,
            $end_time, $start_time,
            $start_time, $start_time,
            $start_time, $end_time
        ]);
        $booked_courts = $booked_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Tìm sân còn trống
        $available_courts = [];
        foreach ($all_courts as $court) {
            if (!in_array($court['court_id'], $booked_courts)) {
                $available_courts[] = $court;
            }
        }
        
        return [
            'success' => true,
            'date' => $date,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'available_courts' => $available_courts,
            'total_courts' => count($all_courts),
            'available_count' => count($available_courts)
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Lỗi khi kiểm tra sân: ' . $e->getMessage()
        ];
    }
}

// Xử lý request
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode([
        'success' => false,
        'error' => 'Dữ liệu không hợp lệ'
    ]);
    exit;
}

$date = $input['date'] ?? '';
$start_time = $input['start_time'] ?? '';
$end_time = $input['end_time'] ?? '';

// Validate input
if (empty($date) || empty($start_time) || empty($end_time)) {
    echo json_encode([
        'success' => false,
        'error' => 'Thiếu thông tin ngày giờ'
    ]);
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode([
        'success' => false,
        'error' => 'Định dạng ngày không hợp lệ (YYYY-MM-DD)'
    ]);
    exit;
}

// Validate time format
if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $start_time) || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $end_time)) {
    echo json_encode([
        'success' => false,
        'error' => 'Định dạng giờ không hợp lệ (HH:MM:SS)'
    ]);
    exit;
}

$result = checkAvailableCourts($date, $start_time, $end_time);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
?>