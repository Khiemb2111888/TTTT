<?php
session_start();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Chatbox</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f7f7f7;
        }

        #chatbox {
            display: flex;
            flex-direction: column;
            height: 500px;
            overflow: hidden;
        }

        #chat-tabs {
            display: flex;
            border-bottom: 1px solid #ccc;
        }

        .tab {
            flex: 1;
            text-align: center;
            padding: 10px;
            cursor: pointer;
            background: #f1f1f1;
        }

        .tab.active {
            background: white;
            border-bottom: 2px solid #0b93f6;
            font-weight: bold;
        }

        .chat-content {
            flex: 1;
            display: none;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-content.active {
            display: flex;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
            display: flex;
            flex-direction: column-reverse;
            min-height: 0;
        }

        .chat-messages::-webkit-scrollbar {
            display: none;
        }

        .msg {
            margin: 5px 0;
            padding: 8px 12px;
            border-radius: 12px;
            max-width: 80%;
            word-break: break-word;
        }

        .user {
            background: #DCF8C6;
            align-self: flex-end;
        }

        .bot {
            background: #eee;
            align-self: flex-start;
        }

        .chat-input {
            display: flex;
            gap: 10px;
            padding: 10px;
            border-top: 1px solid #ccc;
            background: #fff;
            margin-bottom: 7px;
        }

        .chat-input input[type="text"] {
            flex: 1;
            padding: 10px 12px;
            border-radius: 20px;
            border: 1px solid #ccc;
        }

        .chat-input button {
            background: #0b93f6;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 20px;
            cursor: pointer;
        }

        .chat-input label {
            cursor: pointer;
            color: #555;
            font-size: 20px;
        }

        .chat-input input[type="file"] {
            display: none;
        }

        .chat-preview {
            padding: 10px;
            background: #f9f9f9;
        }

        .time-label {
            text-align: center;
            color: #999;
            font-size: 13px;
            margin: 10px auto;
        }

        .msg-status {
            font-size: 11px;
            text-align: right;
            margin-top: 2px;
            opacity: 0.6;
        }

        .msg-status.seen {
            color: #0084ff;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div id="chatbox">
        <div id="chat-tabs">
            <div class="tab active" data-target="ai">🤖 Tư vấn nhanh</div>
            <div class="tab" data-target="shop">💬 Liên hệ Shop</div>
        </div>

        <div id="ai" class="chat-content active">
            <div class="chat-messages" id="ai-messages"></div>
            <div class="chat-preview" id="ai-preview"></div>
            <div class="chat-input">
                <label for="file-upload-ai">📷</label>
                <input type="file" id="file-upload-ai" accept="image/*" onchange="previewImage('ai')">
                <input type="text" id="ai-input" placeholder="Nhập nội dung..." onkeydown="if(event.key==='Enter') sendMessage('ai')">
                <button onclick="sendMessage('ai')">➤</button>
            </div>
        </div>

        <div id="shop" class="chat-content">
            <div class="chat-messages" id="shop-messages" data-current-user-id="<?= $_SESSION['user_id'] ?? 'guest' ?>"></div>
            <div class="chat-preview" id="shop-preview"></div>
            <div class="chat-input">
                <label for="file-upload-shop">📷</label>
                <input type="file" id="file-upload-shop" accept="image/*" onchange="previewImage('shop')">
                <input type="text" id="shop-input" placeholder="Nhập nội dung..." onkeydown="if(event.key==='Enter') sendMessage('shop')">
                <button onclick="sendMessage('shop')">➤</button>
                <div id="shop-new-msg-alert" style="display:none; cursor:pointer; text-align:center; padding:8px; background:#f1c40f; font-weight:bold;">
                    🔔 Có tin nhắn mới, nhấn để xem
                </div>


            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", () => {

            const socket = new WebSocket("ws://localhost:8080");

            const USER_ID = <?= json_encode($_SESSION['user_id'] ?? '') ?>;
            socket.onopen = () => {
                console.log("✅ WebSocket connected");
                socket.send(JSON.stringify({
                    type: "identify",
                    user_id: USER_ID,
                    role: "user"
                }));
            };
            let pendingImageData = {
                ai: null,
                shop: null
            };

            const hasMoreMessages = {
                ai: true,
                shop: true
            };

            function scrollToBottom(type) {
                const box = document.getElementById(`${type}-messages`);
                box.scrollTop = 0; // với column-reverse, scrollBottom là scrollTop = 0
            }

            function formatTimeLabel(datetimeStr) {
                const msgDate = new Date(datetimeStr);
                const now = new Date();
                const isToday = msgDate.toDateString() === now.toDateString();
                const h = msgDate.getHours().toString().padStart(2, '0');
                const m = msgDate.getMinutes().toString().padStart(2, '0');
                if (isToday) return `${h}:${m}`;
                const d = msgDate.getDate().toString().padStart(2, '0');
                const mo = (msgDate.getMonth() + 1).toString().padStart(2, '0');
                const y = msgDate.getFullYear();
                return `${d}/${mo}/${y} ${h}:${m}`;
            }

            window.previewImage = function(type) {
                const input = document.getElementById(`file-upload-${type}`);
                const file = input.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = e => {
                    pendingImageData[type] = {
                        file,
                        url: e.target.result
                    };
                    document.getElementById(`${type}-preview`).innerHTML =
                        `<img src="${e.target.result}" style="max-width:150px; border-radius:8px;" />
                 <button onclick="removePreview('${type}')">Hủy ảnh</button>`;
                };
                reader.readAsDataURL(file);
            };

            window.removePreview = function(type) {
                pendingImageData[type] = null;
                document.getElementById(`${type}-preview`).innerHTML = '';
                document.getElementById(`file-upload-${type}`).value = '';
            };

            window.sendMessage = async function(type) {
                const input = document.getElementById(`${type}-input`);
                const text = input.value.trim();
                const chat = document.getElementById(`${type}-messages`);
                const imageData = pendingImageData[type];

                if (!text && !imageData) return;

                const msgDiv = document.createElement("div");
                msgDiv.className = "msg user";

                if (imageData) {
                    const img = document.createElement("img");
                    img.src = imageData.url;
                    img.style = "max-width:100%; border-radius:10px;";
                    msgDiv.appendChild(img);
                }

                if (text) {
                    const txt = document.createElement("div");
                    txt.textContent = text;
                    msgDiv.appendChild(txt);
                }

                const status = document.createElement("div");
                status.className = "msg-status";
                status.textContent = "Đã gửi";
                msgDiv.appendChild(status);

                input.value = '';
                removePreview(type);

                // Gửi lên PHP server để lưu DB
                const formData = new FormData();
                formData.append("type", type);
                formData.append("message", text);
                if (imageData) formData.append("image", imageData.file);

                const endpoint = type === 'ai' ? "chatbot.php" : "save_chat_shop.php";
                const res = await fetch(endpoint, {
                    method: "POST",
                    body: formData
                });

                const data = await res.json();
                if (data && data.id && data.created_at) {
                    msgDiv.setAttribute("data-id", data.id);
                    msgDiv.setAttribute("data-created-at", data.created_at);

                    const lastMsg = chat.querySelector('.msg[data-created-at]');
                    let shouldShowTime = true;

                    if (lastMsg) {
                        const lastTime = new Date(lastMsg.getAttribute('data-created-at')).getTime();
                        const newTime = new Date(data.created_at).getTime();
                        shouldShowTime = Math.abs(newTime - lastTime) >= 60000;
                    }

                    if (shouldShowTime) {
                        const timeDiv = document.createElement("div");
                        timeDiv.className = "time-label";
                        timeDiv.textContent = formatTimeLabel(data.created_at);
                        chat.prepend(timeDiv);
                    }

                    chat.prepend(msgDiv);

                    // ✅ Gửi tin nhắn qua WebSocket sau khi lưu thành công
                    if (typeof socket !== "undefined" && socket.readyState === WebSocket.OPEN) {
                        socket.send(JSON.stringify({
                            type: "new_message",
                            chat_type: type,
                            message: text,
                            image_path: data.image_path ?? null,
                            created_at: data.created_at,
                            sender: "user",
                            user_id: data.user_id ?? null, // Nếu có
                            id: data.id
                        }));
                    }
                }

                scrollToBottom(type);

                if (type === 'ai') {
                    // Hiển thị tin nhắn người dùng (đã được tạo sẵn ở trên)

                    // Hiển thị thời gian cho tin nhắn user
                    const timeDiv1 = document.createElement("div");
                    timeDiv1.className = "time-label";
                    timeDiv1.textContent = formatTimeLabel(data.created_at);
                    chat.prepend(timeDiv1);
                    chat.prepend(msgDiv);

                    // Hiển thị phản hồi AI
                    const botDiv = document.createElement("div");
                    botDiv.className = "msg bot";
                    botDiv.textContent = data.reply;
                    chat.prepend(botDiv);


                    scrollToBottom(type);
                }
            };


            // Load tin nhắn (ban đầu hoặc load cũ)
            async function loadMessages(type, beforeTime = null, appendBottom = false) {
                const container = document.getElementById(`${type}-messages`);
                const url = beforeTime ?
                    `get_chat_messages.php?type=${type}&before_time=${encodeURIComponent(beforeTime)}` :
                    `get_chat_messages.php?type=${type}`;

                const res = await fetch(url);
                const messages = await res.json();
                if (!Array.isArray(messages) || messages.length === 0) return;
                messages.sort((a, b) => {
                    const timeA = new Date(a.created_at).getTime();
                    const timeB = new Date(b.created_at).getTime();

                    if (timeA === timeB) {
                        if (a.sender === 'user' && b.sender !== 'user') return 1; // user sau
                        if (a.sender !== 'user' && b.sender === 'user') return -1; // ai trước
                        return 0;
                    }
                    return timeB - timeA; // mới đến cũ
                });


                const fragment = document.createDocumentFragment();
                let previousTime = null;
                let lastUserCreatedAt = '';
                let lastUserTime = 0;

                // Tìm tin nhắn cuối cùng của user để gắn trạng thái "Đã xem"
                messages.forEach(msg => {
                    if (msg.sender === 'user') {
                        const t = new Date(msg.created_at).getTime();
                        if (t > lastUserTime) {
                            lastUserTime = t;
                            lastUserCreatedAt = msg.created_at;
                        }
                    }
                });

                messages.forEach(msg => {
                    if (container.querySelector(`[data-id="${msg.id}"]`)) return;

                    const msgTime = new Date(msg.created_at).getTime();
                    let shouldAddTime = false;
                    if (!previousTime || Math.abs(msgTime - previousTime) >= 60000) {
                        shouldAddTime = true;
                        previousTime = msgTime;
                    }

                    const addMsgToFragment = (contentElement, suffix = '') => {
                        const div = document.createElement("div");
                        div.className = msg.sender === "user" ? "msg user" : "msg bot";
                        div.setAttribute("data-id", `${msg.id}${suffix}`);
                        div.setAttribute("data-created-at", msg.created_at);
                        div.appendChild(contentElement);

                        if (msg.sender === 'user' && msg.created_at === lastUserCreatedAt) {
                            const status = document.createElement("div");
                            status.className = "msg-status";
                            status.textContent = msg.status === 'seen' ? "Đã xem" : "Đã gửi";
                            div.appendChild(status);
                        }

                        if (appendBottom) {
                            fragment.insertBefore(div, fragment.firstChild);
                        } else {
                            fragment.appendChild(div);
                        }
                    };

                    if (msg.message) {
                        const text = document.createElement("div");
                        text.textContent = msg.message;
                        addMsgToFragment(text, '_text');
                    }
                    // Tách hình ảnh và tin nhắn
                    if (msg.image_path) {
                        const img = document.createElement("img");
                        img.src = '/lvtn/public/uploads/chat/' + msg.image_path;
                        img.style = "max-width:200px; border-radius:10px;";
                        addMsgToFragment(img, '_img');
                    }


                    if (shouldAddTime) {
                        const timeDiv = document.createElement("div");
                        timeDiv.className = "time-label";
                        timeDiv.textContent = formatTimeLabel(msg.created_at);
                        if (appendBottom) {
                            fragment.insertBefore(timeDiv, fragment.firstChild);
                        } else {
                            fragment.appendChild(timeDiv);
                        }
                    }
                });

                console.log("Loading messages for:", type);
                console.log("Received messages:", messages);

                if (appendBottom) {
                    const offset = container.scrollHeight - container.scrollTop;
                    container.prepend(fragment);
                    requestAnimationFrame(() => {
                        container.scrollTop = container.scrollHeight - offset;
                    });
                } else {
                    container.appendChild(fragment);
                }
            }


            function setupScrollLoad(type) {
                const container = document.getElementById(`${type}-messages`);
                container.addEventListener('scroll', function() {
                    if (container.scrollTop > 50) return;

                    const last = container.querySelector('.msg:last-child');
                    if (last) {
                        const time = last.getAttribute('data-created-at');
                        if (time) {
                            loadMessages(type, time, true);
                        }
                    }
                });
            }

            setupScrollLoad('ai');
            setupScrollLoad('shop');
            loadMessages("ai");
            loadMessages("shop");

            function handleIncomingMessage(msg, type = 'shop') {
                const container = document.getElementById(`${type}-messages`);
                if (container.querySelector(`[data-id="${msg.id}"]`)) return; // Đã có

                const div = document.createElement("div");
                div.className = msg.sender === "user" ? "msg user" : "msg bot";
                div.setAttribute("data-id", msg.id);
                div.setAttribute("data-created-at", msg.created_at);

                if (msg.image_path) {
                    const img = document.createElement("img");
                    img.src = '/lvtn/public/uploads/chat/' + msg.image_path;
                    img.style = "max-width:100%; border-radius:10px;";
                    div.appendChild(img);
                }

                if (msg.message) {
                    const text = document.createElement("div");
                    text.textContent = msg.message;
                    div.appendChild(text);
                }

                // Thêm mốc thời gian nếu cần (vì column-reverse nên so tin nhắn đầu tiên)
                const last = container.querySelector('.msg[data-created-at]');
                if (last) {
                    const lastTime = new Date(last.getAttribute('data-created-at')).getTime();
                    const newTime = new Date(msg.created_at).getTime();
                    if (Math.abs(newTime - lastTime) >= 60000) {
                        const timeDiv = document.createElement("div");
                        timeDiv.className = "time-label";
                        timeDiv.textContent = formatTimeLabel(msg.created_at);
                        container.prepend(timeDiv);
                    }
                }

                container.prepend(div); // ✅ Vì dùng column-reverse
                scrollToBottom(type);
            }



            socket.onmessage = function(event) {
                const data = JSON.parse(event.data);
                if (data.type === "new_message" && data.chat_type === "shop") {
                    const currentUserId = document.querySelector('#shop-messages')?.getAttribute('data-current-user-id');
                    if (data.user_id === currentUserId) {
                        const container = document.getElementById('shop-messages');
                        const isAtBottom = container.scrollTop <= 10;

                        handleIncomingMessage(data, 'shop');

                        if (!isAtBottom) {
                            const alert = document.getElementById('shop-new-msg-alert');
                            alert.style.display = 'block';
                            alert.onclick = function() {
                                scrollToBottom('shop');
                                alert.style.display = 'none';
                            };
                        }
                    }
                }
            };





            document.querySelectorAll('.tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.chat-content').forEach(c => c.classList.remove('active'));

                    tab.classList.add('active');
                    const target = tab.dataset.target;
                    document.getElementById(target).classList.add('active');

                    // Nếu chuyển sang tab shop thì đánh dấu đã xem
                    if (target === 'shop') {
                        fetch('/lvtn/public/mark_seen.php', {
                                method: 'POST'
                            })
                            .then(res => {
                                if (res.ok) {
                                    const alert = document.getElementById('shop-new-msg-alert');
                                    if (alert) alert.style.display = 'none';
                                }
                            });
                    }
                });
            });


            document.getElementById('shop-new-msg-alert')?.addEventListener('click', () => {
                scrollToBottom("shop"); // chỉ cần cuộn xuống
                document.getElementById('shop-new-msg-alert').style.display = "none";
            });


        });
    </script>

</body>

</html>