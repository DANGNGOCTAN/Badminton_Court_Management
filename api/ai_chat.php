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

function getAvailableTimeSlots($date, $from_time = null) {
    global $pdo;
    
    try {
        // Xử lý date trống hoặc không hợp lệ
        if (empty($date)) {
            $date = date('Y-m-d'); // Hôm nay
        }
        
        // Xử lý thời gian bắt đầu - nếu không có thì dùng giờ hiện tại
        if (empty($from_time)) {
            $from_time = date('H:i:s');
        } else if (strlen($from_time) <= 5) {
            $from_time .= ':00';
        }
        
        // Giờ đóng cửa (22:00)
        $closing_time = '22:00:00';
        
        // Lấy tất cả sân có sẵn
        $stmt_courts = $pdo->prepare("SELECT court_id, court_name FROM court WHERE status = 'available' ORDER BY court_name");
        $stmt_courts->execute();
        $courts = $stmt_courts->fetchAll(PDO::FETCH_ASSOC);
        
        $result = [];
        
        foreach ($courts as $court) {
            // Lấy tất cả booking của sân này trong ngày
            $stmt_bookings = $pdo->prepare("
                SELECT start_time, end_time 
                FROM booking 
                WHERE court_id = :court_id 
                AND booking_date = :date 
                AND status IN ('confirmed', 'pending')
                ORDER BY start_time
            ");
            $stmt_bookings->bindParam(':court_id', $court['court_id']);
            $stmt_bookings->bindParam(':date', $date);
            $stmt_bookings->execute();
            $bookings = $stmt_bookings->fetchAll(PDO::FETCH_ASSOC);
            
            // Tìm các khoảng thời gian trống
            $available_slots = [];
            $current_time = $from_time;
            
            foreach ($bookings as $booking) {
                $booking_start = $booking['start_time'];
                $booking_end = $booking['end_time'];
                
                // Nếu có khoảng trống trước booking này
                if ($current_time < $booking_start) {
                    $available_slots[] = [
                        'start' => $current_time,
                        'end' => $booking_start
                    ];
                }
                
                // Cập nhật current_time
                if ($booking_end > $current_time) {
                    $current_time = $booking_end;
                }
            }
            
            // Kiểm tra khoảng thời gian cuối (từ booking cuối đến giờ đóng cửa)
            if ($current_time < $closing_time) {
                $available_slots[] = [
                    'start' => $current_time,
                    'end' => $closing_time
                ];
            }
            
            // Chỉ thêm sân có khoảng thời gian trống
            if (!empty($available_slots)) {
                $result[] = [
                    'court_id' => $court['court_id'],
                    'court_name' => $court['court_name'],
                    'available_slots' => $available_slots
                ];
            }
        }
        
        return [
            'date' => $date,
            'from_time' => $from_time,
            'closing_time' => $closing_time,
            'courts_availability' => $result,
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
    // Kiểm tra các câu chào hỏi thông thường trước
    $message_lower = strtolower(trim($user_message));
    $greetings = ['hi', 'hello', 'xin chào', 'chào', 'hey', 'chào bạn', 'hello bot'];
    
    if (in_array($message_lower, $greetings) || strlen($message_lower) <= 3) {
        return "👋 Xin chào! Tôi là AI assistant của hệ thống đặt sân cầu lông HP Badminton. Tôi có thể giúp bạn:\n\n• Kiểm tra sân trống theo ngày giờ\n• Tìm khung giờ phù hợp\n• Thông tin về giá sân\n\nHãy hỏi tôi như: \"Tối nay có sân trống không?\" hoặc \"Sân 1 ngày mai 19h có trống không?\"";
    }
    
    if (OPENAI_API_KEY === 'YOUR_OPENAI_API_KEY') {
        // Nếu không có API key, sử dụng chế độ database-only
        return useDirectDatabaseQuery($user_message);
    }
    
    // Kiểm tra nếu lỗi OpenAI quota hoặc lỗi khác, sử dụng fallback database-only
    try {
        $system_prompt = "Bạn là AI assistant của hệ thống đặt sân cầu lông. Nhiệm vụ của bạn là giúp khách hàng kiểm tra tình trạng sân trống bằng cách truy vấn thông tin từ database thật.

QUAN TRỌNG: CHỈ GỌI MỘT FUNCTION DUY NHẤT CHO MỖI CÂU HỎI!

Khi khách hàng hỏi về sân trống, hãy:
1. Phân tích câu hỏi để hiểu yêu cầu cụ thể
2. Chọn function phù hợp (CHỈ GỌI 1 FUNCTION):
   - Sử dụng get_available_time_slots khi khách hàng hỏi chung chung như 'tối nay có sân không', 'hôm nay còn sân trống không', không có thời gian cụ thể
   - Sử dụng check_court_availability khi khách hàng có thời gian cụ thể (ví dụ: '19h-21h', 'từ 15h đến 17h')
3. Trả lời MỘT LẦN duy nhất với thông tin đầy đủ

TUYỆT ĐỐI KHÔNG được gọi nhiều function cho cùng 1 câu hỏi!

Xử lý các tình huống đặc biệt:
- Khi người dùng hỏi 'hôm nay' hoặc 'tối nay' - sử dụng ngày hiện tại
- Khi người dùng hỏi 'ngày mai' hoặc 'mai' - sử dụng ngày tiếp theo
- Với giờ, chuyển đổi 'sáng' (6h), 'trưa' (11h), 'chiều' (14h), 'tối' (18h)
- Nếu không có thông tin giờ cụ thể, ưu tiên sử dụng get_available_time_slots

Ví dụ câu trả lời:
- Cho get_available_time_slots: '✅ Tình trạng sân trống tối nay:\n🏸 Sân 1: 15:00-19:00, 20:00-22:00\n🏸 Sân 2: 17:00-22:00'
- Cho check_court_availability: '✅ Khung giờ 15:00-17:00 ngày 20/09 hiện còn trống sân S1, S2 và S3.'

Hãy trả lời bằng tiếng Việt, ngắn gọn và thân thiện.";
        
        $messages = [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $user_message]
        ];
        
        $functions = [
            [
                'name' => 'check_court_availability',
                'description' => 'CHỈ SỬ DỤNG khi khách hàng có thời gian cụ thể rõ ràng như "19h-21h", "từ 15h đến 17h". Kiểm tra sân trống trong khung giờ cụ thể.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => [
                            'type' => 'string',
                            'description' => 'Ngày cần kiểm tra theo định dạng YYYY-MM-DD.'
                        ],
                        'court_name' => [
                            'type' => 'string',
                            'description' => 'Tên sân cụ thể cần kiểm tra (tuỳ chọn).'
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
            ],
            [
                'name' => 'get_available_time_slots',
                'description' => 'SỬ DỤNG khi khách hàng hỏi chung chung như "tối nay có sân không", "hôm nay còn sân trống không" mà KHÔNG chỉ định thời gian cụ thể. Trả về TẤT CẢ khung giờ trống của từng sân.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => [
                            'type' => 'string',
                            'description' => 'Ngày cần kiểm tra theo định dạng YYYY-MM-DD.'
                        ],
                        'from_time' => [
                            'type' => 'string',
                            'description' => 'Thời gian bắt đầu kiểm tra (tuỳ chọn). Nếu hỏi "tối" thì dùng 18:00:00, "sáng" thì 06:00:00.'
                        ]
                    ],
                    'required' => ['date']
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
        
        // Debug log
        error_log("Function called: " . $function_name . " with args: " . json_encode($function_args));
        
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
            
        } elseif ($function_name === 'get_available_time_slots') {
            // Gọi function lấy tất cả khung giờ trống
            $time_slots_data = getAvailableTimeSlots(
                $function_args['date'],
                isset($function_args['from_time']) ? $function_args['from_time'] : null
            );
            
            // Debug log
            error_log("Time slots result: " . json_encode($time_slots_data, JSON_UNESCAPED_UNICODE));
            
            // Gửi kết quả function về AI để tạo câu trả lời
            $messages[] = $result['choices'][0]['message'];
            $messages[] = [
                'role' => 'function',
                'name' => $function_name,
                'content' => json_encode($time_slots_data, JSON_UNESCAPED_UNICODE)
            ];
        }
        
        // Xử lý response cuối cùng cho cả hai function
        $final_data = [
            'model' => OPENAI_MODEL,
            'messages' => $messages,
            'temperature' => OPENAI_TEMPERATURE,
            'max_tokens' => 500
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
        $ai_response = $final_result['choices'][0]['message']['content'] ?? 'Xin lỗi, tôi không thể xử lý yêu cầu này.';
        
        // Debug log
        error_log("Final AI response: " . $ai_response);
        
        return $ai_response;
    }
    
    return $result['choices'][0]['message']['content'] ?? 'Xin lỗi, tôi không hiểu yêu cầu của bạn.';
    
    } catch (Exception $e) {
        // Nếu có lỗi, sử dụng database-only mode
        error_log("OpenAI API Exception: " . $e->getMessage());
        return useDirectDatabaseQuery($user_message);
    }
}

function useDirectDatabaseQuery($user_message) {
    // Kiểm tra các câu chào hỏi thông thường
    $message_lower = strtolower(trim($user_message));
    $greetings = ['hi', 'hello', 'xin chào', 'chào', 'hey', 'chào bạn', 'hello bot'];
    
    if (in_array($message_lower, $greetings) || strlen($message_lower) <= 3) {
        return "👋 Xin chào! Tôi là AI assistant của hệ thống đặt sân cầu lông HP Badminton. Tôi có thể giúp bạn:\n\n• Kiểm tra sân trống theo ngày giờ\n• Tìm khung giờ phù hợp\n• Thông tin về giá sân\n\nHãy hỏi tôi như: \"Tối nay có sân trống không?\" hoặc \"Sân 1 ngày mai 19h có trống không?\"";
    }
    
    // Kiểm tra xem có phải câu hỏi về sân không
    $court_keywords = ['sân', 'san', 'court', 'đặt', 'dat', 'trống', 'trong', 'available', 'khung giờ', 'khung gio', 'thời gian', 'thoi gian', 'còn', 'con', 'giờ', 'gio'];
    $is_court_question = false;
    
    foreach ($court_keywords as $keyword) {
        if (strpos($message_lower, $keyword) !== false) {
            $is_court_question = true;
            break;
        }
    }
    
    if (!$is_court_question) {
        return "Tôi có thể giúp bạn kiểm tra sân trống và thông tin đặt sân. Hãy hỏi như: \"Tối nay có sân trống không?\" hoặc \"Sân 1 ngày mai 19h có trống không?\"";
    }
    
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
    
    // Nếu không có thời gian cụ thể, hiển thị tất cả khung giờ trống
    if (empty($start_time) && empty($end_time)) {
        // Xác định thời gian bắt đầu dựa trên từ khóa hoặc giờ hiện tại
        $from_time = null;
        if (strpos(strtolower($user_message), 'sáng') !== false) {
            $from_time = '06:00:00';
        } elseif (strpos(strtolower($user_message), 'trưa') !== false) {
            $from_time = '11:00:00';
        } elseif (strpos(strtolower($user_message), 'chiều') !== false) {
            $from_time = '14:00:00';
        } elseif (strpos(strtolower($user_message), 'tối') !== false) {
            $from_time = '18:00:00';
        } else {
            // Mặc định từ giờ hiện tại
            $from_time = date('H:i:s');
        }
        
        // Sử dụng function mới để lấy tất cả khung giờ trống
        $time_slots_data = getAvailableTimeSlots($date, $from_time);
        
        if ($time_slots_data['status'] === 'error') {
            return "Xin lỗi, có lỗi khi kiểm tra thông tin sân: " . $time_slots_data['message'];
        }
        
        $courts_availability = $time_slots_data['courts_availability'];
        $date_formatted = date('d/m/Y', strtotime($time_slots_data['date']));
        $from_time_formatted = date('H:i', strtotime($time_slots_data['from_time']));
        
        if (empty($courts_availability)) {
            return "❌ Rất tiếc, từ {$from_time_formatted} đến 22:00 ngày {$date_formatted} tất cả sân đều đã được đặt.";
        } else {
            $response = "✅ Tình trạng sân trống từ {$from_time_formatted} đến 22:00 ngày {$date_formatted}:\n\n";
            
            foreach ($courts_availability as $court) {
                $response .= "🏸 **{$court['court_name']}**: ";
                $slot_strings = [];
                
                foreach ($court['available_slots'] as $slot) {
                    $start_formatted = date('H:i', strtotime($slot['start']));
                    $end_formatted = date('H:i', strtotime($slot['end']));
                    $slot_strings[] = "{$start_formatted}-{$end_formatted}";
                }
                
                $response .= implode(', ', $slot_strings) . "\n";
            }
            
            return $response;
        }
    }
    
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