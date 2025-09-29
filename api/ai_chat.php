<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/ai_config.php';
require_once '../config/database.php';

function parseVietnameseDateTime($text) {
    // Chuyển đổi ngày tháng tiếng Việt sang định dạng chuẩn
    $text = strtolower($text);
    
    // Extract date
    $date_patterns = [
        '/(\d{1,2})\/(\d{1,2})\/(\d{4})/',
        '/(\d{1,2})\/(\d{1,2})/',
        '/ngày (\d{1,2})\/(\d{1,2})/',
        '/ngày (\d{1,2}) tháng (\d{1,2})/',
        '/(\d{1,2})-(\d{1,2})-(\d{4})/'
    ];
    
    $current_year = date('Y');
    $date = null;
    
    foreach ($date_patterns as $pattern) {
        if (preg_match($pattern, $text, $matches)) {
            if (count($matches) >= 3) {
                $day = intval($matches[1]);
                $month = intval($matches[2]);
                $year = isset($matches[3]) ? intval($matches[3]) : $current_year;
                $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
                break;
            }
        }
    }
    
    // Extract time
    $time_patterns = [
        '/(\d{1,2}):(\d{2})\s*đến\s*(\d{1,2}):(\d{2})/',
        '/(\d{1,2})h(\d{2})?\s*đến\s*(\d{1,2})h(\d{2})?/',
        '/(\d{1,2}):\d{2}\s*-\s*(\d{1,2}):\d{2}/',
        '/từ\s*(\d{1,2}):(\d{2})\s*đến\s*(\d{1,2}):(\d{2})/',
        '/lúc\s*(\d{1,2}):(\d{2})\s*đến\s*(\d{1,2}):(\d{2})/'
    ];
    
    $start_time = null;
    $end_time = null;
    
    foreach ($time_patterns as $pattern) {
        if (preg_match($pattern, $text, $matches)) {
            $start_hour = intval($matches[1]);
            $start_min = isset($matches[2]) ? intval($matches[2]) : 0;
            $end_hour = intval($matches[3]);
            $end_min = isset($matches[4]) ? intval($matches[4]) : 0;
            
            $start_time = sprintf('%02d:%02d:00', $start_hour, $start_min);
            $end_time = sprintf('%02d:%02d:00', $end_hour, $end_min);
            break;
        }
    }
    
    return [
        'date' => $date,
        'start_time' => $start_time,
        'end_time' => $end_time
    ];
}

function checkCourtAvailability($date, $start_time, $end_time, $court_name = null) {
    global $pdo;
    
    try {
        // Xử lý date trống hoặc không hợp lệ
        if (empty($date)) {
            $date = date('Y-m-d'); // Hôm nay
        }
        
        // Chuẩn hóa thời gian
        if (empty($start_time)) {
            $start_time = date('H:i:s');
        } else if (strlen($start_time) <= 5) {
            $start_time .= ':00';
        }
        
        if (empty($end_time)) {
            $end_time = date('H:i:s', strtotime('+2 hours', strtotime($start_time)));
        } else if (strlen($end_time) <= 5) {
            $end_time .= ':00';
        }
        
        // Truy vấn cơ sở dữ liệu để kiểm tra sân trống
        $sql = "SELECT c.court_id, c.court_name 
                FROM court c 
                WHERE c.status = 'available'";
        
        // Nếu có yêu cầu về tên sân cụ thể
        if (!empty($court_name)) {
            $sql .= " AND c.court_name LIKE :court_name";
        }
        
        $sql .= " AND c.court_id NOT IN (
                SELECT b.court_id 
                FROM booking b 
                WHERE b.booking_date = :date 
                AND b.status IN ('confirmed', 'pending')
                AND ((b.start_time <= :end_time AND b.end_time >= :start_time) 
                OR (b.start_time >= :start_time AND b.start_time < :end_time)))";
        
        $stmt = $pdo->prepare($sql);
        
        // Bind parameters
        $stmt->bindParam(':date', $date);
        $stmt->bindParam(':start_time', $start_time);
        $stmt->bindParam(':end_time', $end_time);
        if (!empty($court_name)) {
            $court_search = '%' . $court_name . '%';
            $stmt->bindParam(':court_name', $court_search);
        }
        
        $stmt->execute();
        
        $available_courts = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $available_courts[] = [
                'court_id' => $row['court_id'],
                'court_name' => $row['court_name']
            ];
        }
        
        // Get total courts count for comparison
        $stmt_total = $pdo->query("SELECT COUNT(*) as total FROM court");
        $total_courts = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
        
        return [
            'date' => $date,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'available_courts' => $available_courts,
            'total_courts' => $total_courts,
            'status' => 'success'
        ];
        
    } catch (PDOException $e) {
        return [
            'status' => 'error',
            'message' => $e->getMessage()
        ];
    }
}

