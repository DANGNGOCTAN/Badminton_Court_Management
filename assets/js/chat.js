class AIChat {
    constructor() {
        this.isOpen = false;
        this.isTyping = false;
        this.init();
    }

    init() {
        this.createChatWidget();
        this.bindEvents();
        this.showWelcomeMessage();
        this.initBackToTopButton();
    }

    createChatWidget() {
        const widget = document.createElement('div');
        widget.className = 'ai-chat-widget';
        widget.innerHTML = `
            <div class="chat-window" id="chatWindow">
                <div class="chat-header">
                    <div class="chat-avatar">🤖</div>
                    <div class="chat-info">
                        <h3>AI Assistant</h3>
                        <p>Hỗ trợ kiểm tra sân trống</p>
                    </div>
                </div>
                <div class="chat-messages" id="chatMessages">
                    <!-- Messages will be added here -->
                </div>
                <div class="chat-input-container">
                    <textarea 
                        class="chat-input" 
                        id="chatInput" 
                        placeholder="Hỏi về khung giờ sân trống..."
                        rows="1"
                    ></textarea>
                    <button class="chat-send-btn" id="chatSendBtn">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Social Media Icons -->
            <div class="social-icons-container">
                <div class="social-icon messenger-icon">
                    <a href="https://m.me/HPBadmintonCourt" target="_blank" title="Chat Messenger">
                        <div class="icon-circle messenger-bg">
                            <i class="fab fa-facebook-messenger"></i>
                        </div>
                    </a>
                </div>
                <div class="social-icon zalo-icon">
                    <a href="https://zalo.me/0376760356" target="_blank" title="Chat Zalo">
                        <div class="icon-circle zalo-bg">
                            <span class="zalo-z">Z</span>
                        </div>
                    </a>
                </div>
            </div>
            
            <button class="chat-toggle-btn" id="chatToggleBtn">
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <path d="M20 2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h4l4 4 4-4h4c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z"/>
                </svg>
                <svg viewBox="0 0 24 24" fill="currentColor" style="display: none;">
                    <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
                </svg>
            </button>
        `;

        document.body.appendChild(widget);
    }

    bindEvents() {
        const toggleBtn = document.getElementById('chatToggleBtn');
        const sendBtn = document.getElementById('chatSendBtn');
        const input = document.getElementById('chatInput');

        toggleBtn.addEventListener('click', () => this.toggleChat());
        sendBtn.addEventListener('click', () => this.sendMessage());
        
        input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.sendMessage();
            }
        });

        input.addEventListener('input', () => this.autoResize());
    }

    toggleChat() {
        const chatWindow = document.getElementById('chatWindow');
        const toggleBtn = document.getElementById('chatToggleBtn');
        
        this.isOpen = !this.isOpen;
        
        if (this.isOpen) {
            chatWindow.classList.add('active');
            toggleBtn.classList.add('active');
            toggleBtn.querySelectorAll('svg')[0].style.display = 'none';
            toggleBtn.querySelectorAll('svg')[1].style.display = 'block';
            document.getElementById('chatInput').focus();
        } else {
            chatWindow.classList.remove('active');
            toggleBtn.classList.remove('active');
            toggleBtn.querySelectorAll('svg')[0].style.display = 'block';
            toggleBtn.querySelectorAll('svg')[1].style.display = 'none';
        }
    }

    showWelcomeMessage() {
        const messagesContainer = document.getElementById('chatMessages');
        const welcomeDiv = document.createElement('div');
        welcomeDiv.innerHTML = `
            <div class="welcome-message">
                👋 Xin chào! Tôi có thể giúp bạn kiểm tra sân trống.
            </div>
            <div class="quick-questions">
                <div class="quick-question" onclick="aiChat.sendQuickQuestion('Hôm nay có sân trống không?')">
                    🏸 Hôm nay có sân trống không?
                </div>
                <div class="quick-question" onclick="aiChat.sendQuickQuestion('Sân 1 tối nay 19h-21h có trống không?')">
                    ⏰ Sân 1 tối nay 19h-21h có trống không?
                </div>
                <div class="quick-question" onclick="aiChat.sendQuickQuestion('Tối nay còn sân trống không?')">
                    🌙 Tối nay còn sân trống không?
                </div>
                <div class="quick-question" onclick="aiChat.sendQuickQuestion('Ngày mai có sân trống không?')">
                    📅 Ngày mai có sân trống không?
                </div>
                <div class="quick-question" onclick="aiChat.sendQuickQuestion('Chiều nay còn sân không?')">
                    ☀️ Chiều nay còn sân không?
                </div>
            </div>
        `;
        messagesContainer.appendChild(welcomeDiv);
    }

    sendQuickQuestion(question) {
        document.getElementById('chatInput').value = question;
        this.sendMessage();
    }

    autoResize() {
        const input = document.getElementById('chatInput');
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 100) + 'px';
    }

    async sendMessage() {
        const input = document.getElementById('chatInput');
        const message = input.value.trim();
        
        if (!message || this.isTyping) return;
        
        // Add user message
        this.addMessage(message, 'user');
        input.value = '';
        input.style.height = 'auto';
        
        // Show typing indicator
        this.showTyping();
        
        // Sử dụng API AI để phân tích câu hỏi và truy vấn database
        try {
            const response = await this.callAI(message);
            this.hideTyping();
            this.addMessage(response, 'bot');
        } catch (error) {
            console.error("Error calling AI API:", error);
            
            // Fallback to simple database API if AI API fails
            try {
                const fallback = await this.callDatabase(message);
                this.hideTyping();
                this.addMessage(fallback, 'bot');
            } catch (dbError) {
                console.error("Fallback error:", dbError);
                this.hideTyping();
                this.addMessage('Xin lỗi, tôi đang gặp sự cố kết nối. Vui lòng thử lại sau.', 'bot');
            }
        }
    }

    addMessage(text, sender) {
        const messagesContainer = document.getElementById('chatMessages');
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${sender}`;
        messageDiv.textContent = text;
        messagesContainer.appendChild(messageDiv);
        
        // Scroll to bottom
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    showTyping() {
        this.isTyping = true;
        const messagesContainer = document.getElementById('chatMessages');
        const typingDiv = document.createElement('div');
        typingDiv.className = 'message bot typing';
        typingDiv.id = 'typingIndicator';
        typingDiv.innerHTML = `
            <span>AI đang suy nghĩ</span>
            <div class="typing-indicator">
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
            </div>
        `;
        messagesContainer.appendChild(typingDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
        
        // Disable send button
        document.getElementById('chatSendBtn').disabled = true;
    }

    hideTyping() {
        this.isTyping = false;
        const typingIndicator = document.getElementById('typingIndicator');
        if (typingIndicator) {
            typingIndicator.remove();
        }
        
        // Enable send button
        document.getElementById('chatSendBtn').disabled = false;
    }

    async callAI(message) {
        try {
            const response = await fetch('api/ai_chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message: message })
            });

            // Kiểm tra HTTP status trước khi parse JSON
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();
            
            if (!data.error) {
                return data.response || data.message;
            } else {
                throw new Error(data.error || 'Lỗi không xác định');
            }
        } catch (error) {
            console.error("AI API error:", error);
            throw error;
        }
    }

    async callDatabase(message) {
        try {
            // Gọi API mới để kiểm tra sân trống từ database thực tế
            const response = await fetch('api/court_check.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message: message })
            });

            // Kiểm tra HTTP status trước khi parse JSON
            if (!response.ok) {
                throw new Error(`Lỗi HTTP ${response.status}: ${response.statusText}`);
            }

            try {
                const data = await response.json();
                if (data.success) {
                    // api trả về message
                    return data.message;
                } else if (data.error) {
                    throw new Error(data.error);
                } else {
                    throw new Error('Không nhận được phản hồi hợp lệ từ server');
                }
            } catch (jsonError) {
                console.error('JSON parse error:', jsonError);
                throw new Error('Lỗi xử lý dữ liệu từ server: ' + jsonError.message);
            }
        } catch (error) {
            console.error("Database API error:", error);
            throw error;
        }
    }

    initBackToTopButton() {
        console.log('Initializing back to top button...');
        
        // Create back to top button element
        const backToTopBtn = document.createElement('button');
        backToTopBtn.className = 'back-to-top';
        backToTopBtn.id = 'backToTopBtn';
        backToTopBtn.title = 'Lên đầu trang';
        backToTopBtn.innerHTML = '<i class="fas fa-chevron-up"></i>';
        
        // Add button to body (outside of chat widget)
        document.body.appendChild(backToTopBtn);
        
        console.log('Back to top button created and added to body');
        
        // Show/hide button based on scroll position
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) { // Show after scrolling 300px
                backToTopBtn.classList.add('show');
                console.log('Showing back to top button');
            } else {
                backToTopBtn.classList.remove('show');
                console.log('Hiding back to top button');
            }
        });
        
        // Smooth scroll to top function
        function scrollToTop() {
            console.log('Scroll to top clicked!');
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
        
        // Add click event
        backToTopBtn.addEventListener('click', scrollToTop);
        
        console.log('Back to top button initialized successfully');
    }
}

// Khởi tạo chat widget khi trang web load
document.addEventListener('DOMContentLoaded', () => {
    window.aiChat = new AIChat();
});

// Thêm một số utility functions
function formatDateTime(dateStr, timeStr) {
    try {
        const date = new Date(dateStr + ' ' + timeStr);
        return date.toLocaleString('vi-VN', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    } catch (e) {
        return dateStr + ' ' + timeStr;
    }
}

function formatCourtList(courts) {
    if (!courts || courts.length === 0) return 'không có sân trống';
    
    if (courts.length === 1) return courts[0].court_name;
    
    if (courts.length === 2) {
        return courts[0].court_name + ' và ' + courts[1].court_name;
    }
    
    const lastCourt = courts.pop();
    return courts.map(c => c.court_name).join(', ') + ' và ' + lastCourt.court_name;
}