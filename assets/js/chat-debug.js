// Debug version - Simple Chat Widget
console.log('Chat script loading...');

document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, creating chat widget...');
    
    // Tạo HTML cho chat widget
    const chatHTML = `
        <div id="aiChatWidget" style="position: fixed; bottom: 20px; right: 20px; z-index: 9999;">
            <button id="chatToggle" style="
                width: 60px; 
                height: 60px; 
                border-radius: 50%; 
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                border: none; 
                color: white; 
                font-size: 24px; 
                cursor: pointer;
                box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            ">🤖</button>
            
            <div id="chatWindow" style="
                position: absolute;
                bottom: 70px;
                right: 0;
                width: 350px;
                height: 450px;
                background: white;
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                display: none;
                flex-direction: column;
                overflow: hidden;
            ">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px;">
                    <h4 style="margin: 0;">🤖 AI Assistant</h4>
                    <small>Hỗ trợ kiểm tra sân trống</small>
                </div>
                
                <div id="chatMessages" style="
                    flex: 1; 
                    padding: 15px; 
                    overflow-y: auto; 
                    background: #f8f9fa;
                    display: flex;
                    flex-direction: column;
                    gap: 10px;
                ">
                    <div style="text-align: center; color: #666; margin-bottom: 15px; padding: 10px; background: white; border-radius: 10px; border: 1px dashed #ddd;">
                        👋 Xin chào! Tôi đang kết nối với database thực.<br>
                        <small style="color: #888;">Thử hỏi: "Tối nay còn sân trống không?" hoặc "15h đến 17h mai có sân không?"</small>
                    </div>
                </div>
                
                <div style="padding: 15px; border-top: 1px solid #eee;">
                    <div style="display: flex; gap: 10px;">
                        <input type="text" id="chatInput" placeholder="Hỏi về sân trống..." style="
                            flex: 1; 
                            padding: 10px; 
                            border: 1px solid #ddd; 
                            border-radius: 20px; 
                            outline: none;
                        ">
                        <button id="chatSend" style="
                            width: 40px; 
                            height: 40px; 
                            border-radius: 50%; 
                            background: #667eea; 
                            border: none; 
                            color: white; 
                            cursor: pointer;
                        ">📤</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Thêm vào body
    document.body.insertAdjacentHTML('beforeend', chatHTML);
    console.log('Chat widget HTML added');
    
    // Lấy elements
    const toggleBtn = document.getElementById('chatToggle');
    const chatWindow = document.getElementById('chatWindow');
    const sendBtn = document.getElementById('chatSend');
    const chatInput = document.getElementById('chatInput');
    const messagesDiv = document.getElementById('chatMessages');
    
    console.log('Elements found:', {toggleBtn, chatWindow, sendBtn, chatInput, messagesDiv});
    
    // Toggle chat
    toggleBtn.addEventListener('click', function() {
        console.log('Toggle clicked');
        if (chatWindow.style.display === 'none' || !chatWindow.style.display) {
            chatWindow.style.display = 'flex';
            console.log('Chat opened');
        } else {
            chatWindow.style.display = 'none';
            console.log('Chat closed');
        }
    });
    
    // Send message
    function sendMessage() {
        const message = chatInput.value.trim();
        if (!message) return;
        
        console.log('Sending message:', message);
        
        // Add user message
        const userMsg = document.createElement('div');
        userMsg.style.cssText = `
            background: #667eea; 
            color: white; 
            padding: 10px 15px; 
            border-radius: 18px; 
            margin: 5px 0; 
            align-self: flex-end; 
            max-width: 85%;
            margin-left: auto;
            word-wrap: break-word;
            line-height: 1.4;
        `;
        userMsg.textContent = message;
        messagesDiv.appendChild(userMsg);
        
        chatInput.value = '';
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
        
        // Call AI API with Database
        fetch('api/ai_chat_database.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({message: message})
        })
        .then(response => response.json())
        .then(data => {
            console.log('AI response:', data);
            
            const botMsg = document.createElement('div');
            botMsg.style.cssText = `
                background: white; 
                color: #333; 
                padding: 10px 15px; 
                border-radius: 18px; 
                margin: 5px 0; 
                border: 1px solid #e0e0e0;
                max-width: 85%;
                align-self: flex-start;
                word-wrap: break-word;
                line-height: 1.4;
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            `;
            botMsg.textContent = data.success ? data.message : 'Lỗi: ' + (data.error || 'Không thể kết nối');
            messagesDiv.appendChild(botMsg);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        })
        .catch(error => {
            console.error('Error:', error);
            const errorMsg = document.createElement('div');
            errorMsg.style.cssText = `
                background: #f8d7da; 
                color: #721c24; 
                padding: 10px 15px; 
                border-radius: 18px; 
                margin: 5px 0;
                max-width: 85%;
                align-self: flex-start;
                word-wrap: break-word;
                line-height: 1.4;
                border: 1px solid #f5c6cb;
            `;
            errorMsg.textContent = 'Lỗi kết nối: ' + error.message;
            messagesDiv.appendChild(errorMsg);
        });
    }
    
    sendBtn.addEventListener('click', sendMessage);
    
    chatInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });
    
    console.log('Chat widget initialized successfully!');
});

console.log('Chat script loaded');