function generateResponse($user_message) {
    if (OPENAI_API_KEY === 'YOUR_OPENAI_API_KEY') {
        // Nếu không có API key, sử dụng chế độ database-only
        return useDirectDatabaseQuery($user_message);
    }
    
    // Kiểm tra nếu lỗi OpenAI quota hoặc lỗi khác, sử dụng fallback database-only
    try {
        $system_prompt = "Bạn là AI assistant của hệ thống đặt sân cầu lông. Nhiệm vụ của bạn là giúp khách hàng kiểm tra tình trạng sân trống bằng cách truy vấn thông tin từ database thật.

Khi khách hàng hỏi về sân trống, hãy:
1. Phân tích câu hỏi để trích xuất thông tin ngày, giờ, và sân cụ thể (nếu có)
2. Gọi function check_court_availability để kiểm tra thông tin thực tế từ database
3. Trả lời một cách ngắn gọn, chính xác và thân thiện

Xử lý các tình huống đặc biệt:
- Khi người dùng hỏi 'hôm nay' hoặc 'tối nay' - sử dụng ngày hiện tại
- Khi người dùng hỏi 'ngày mai' hoặc 'mai' - sử dụng ngày tiếp theo
- Với giờ, chuyển đổi 'sáng' (6h-11h), 'trưa' (11h-14h), 'chiều' (14h-18h), 'tối' (18h-22h)
- Nếu không có thông tin giờ cụ thể, ưu tiên khung giờ tối (18h-22h)

Ví dụ câu trả lời ngắn gọn:
- '✅ Khung giờ 15:00-17:00 ngày 20/09 hiện còn trống sân S1, S2 và S3.'
- '❌ Rất tiếc, khung giờ 19:00-21:00 ngày 25/09 tất cả sân đều đã được đặt.'
- '✅ Sân 1 còn trống tối nay từ 18:00-20:00. Giá 100.000đ/giờ.'

Hãy trả lời bằng tiếng Việt, ngắn gọn và thân thiện.";
        
        $messages = [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $user_message]
        ];
        
        $functions = [
            [
                'name' => 'check_court_availability',
                'description' => 'Kiểm tra tình trạng sân cầu lông còn trống trong khung giờ cụ thể',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => [
                            'type' => 'string',
                            'description' => 'Ngày cần kiểm tra theo định dạng YYYY-MM-DD. Nếu người dùng hỏi "hôm nay" hoặc "ngày mai", chuyển đổi thành ngày thực tế.'
                        ],
                        'court_name' => [
                            'type' => 'string',
                            'description' => 'Tên sân cụ thể cần kiểm tra (tuỳ chọn). Ví dụ: "Sân 1", "S1", v.v.'
                        ],
                        'start_time' => [
                            'type' => 'string',
                            'description' => 'Giờ bắt đầu theo định dạng HH:MM:SS'
                        ],
                        'end_time' => [
                            'type' => 'string',
                            'description' => 'Giờ kết thúc theo định dạng HH:MM:SS'
                        ]
                    ],
                    'required' => ['date', 'start_time', 'end_time']
                ]
            ]
        ];
    
    $data = [
        'model' => OPENAI_MODEL,
        'messages' => $messages,
        'functions' => $functions,
        'function_call' => 'auto',
        'temperature' => OPENAI_TEMPERATURE,
        'max_tokens' => OPENAI_MAX_TOKENS
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . OPENAI_API_KEY
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, OPENAI_API_URL);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        // Nếu có lỗi từ API, ghi log và chuyển sang chế độ database-only
        error_log("OpenAI API Error: " . $http_code . " - " . $response);
        return useDirectDatabaseQuery($user_message);
    }
    
    $result = json_decode($response, true);
    
    if (isset($result['choices'][0]['message']['function_call'])) {
        // AI muốn gọi function
        $function_call = $result['choices'][0]['message']['function_call'];
        $function_name = $function_call['name'];
        $function_args = json_decode($function_call['arguments'], true);
        
        if ($function_name === 'check_court_availability') {
            // Gọi function kiểm tra sân
            $court_data = checkCourtAvailability(
                $function_args['date'],
                $function_args['start_time'],
                $function_args['end_time'],
                isset($function_args['court_name']) ? $function_args['court_name'] : null
            );
            
            // Gửi kết quả function về AI để tạo câu trả lời
            $messages[] = $result['choices'][0]['message'];
            $messages[] = [
                'role' => 'function',
                'name' => $function_name,
                'content' => json_encode($court_data, JSON_UNESCAPED_UNICODE)
            ];
            
            $final_data = [
                'model' => OPENAI_MODEL,
                'messages' => $messages,
                'temperature' => OPENAI_TEMPERATURE,
                'max_tokens' => 300
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, OPENAI_API_URL);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($final_data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $final_response = curl_exec($ch);
            curl_close($ch);
            
            $final_result = json_decode($final_response, true);
            return $final_result['choices'][0]['message']['content'] ?? 'Xin lỗi, tôi không thể xử lý yêu cầu này.';
        }
    }
    
    return $result['choices'][0]['message']['content'] ?? 'Xin lỗi, tôi không hiểu yêu cầu của bạn.';
    
    } catch (Exception $e) {
        // Nếu có lỗi, sử dụng database-only mode
        error_log("OpenAI API Exception: " . $e->getMessage());
        return useDirectDatabaseQuery($user_message);
    }
}

