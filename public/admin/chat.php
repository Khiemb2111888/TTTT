<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\User;
use LVTN\ChatMessage;

$user = new User($PDO);
$chat = new ChatMessage($PDO);
$customers = $chat->getRecentChatUsers();
$userRole = $user->getUserById($_SESSION['user_id']);
$role = $userRole->role;
$selectedUserId = $_GET['user_id'] ?? $customers[0]['user_id'] ?? null;
if (!$selectedUserId) die('Không có người dùng nào');

$selectedUser = $user->getUserById($selectedUserId);
$chat->markMessagesAsSeenByShop($selectedUserId);
require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>
<style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        display: flex;
        height: 100vh;
        background: #f0f2f5;
    }

    .chat-container {
        display: flex;
        height: 100%;
        margin-left: 250px;
    }

    /* Sidebar */
    .chat-sidebar {
        width: 250px;
        min-width: 250px;
        max-width: 250px;
        background: #fff;
        border-right: 1px solid #ddd;
        overflow-y: auto;
    }

    .chat-sidebar .user {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px;
        border-bottom: 1px solid #eee;
        cursor: pointer;
    }

    .chat-sidebar .user .avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }

    .chat-sidebar .user .user-info {
        flex: 1;
        overflow: hidden;
        /* để ellipsis hoạt động */
    }

    .chat-sidebar .user .user-info strong,
    .chat-sidebar .user .user-info small {
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        /* cắt chữ dài thành ... */
        max-width: 100%;
    }

    .chat-sidebar .user:hover,
    .chat-sidebar .user.active {
        background: #e8f0ff;
    }

    /* Main Chat Area */
    .chat-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        width: 1036px;
    }

    .chat-header {
        padding: 16px;
        border-bottom: 1px solid #ddd;
        background: #fff;
        font-weight: bold;
        height: 65px;
        align-content: center;
    }

    .chat-messages {
        flex: 1;
        padding: 16px;
        overflow-y: auto;
        display: flex;
        flex-direction: column-reverse;
        background: #f9f9f9;
    }

    .msg {
        display: block;
        max-width: 50%;
        margin-bottom: 10px;
        padding: 10px;
        border-radius: 12px;
        line-height: 1.4;
        font-size: 14px;
        position: relative;

        /* xử lý chữ dài xuống hàng */
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .msg.user {
        background: #e0f3ff;
        align-self: flex-start;
    }

    .msg.shop {
        background: #c8f7c5;
        align-self: flex-end;
    }

    .msg-status {
        font-size: 11px;
        margin-top: 4px;
        color: #888;
    }

    .time-label {
        font-size: 12px;
        color: #777;
        text-align: center;
        margin: 10px 0;
    }

    /* Input area */
    .chat-input {
        padding: 10px;
        border-top: 1px solid #ddd;
        background: #fff;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .chat-input input[type="file"] {
        display: none;
    }

    .chat-input label {
        cursor: pointer;
        font-size: 20px;
    }

    .chat-input input[type="text"] {
        flex: 1;
        border: none;
        padding: 10px;
        border-radius: 20px;
        background: #f1f1f1;
        outline: none;
    }

    .chat-input button {
        background: #007bff;
        color: white;
        border: none;
        padding: 10px 14px;
        border-radius: 50%;
        cursor: pointer;
    }

    /* Preview image before sending */
    .chat-preview {
        margin-left: 16px;
        margin-top: 10px;
    }

    .chat-preview img {
        max-width: 150px;
        border-radius: 8px;
    }

    .chat-preview button {
        margin-top: 5px;
        background: red;
        color: #fff;
        border: none;
        padding: 4px 8px;
        border-radius: 4px;
        cursor: pointer;
    }

    /* New message indicator */
    .user.has-new-message {
        position: relative;
        font-weight: bold;
    }

    .user.has-new-message::after {
        content: '';
        position: absolute;
        top: 10px;
        right: 10px;
        width: 10px;
        height: 10px;
        background-color: red;
        border-radius: 50%;
    }
</style>
<div class="chat-container">
    <div class="chat-sidebar">
        <?php foreach ($customers as $cus): ?>
            <div class="user <?= $cus['user_id'] == $selectedUserId ? 'active' : '' ?>"
                data-user-id="<?= $cus['user_id'] ?>"
                onclick="loadChatWithUser('<?= $cus['user_id'] ?>', this)">

                <img src="/lvtn/public/admin/uploads/user/<?= htmlspecialchars($cus['avatar'] ?? 'default-avatar.jpg') ?>"
                    alt="avatar" class="avatar">
                <div class="user-info">
                    <strong><?= htmlspecialchars($cus['username']) ?></strong>
                    <small><?= htmlspecialchars($cus['last_message']) ?></small>
                </div>
            </div>
        <?php endforeach; ?>
    </div>


    <div class="chat-main" data-current-user-id="<?= $selectedUserId ?>">
        <div class="chat-header">Đang chat với: <?= htmlspecialchars($selectedUser->username) ?></div>

        <div class="chat-messages" id="messages"></div>
        <div class="chat-preview" id="preview"></div>

        <div class="chat-input">
            <label for="image-upload">📷</label>
            <input type="file" id="image-upload" accept="image/*">
            <input type="text" id="input-message" placeholder="Nhập nội dung...">
            <button onclick="sendMessage()">➤</button>
        </div>
    </div>
</div>

<script>
    const CURRENT_USER_ID = <?= json_encode($selectedUserId) ?>;
    let socket = new WebSocket("ws://localhost:8080");

    socket.onopen = () => {
        console.log("✅ WebSocket connected");
        socket.send(JSON.stringify({
            type: "identify",
            user_id: CURRENT_USER_ID, // đặt biến đúng với user hiện tại
            role: "shop" // hoặc "shop" nếu là admin
        }));
    }
    const msgBox = document.getElementById('messages');
    const previewBox = document.getElementById('preview');
    const input = document.getElementById('input-message');
    const imageInput = document.getElementById('image-upload');
    let previewImageFile = null;

    imageInput.addEventListener('change', () => {
        const file = imageInput.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImageFile = file;
            previewBox.innerHTML = `<img src="${e.target.result}"><br><button onclick="removePreview()">Hủy ảnh</button>`;
        };
        reader.readAsDataURL(file);
    });

    function removePreview() {
        previewImageFile = null;
        imageInput.value = '';
        previewBox.innerHTML = '';
    }
    async function sendMessage() {
        const userId = document.querySelector('.chat-main').getAttribute('data-current-user-id');
        const text = input.value.trim();
        if (!text && !previewImageFile) return;

        const formData = new FormData();
        formData.append('user_id', userId);
        formData.append('message', text);
        if (previewImageFile) formData.append('image', previewImageFile);

        // Gửi lên PHP để lưu DB
        const res = await fetch('/lvtn/public/admin/send_message.php', {
            method: 'POST',
            body: formData
        });

        const msg = await res.json();

        // Reset input
        input.value = '';
        removePreview();
        previewImageFile = null;

        // ✅ Gửi qua WebSocket để client (user) và chính admin hiển thị tin nhắn
        if (typeof socket !== "undefined" && socket.readyState === WebSocket.OPEN) {
            socket.send(JSON.stringify({
                type: "new_message",
                chat_type: "shop",
                message: msg.message,
                image_path: msg.image_path ?? null,
                created_at: msg.created_at,
                sender: "shop",
                user_id: userId,
                id: msg.id
            }));
        }

        scrollToBottom(); // Đảm bảo cuộn xuống dưới nếu cần
    }


    function scrollToBottom() {
        const box = document.getElementById('messages');
        if (box) box.scrollTop = 0; // vì column-reverse
    }


    function handleIncomingMessage(msg, type = 'shop') {
        console.log('🔍 handleIncomingMessage called with:', msg);

        const container = document.getElementById('messages');
        if (!container) {
            console.error('❌ Không tìm thấy #messages');
            return;
        }


        const div = document.createElement('div');
        div.className = msg.sender === 'user' ? 'msg user' : 'msg shop';
        div.setAttribute('data-id', msg.id);
        div.setAttribute('data-created-at', msg.created_at);

        if (msg.image_path) {
            const img = document.createElement('img');
            img.src = '/lvtn/public/uploads/chat/' + msg.image_path;
            img.style = "max-width:200px; border-radius:10px;";
            div.appendChild(img);
        }

        if (msg.message) {
            const text = document.createElement('div');
            text.textContent = msg.message;
            div.appendChild(text);
        }

        console.log('✅ Đang thêm tin nhắn vào DOM:', msg.message);
        container.prepend(div);

        scrollToBottom('shop');
    }

    function highlightUserSidebar(userId) {
        const userItem = document.querySelector(`.chat-sidebar .user[data-user-id="${userId}"]`);
        if (userItem && !userItem.classList.contains('active')) {
            userItem.classList.add('has-new-message');
        }
    }

    socket.onmessage = function(event) {
        console.log("📩 Received:", event.data);
        const d = JSON.parse(event.data);
        console.log("Parsed:", d);

        // 👉 So sánh user_id của tin nhắn với user hiện đang mở
        const currentUserId = document.querySelector('.chat-main').getAttribute('data-current-user-id');

        if (String(d.user_id) !== String(currentUserId)) {
            console.log("⚠️ Tin nhắn thuộc user khác, không hiển thị vào khung hiện tại.");
            // 👉 Có thể hiển thị cảnh báo có tin nhắn mới từ user khác (ví dụ chấm đỏ ở sidebar)
            highlightUserSidebar(d.user_id); // Hàm bạn có thể tự định nghĩa để chấm đỏ hoặc nháy tên user
            return;
        }

        // Nếu đúng user hiện tại, thì xử lý như bình thường
        handleIncomingMessage(d);
    };


    async function loadMessages(beforeTime = null, appendBottom = false) {
        const userId = document.querySelector('.chat-main').getAttribute('data-current-user-id');
        const url = `/lvtn/public/admin/load_messages.php?user_id=${userId}` + (beforeTime ? `&before_time=${beforeTime}` : '');
        const res = await fetch(url);
        const msgs = await res.json();

        if (!Array.isArray(msgs) || msgs.length === 0) return;

        const frag = document.createDocumentFragment();
        let lastTime = null;
        const existingIds = Array.from(msgBox.querySelectorAll('.msg[data-id]')).map(el => el.dataset.id);

        // 👉 Tìm tin cuối cùng từ shop
        let lastShopCreatedAt = '';
        let lastShopTime = 0;
        msgs.forEach(msg => {
            if (msg.sender === 'shop') {
                const t = new Date(msg.created_at).getTime();
                if (t > lastShopTime) {
                    lastShopTime = t;
                    lastShopCreatedAt = msg.created_at;
                }
            }
        });

        msgs.reverse().forEach(msg => {
            if (existingIds.includes(String(msg.id)) || existingIds.includes(msg.id + '_text')) return;

            const curTime = new Date(msg.created_at).getTime();
            const isLastShop = msg.sender === 'shop' && msg.created_at === lastShopCreatedAt;

            const addStatusIfNeeded = (div) => {
                if (isLastShop) {
                    const status = document.createElement('div');
                    status.className = 'msg-status';
                    status.textContent = msg.status === 'seen' ? 'Đã xem' : 'Đã gửi';
                    div.appendChild(status);
                }
            };

            if (msg.message && msg.image_path) {
                // 1. Tin nhắn văn bản
                const textDiv = document.createElement('div');
                textDiv.className = `msg ${msg.sender === 'shop' ? 'shop' : 'user'}`;
                textDiv.setAttribute('data-id', msg.id + '_text');
                textDiv.setAttribute('data-created-at', msg.created_at);

                const content = document.createElement('div');
                content.textContent = msg.message;
                textDiv.appendChild(content);

                addStatusIfNeeded(textDiv);
                frag.appendChild(textDiv);

                // 2. Hình ảnh
                const imgDiv = document.createElement('div');
                imgDiv.className = `msg ${msg.sender === 'shop' ? 'shop' : 'user'}`;
                imgDiv.setAttribute('data-id', msg.id + '_img');
                imgDiv.setAttribute('data-created-at', msg.created_at);

                const img = document.createElement('img');
                img.src = '/lvtn/public/uploads/chat/' + msg.image_path;
                img.style = 'max-width: 200px; border-radius: 10px;';
                imgDiv.appendChild(img);

                frag.appendChild(imgDiv);

            } else {
                // Tin nhắn chỉ có 1 phần (text hoặc ảnh)
                const div = document.createElement('div');
                div.className = `msg ${msg.sender === 'shop' ? 'shop' : 'user'}`;
                div.setAttribute('data-id', msg.id);
                div.setAttribute('data-created-at', msg.created_at);

                if (msg.message) {
                    const content = document.createElement('div');
                    content.textContent = msg.message;
                    div.appendChild(content);
                }

                if (msg.image_path) {
                    const img = document.createElement('img');
                    img.src = '/lvtn/public/uploads/chat/' + msg.image_path;
                    img.style = 'max-width: 200px; border-radius: 10px;';
                    div.appendChild(img);
                }

                addStatusIfNeeded(div);
                frag.appendChild(div);
            }

            // Hiển thị mốc thời gian
            if (!lastTime || Math.abs(curTime - lastTime) >= 60000) {
                const timeDiv = document.createElement('div');
                timeDiv.className = 'time-label';
                timeDiv.textContent = new Date(msg.created_at).toLocaleString();
                frag.appendChild(timeDiv);
                lastTime = curTime;
            }
        });

        if (appendBottom) {
            const offsetFromBottom = msgBox.scrollHeight - msgBox.scrollTop;
            msgBox.appendChild(frag);
            requestAnimationFrame(() => {
                msgBox.scrollTop = msgBox.scrollHeight - offsetFromBottom;
            });
        } else {
            msgBox.innerHTML = '';
            msgBox.appendChild(frag);
            msgBox.scrollTop = 0;
        }
    }



    function loadChatWithUser(userId, element) {
        document.querySelectorAll('.chat-sidebar .user').forEach(el => el.classList.remove('active'));
        element.classList.add('active');

        fetch(`/lvtn/public/admin/load_messages.php?user_id=${userId}`)
            .then(res => res.json())
            .then(messages => {
                if (!messages || !Array.isArray(messages)) return;

                document.querySelector('.chat-main').setAttribute('data-current-user-id', userId);
                const username = element.querySelector('strong')?.textContent?.trim() || 'Người dùng';
                document.querySelector('.chat-header').textContent = 'Đang chat với: ' + username;

                const frag = document.createDocumentFragment();
                let lastTime = null;

                // 👉 Tìm created_at cuối cùng của tin shop để hiển thị trạng thái
                let lastShopCreatedAt = '';
                let lastShopTime = 0;
                messages.forEach(msg => {
                    if (msg.sender === 'shop') {
                        const t = new Date(msg.created_at).getTime();
                        if (t > lastShopTime) {
                            lastShopTime = t;
                            lastShopCreatedAt = msg.created_at;
                        }
                    }
                });

                messages.reverse().forEach(msg => {
                    const curTime = new Date(msg.created_at).getTime();

                    const isLastShop = (msg.sender === 'shop' && msg.created_at === lastShopCreatedAt);

                    const addStatusIfNeeded = (div) => {
                        if (isLastShop) {
                            const status = document.createElement('div');
                            status.className = 'msg-status';
                            status.textContent = msg.status === 'seen' ? 'Đã xem' : 'Đã gửi';
                            div.appendChild(status);
                        }
                    };

                    // Nếu có cả message và image thì tách làm 2
                    if (msg.message && msg.image_path) {
                        // Tin nhắn văn bản
                        const textDiv = document.createElement('div');
                        textDiv.className = `msg ${msg.sender === 'shop' ? 'shop' : 'user'}`;
                        textDiv.setAttribute('data-id', msg.id + '_text');
                        textDiv.setAttribute('data-created-at', msg.created_at);

                        const text = document.createElement('div');
                        text.textContent = msg.message;
                        textDiv.appendChild(text);

                        addStatusIfNeeded(textDiv);
                        frag.appendChild(textDiv);

                        // Tin nhắn hình ảnh
                        const imgDiv = document.createElement('div');
                        imgDiv.className = `msg ${msg.sender === 'shop' ? 'shop' : 'user'}`;
                        imgDiv.setAttribute('data-id', msg.id + '_img');
                        imgDiv.setAttribute('data-created-at', msg.created_at);

                        const img = document.createElement('img');
                        img.src = '/lvtn/public/uploads/chat/' + msg.image_path;
                        img.style = 'max-width: 200px; border-radius: 10px;';
                        imgDiv.appendChild(img);

                        frag.appendChild(imgDiv);
                    } else {
                        // Chỉ 1 loại nội dung
                        const div = document.createElement('div');
                        div.className = `msg ${msg.sender === 'shop' ? 'shop' : 'user'}`;
                        div.setAttribute('data-id', msg.id);
                        div.setAttribute('data-created-at', msg.created_at);

                        if (msg.image_path) {
                            const img = document.createElement('img');
                            img.src = '/lvtn/public/uploads/chat/' + msg.image_path;
                            img.style = 'max-width: 200px; border-radius: 10px;';
                            div.appendChild(img);
                        }

                        if (msg.message) {
                            const text = document.createElement('div');
                            text.textContent = msg.message;
                            div.appendChild(text);
                        }

                        addStatusIfNeeded(div);
                        frag.appendChild(div);
                    }

                    // Mốc thời gian
                    if (!lastTime || Math.abs(curTime - lastTime) >= 60000) {
                        const timeDiv = document.createElement('div');
                        timeDiv.className = 'time-label';
                        timeDiv.textContent = new Date(msg.created_at).toLocaleString();
                        frag.appendChild(timeDiv);
                        lastTime = curTime;
                    }
                });

                msgBox.innerHTML = '';
                msgBox.appendChild(frag);
                msgBox.scrollTop = 0;
                element.classList.remove('has-new-message');

            });
    }



    msgBox.addEventListener('scroll', () => {
        if (msgBox.scrollTop > 100) return;
        const last = msgBox.querySelector('.msg:last-child');
        if (last) {
            const time = last.getAttribute('data-created-at');
            if (time) loadMessages(time, true);
        }
    });

    input.addEventListener('keydown', e => {
        if (e.key === 'Enter') sendMessage();
    });

    loadMessages();
</script>