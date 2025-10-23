# Hướng dẫn sử dụng AI Chat cho Website Badminton

## 🤖 Tính năng AI Chat

Website badminton của bạn đã được tích hợp AI Assistant để hỗ trợ khách hàng kiểm tra sân trống một cách thông minh.

## 📋 Cách hoạt động

### 1. **Function Calling với OpenAI**
- AI sử dụng OpenAI GPT để hiểu câu hỏi tiếng Việt của khách hàng
- Tự động phân tích và trích xuất thông tin ngày giờ
- Gọi API internal để kiểm tra database
- Trả lời bằng ngôn ngữ tự nhiên

### 2. **Ví dụ tương tác**

**Khách hàng hỏi:**
> "Khung giờ 15:00 đến 17:00 ngày 20/09 hiện còn trống không?"

**AI trả lời:**
> "✅ Khung giờ 15:00-17:00 ngày 20/09 hiện còn trống sân S1 và S3."

**Khách hàng hỏi:**
> "Tối nay còn sân trống không?"

**AI trả lời (Tính năng mới):**
> "✅ Tình trạng sân trống từ 18:00 đến 22:00 ngày 01/10:
> 🏸 **Sân 1**: 18:00-20:00, 21:00-22:00
> 🏸 **Sân 2**: 19:00-22:00  
> 🏸 **Sân 4**: 18:00-22:00"

## ⚙️ Cài đặt

### 1. **Cấu hình API Key**
Chỉnh sửa file `config/ai_config.php`:

```php
define('OPENAI_API_KEY', 'sk-your-actual-openai-api-key-here');
```

### 2. **Các file đã tạo:**

```
api/
├── ai_chat.php          # Xử lý chat với OpenAI
└── check_available_courts.php  # API kiểm tra sân trống

assets/
├── css/chat.css         # Giao diện chat widget
└── js/chat.js          # Logic frontend chat

config/
└── ai_config.php        # Cấu hình API keys và settings
```

### 3. **Tích hợp tự động**
- Chat widget đã được thêm vào `includes/footer.php`
- Hiển thị trên tất cả trang của website
- Responsive design cho mobile và desktop

## 🎨 Giao diện Chat Widget

### **Đặc điểm:**
- **Floating button**: Nút chat tròn ở góc phải dưới
- **Modern design**: Gradient background, smooth animations
- **Responsive**: Tự động điều chỉnh cho mobile
- **Dark mode**: Hỗ trợ chế độ tối
- **Typing indicator**: Hiển thị khi AI đang xử lý

### **Quick Questions:**
- "🏸 Hôm nay có sân trống không?"
- "⏰ Sân 1 tối nay 19h-21h có trống không?" 
- "🌙 Tối nay còn sân trống không?"
- "📅 Ngày mai có sân trống không?"
- "☀️ Chiều nay còn sân không?"

## 🔧 Cấu hình nâng cao

### **Trong `config/ai_config.php`:**

```php
// Model settings
define('OPENAI_MODEL', 'gpt-3.5-turbo');     // Có thể đổi thành gpt-4
define('OPENAI_MAX_TOKENS', 500);            // Giới hạn độ dài phản hồi
define('OPENAI_TEMPERATURE', 0.7);           // Độ sáng tạo (0-1)

// Chat settings
define('CHAT_SETTINGS', [
    'max_message_length' => 500,             // Giới hạn tin nhắn
    'welcome_message' => 'Tin nhắn chào',    // Tùy chỉnh lời chào
    'error_message' => 'Tin nhắn lỗi'       // Tùy chỉnh thông báo lỗi
]);
```

## 📊 API Endpoints

### 1. **AI Chat API**
```
POST /api/ai_chat.php

Request:
{
    "message": "Khung giờ 15:00 đến 17:00 ngày 20/09 còn trống không?"
}

Response:
{
    "success": true,
    "response": "Khung giờ 15:00 đến 17:00 ngày 20/09 hiện còn trống sân S1 và S3."
}
```

### 2. **Check Courts API**
```
POST /api/check_available_courts.php

Request:
{
    "date": "2025-09-20",
    "start_time": "15:00:00",
    "end_time": "17:00:00"
}

Response:
{
    "success": true,
    "available_courts": [
        {"court_id": 1, "court_name": "S1"},
        {"court_id": 3, "court_name": "S3"}
    ],
    "available_count": 2
}
```

## 🚀 Tính năng nổi bật

### **1. Xử lý ngôn ngữ tự nhiên**
- Hiểu tiếng Việt: "tối nay", "ngày mai", "chiều nay"
- Xử lý nhiều format ngày: "20/09", "20-09-2025", "ngày 20 tháng 9"
- Xử lý giờ: "15h", "15:00", "3 giờ chiều"

### **2. Context-aware responses**
- Trả lời phù hợp với ngữ cảnh đặt sân
- Gợi ý thời gian thay thế khi hết sân
- Thông tin chi tiết về từng sân

### **3. Error handling**
- Xử lý lỗi API gracefully
- Fallback messages thân thiện
- Validation input đầy đủ

## 🔒 Bảo mật

- API key được bảo vệ trong config file
- Validation input để tránh injection
- Rate limiting có thể thêm sau
- CORS được cấu hình đúng

## 📱 Mobile Optimization

- Chat widget responsive trên mọi thiết bị
- Touch-friendly interface
- Keyboard auto-resize
- Proper viewport handling

## 🎯 Kết quả

Khách hàng có thể:
1. **Hỏi trực tiếp**: "Sân nào còn trống?"
2. **Nhận thông tin**: Danh sách sân, thời gian
3. **Đặt sân ngay**: Link đến trang booking
4. **Trải nghiệm mượt**: Chat interface chuyên nghiệp

---

**Lưu ý**: Nhớ thay API key thực của OpenAI vào file `config/ai_config.php` để tính năng hoạt động!