function useDirectDatabaseQuery($user_message) {
    // Fallback function khi không có OpenAI API hoặc có lỗi
    $datetime_info = parseVietnameseDateTime($user_message);
    
    // Xử lý ngày
    $date = $datetime_info['date'];
    if (empty($date)) {
        // Nếu không có ngày, sử dụng hôm nay
        if (strpos(strtolower($user_message), 'hôm nay') !== false || 
            strpos(strtolower($user_message), 'tối nay') !== false) {
            $date = date('Y-m-d');
        } elseif (strpos(strtolower($user_message), 'ngày mai') !== false || 
                  strpos(strtolower($user_message), 'mai') !== false) {
            $date = date('Y-m-d', strtotime('+1 day'));
        } else {
            $date = date('Y-m-d'); // Mặc định hôm nay
        }
    }
    
    // Xử lý giờ
    $start_time = $datetime_info['start_time'];
    $end_time = $datetime_info['end_time'];
    
    if (empty($start_time)) {
        // Nếu không có giờ cụ thể, đoán dựa trên từ khóa
        if (strpos(strtolower($user_message), 'sáng') !== false) {
            $start_time = '06:00:00';
            $end_time = '11:00:00';
        } elseif (strpos(strtolower($user_message), 'trưa') !== false) {
            $start_time = '11:00:00';
            $end_time = '14:00:00';
        } elseif (strpos(strtolower($user_message), 'chiều') !== false) {
            $start_time = '14:00:00';
            $end_time = '18:00:00';
        } elseif (strpos(strtolower($user_message), 'tối') !== false) {
            $start_time = '18:00:00';
            $end_time = '22:00:00';
        } else {
            // Mặc định khung giờ tối
            $start_time = '18:00:00';
            $end_time = '20:00:00';
        }
    }
    
    // Kiểm tra sân
    $court_data = checkCourtAvailability($date, $start_time, $end_time);
    
    if ($court_data['status'] === 'error') {
        return "Xin lỗi, có lỗi khi kiểm tra thông tin sân: " . $court_data['message'];
    }
    
    $available_courts = $court_data['available_courts'];
    $date_formatted = date('d/m/Y', strtotime($court_data['date']));
    $start_formatted = date('H:i', strtotime($court_data['start_time']));
    $end_formatted = date('H:i', strtotime($court_data['end_time']));
    
    if (empty($available_courts)) {
        return "❌ Rất tiếc, khung giờ {$start_formatted}-{$end_formatted} ngày {$date_formatted} tất cả sân đều đã được đặt.";
    } else {
        $court_names = array_column($available_courts, 'court_name');
        $courts_list = implode(', ', $court_names);
        return "✅ Khung giờ {$start_formatted}-{$end_formatted} ngày {$date_formatted} hiện còn trống: {$courts_list}.";
    }
}

// Xử lý request
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['message'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Thiếu nội dung tin nhắn'
    ]);
    exit;
}

$user_message = trim($input['message']);

if (empty($user_message)) {
    echo json_encode([
        'success' => false,
        'error' => 'Tin nhắn không được để trống'
    ]);
    exit;
}

try {
    $response = generateResponse($user_message);
    
    // Thống nhất format response giữa tất cả các API
    echo json_encode([
        'success' => true,
        'message' => $response, // Dùng key 'message' để thống nhất với các API khác
        'response' => $response  // Giữ key 'response' để tương thích ngược
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Lỗi xử lý: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>