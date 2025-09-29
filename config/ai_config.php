<?php
/**
 * Cấu hình API cho AI Chat
 */

// OpenAI API Configuration
define('OPENAI_API_KEY', '');
define('OPENAI_API_URL', 'https://api.openai.com/v1/chat/completions');

// Model settings
define('OPENAI_MODEL', 'gpt-4o-mini');
define('OPENAI_MAX_TOKENS', 500);
define('OPENAI_TEMPERATURE', 0.7);

// API Endpoints
define('API_BASE_URL', 'http://localhost/HP_badminton/api/');
define('CHECK_COURTS_ENDPOINT', API_BASE_URL . 'check_available_courts.php');

// Error messages
define('ERROR_MESSAGES', [
    'api_key_missing' => 'Thiếu API key của OpenAI',
    'invalid_request' => 'Yêu cầu không hợp lệ',
    'api_error' => 'Lỗi kết nối API',
    'unknown_error' => 'Lỗi không xác định'
]);

// Chat settings
define('CHAT_SETTINGS', [
    'welcome_message' => '👋 Xin chào! Tôi có thể giúp bạn kiểm tra sân trống.',
    'typing_message' => 'AI đang suy nghĩ',
    'error_message' => 'Xin lỗi, tôi đang gặp sự cố. Vui lòng thử lại sau.',
    'max_message_length' => 500
]);
?>