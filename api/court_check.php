<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

function checkCourt($query) {
    try {
        // Kết nối database
        require_once '../config/database.php';
        
        $query_lower = mb_strtolower($query, 'UTF-8');
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        
        // Xác định ngày cần kiểm tra
        $check_date = $today; // Mặc định là hôm nay
        if (strpos($query_lower, 'mai') !== false || strpos($query_lower, 'ngày mai') !== false) {
            $check_date = $tomorrow;
        }
        
        // Xác định khung giờ (nếu được đề cập)
        $start_time = null;
        $end_time = null;
        
        // Tìm các giờ được đề cập
        if (preg_match('/(\d+)[h:](\d+)?\s*(?:đến|tới|to|-|den)?\s*(\d+)[h:]?(\d+)?/i', $query_lower, $time_matches)) {
            // Format: "5h đến 7h" hoặc "5:00 đến 7:00"
            $hour_start = $time_matches[1];
            $minute_start = isset($time_matches[2]) && $time_matches[2] ? $time_matches[2] : '00';
            $hour_end = $time_matches[3];
            $minute_end = isset($time_matches[4]) && $time_matches[4] ? $time_matches[4] : '00';
            
            $start_time = sprintf('%02d:%02d:00', $hour_start, $minute_start);
            $end_time = sprintf('%02d:%02d:00', $hour_end, $minute_end);
        } elseif (preg_match('/(\d+)[h:]/i', $query_lower, $time_match)) {
            // Format: "5h" (chỉ một giờ)
            $hour = $time_match[1];
            $start_time = sprintf('%02d:00:00', $hour);
            $end_time = sprintf('%02d:00:00', $hour + 1);  // Giả định 1 giờ kế tiếp
        }
        
        // Xác định sân cụ thể nếu được hỏi
        $court_id = null;
        $court_name = null;
        if (preg_match('/s[aâă]n\s+(\d+)/i', $query_lower, $matches) || 
            preg_match('/s[aâă]n\s+([a-z]\d+)/i', $query_lower, $matches)) {
            // Tìm sân theo tên trong database
            $court_name = $matches[1];
            $sql_court = "SELECT court_id, court_name FROM court WHERE court_name LIKE :name";
            $stmt_court = $pdo->prepare($sql_court);
            $stmt_court->execute(['name' => '%' . $court_name . '%']);
            $court_result = $stmt_court->fetch(PDO::FETCH_ASSOC);
            
            if ($court_result) {
                $court_id = $court_result['court_id'];
                $court_name = $court_result['court_name'];
            }
        }
        
        // Truy vấn sân trống từ database
        $sql = "SELECT c.court_id, c.court_name FROM court c 
                WHERE c.status = 'available'";
        
        // Kiểm tra booking nếu có thời gian cụ thể
        if ($start_time && $end_time) {
            $sql .= " AND c.court_id NOT IN (
                        SELECT b.court_id FROM booking b 
                        WHERE b.booking_date = :booking_date 
                        AND b.status IN ('confirmed', 'pending')
                        AND NOT (b.end_time <= :start_time OR b.start_time >= :end_time)
                    )";
        }
        
        // Lọc theo sân cụ thể nếu được chỉ định
        if ($court_id) {
            $sql .= " AND c.court_id = :court_id";
        }
        
        $sql .= " ORDER BY c.court_name LIMIT 5";
        
        $stmt = $pdo->prepare($sql);
        
        // Bind các tham số
        $params = [];
        if ($start_time && $end_time) {
            $params['booking_date'] = $check_date;
            $params['start_time'] = $start_time;
            $params['end_time'] = $end_time;
        }
        if ($court_id) {
            $params['court_id'] = $court_id;
        }
        
        $stmt->execute($params);
        
        // Lấy kết quả
        $courts = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $courts[] = $row['court_name'];
        }
        
        // Tạo câu trả lời dựa trên kết quả
        $time_info = "";
        if ($check_date == $tomorrow) {
            $time_info = " ngày mai";
        } elseif ($check_date == $today) {
            $time_info = " hôm nay";
        }
        
        $time_range = "";
        if ($start_time && $end_time) {
            $time_range = " từ " . substr($start_time, 0, 5) . " đến " . substr($end_time, 0, 5);
        }
        
        // Trả về kết quả phù hợp
        if (count($courts) > 0) {
            if ($court_id) {
                return "✅ Sân " . $court_name . $time_info . $time_range . " còn trống. Giá 100k/giờ.";
            } else {
                return "✅ Có " . count($courts) . " sân trống" . $time_info . $time_range . ": " . implode(", ", $courts) . ". Giá 100k/giờ.";
            }
        } else {
            if ($court_id) {
                return "❌ Sân " . $court_name . $time_info . $time_range . " không còn trống. Vui lòng thử sân khác hoặc khung giờ khác.";
            } else {
                return "❌ Không có sân nào trống" . $time_info . $time_range . ". Vui lòng thử khung giờ khác.";
            }
        }
    } catch (Exception $e) {
        // Log lỗi để debug
        error_log("Database error: " . $e->getMessage());
        return "⚠️ Lỗi kiểm tra sân: " . $e->getMessage();
    }
}

// Get input with better error handling
$raw_input = file_get_contents('php://input');

// Debug info
error_log("Raw input: " . $raw_input);

// Decode JSON
$input = json_decode($raw_input, true);
error_log("Decoded input: " . print_r($input, true));

if (empty($input) || !isset($input['message'])) {
    echo json_encode([
        'success' => false, 
        'error' => 'Thiếu dữ liệu tin nhắn',
        'debug' => [
            'raw_input' => $raw_input,
            'json_error' => json_last_error_msg()
        ]
    ]);
    exit;
}

$user_message = trim($input['message']);
$message_lower = mb_strtolower($user_message, 'UTF-8');

// Kiểm tra các từ khóa để xác định xem có phải câu hỏi về sân không
$court_keywords = [
    'sân', 'san', 'court', 'đặt', 'dat', 
    'trống', 'trong', 'available', 
    'khung giờ', 'khung gio', 'thời gian', 'thoi gian',
    'còn', 'con', '5h', '6h', '7h', '8h', '9h', '10h'
];

$is_court_question = false;
foreach ($court_keywords as $keyword) {
    if (strpos($message_lower, $keyword) !== false) {
        $is_court_question = true;
        break;
    }
}

// Xử lý câu hỏi
if ($is_court_question) {
    $response = checkCourt($user_message);
} else {
    // Câu trả lời mặc định nếu không phải hỏi về sân
    $response = "Tôi có thể giúp bạn kiểm tra sân trống. Hãy hỏi: \"Tối nay có sân trống không?\" hoặc \"5h-7h ngày mai sân 1 còn trống không?\"";
}

echo json_encode([
    'success' => true,
    'message' => $response
], JSON_UNESCAPED_UNICODE);
?>