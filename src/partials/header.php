<?php
if (session_status() == PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/../bootstrap.php';

use LVTN\Cart;

$cart = new Cart($PDO);
$cartCount = 0;
if (isset($_SESSION['user_id'])) {
  $cartCount = $cart->getCartItemCount($_SESSION['user_id']);
}
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cửa hàng</title>

  <link rel="stylesheet" href="/lvtn/public/assets/css/styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.10.21/css/jquery.dataTables.min.css">

  <style>
    .top-contact {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      background: white;
      z-index: 1040;
      padding: 5px 0;
      border-bottom: 1px solid #ddd;
    }

    .navbar-custom {
      position: fixed;
      top: 35px;
      /* Chiều cao của .top-contact */
      left: 0;
      right: 0;
      z-index: 1030;
      background-color: white;
      border-bottom: 1px solid #ddd;
    }

    /* Đẩy phần nội dung bên dưới xuống cho không bị che */
    body {
      padding-top: 92px;
      /* 35(top-contact) + 65(navbar approx) */
    }



    .navbar-brand img {
      max-height: 50px;
    }

    .nav-link {
      font-weight: 500;
      margin: 0 10px;
    }

    .search-box {
      position: relative;
    }

    .search-box input {
      padding-left: 15px;
      border-radius: 50px;
      border: 1px solid #ccc;
    }

    .search-box button {
      position: absolute;
      right: 0;
      top: 0;
      height: 100%;
      border-top-right-radius: 50px;
      border-bottom-right-radius: 50px;
      background-color: #0b93f6;
      border: none;
      color: white;
      padding: 0 20px;
    }

    /* Floating Button */
    #floatingChatBtn {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background-color: #0b93f6;
      color: white;
      border: none;
      border-radius: 50%;
      width: 60px;
      height: 60px;
      font-size: 24px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
      cursor: pointer;
      z-index: 10000;
      transition: opacity 0.3s ease, transform 0.3s ease;
    }

    #floatingChatBtn.hide {
      opacity: 0;
      transform: scale(0);
      pointer-events: none;
    }

    /* Chatbox Overlay */
    #chatboxOverlay {
      position: fixed;
      bottom: -100%;
      /* Ẩn hoàn toàn */
      right: 20px;
      width: 400px;
      height: 542px;
      background: #fff;
      border: 1px solid #ccc;
      border-radius: 12px;
      box-shadow: 0 0 15px rgba(0, 0, 0, 0.3);
      z-index: 9999;
      overflow: hidden;
      opacity: 0;
      transition: bottom 0.4s ease, opacity 0.4s ease;
    }

    #chatboxOverlay.show {
      bottom: 10px;
      /* Hiển thị phía trên nút */
      opacity: 1;
    }

    #chatboxOverlay .chatbox-header {
      background: #0b93f6;
      color: #fff;
      padding: 10px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    @media (max-width: 576px) {
      #chatboxOverlay {
        width: 95%;
        right: 2.5%;
        height: 90vh;
      }

      #chatboxOverlay.show {
        bottom: 80px;
      }
    }
  </style>
</head>

<body>
  <!-- Dòng hỗ trợ khách hàng -->
  <div class="top-contact text-center">
    <i class="fa fa-phone"></i> Hỗ trợ khách hàng: <span class="text-warning fw-bold">1234 5678</span>
  </div>

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-light navbar-custom">
    <div class="container">

      <!-- Toggle button -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
        <span class="navbar-toggler-icon"></span>
      </button>

      <!-- Navbar content -->
      <div class="collapse navbar-collapse" id="mainNavbar">
        <!-- Menu center -->
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="/lvtn/public/index.php">Trang chủ</a></li>
          <li class="nav-item"><a class="nav-link" href="/lvtn/public/product.php?category_id=CAT001">Áo</a></li>
          <li class="nav-item"><a class="nav-link" href="/lvtn/public/product.php?category_id=CAT002">Đầm</a></li>
          <li class="nav-item"><a class="nav-link" href="/lvtn/public/product.php?category_id=CAT003">Quần</a></li>
          <li class="nav-item"><a class="nav-link" href="/lvtn/public/vouchers.php">Khuyến mãi</a></li>
          <li class="nav-item"><a class="nav-link" href="/lvtn/public/order_list.php">Đơn hàng</a></li>
        </ul>


        <!-- Search + Icons -->
        <form action="/lvtn/public/search.php" method="GET" class="d-flex me-3 search-box" style="width: 300px;">
          <input type="text" name="keyword" class="form-control" placeholder="Tìm kiếm sản phẩm...">
          <button type="submit"><i class="fa fa-search "></i></button>
        </form>

        <!-- Cart -->

        <?php if (!isset($_SESSION['user_id'])): ?>
          <a href="/lvtn/public/login.php" class="btn text-dark me-3" onclick="return confirm('Bạn cần đăng nhập để truy cập giỏ hàng!');">
            <i class="fa-solid fa-cart-shopping fa-lg"></i>
          </a>
        <?php else: ?>
          <a href="/lvtn/public/cart_view.php" class="btn text-dark me-3 position-relative">
            <i class="fa-solid fa-cart-shopping fa-lg"></i>
            <?php if ($cartCount > 0): ?>
              <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                <?= $cartCount ?>
              </span>
            <?php endif; ?>
          </a>
        <?php endif; ?>


        <!-- Account Dropdown -->
        <div class="dropdown">
          <a class="btn dropdown-toggle text-dark fw-bold d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown">
            <i class="fa-solid fa-user"></i>
            <?= isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Tài khoản' ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow rounded-3 border-0">
            <?php if (!isset($_SESSION['user_id'])): ?>
              <li><a class="dropdown-item" href="/lvtn/public/register.php"><i class="fa-solid fa-user-plus me-2"></i>Đăng ký</a></li>
              <li><a class="dropdown-item" href="/lvtn/public/login.php"><i class="fa-solid fa-sign-in-alt me-2"></i>Đăng nhập</a></li>
            <?php else: ?>
              <li><a class="dropdown-item" href="/lvtn/public/profile.php?user_id=<?= urlencode($_SESSION['user_id']) ?>"><i class="fa-solid fa-user-circle me-2"></i>Hồ sơ</a></li>
              <li>
                <hr class="dropdown-divider">
              </li>
              <li><a class="dropdown-item text-danger" href="/lvtn/public/logout.php"><i class="fa-solid fa-sign-out-alt me-2"></i>Đăng xuất</a></li>
            <?php endif; ?>
          </ul>
        </div>

      </div>
    </div>
  </nav>

  <!-- Nút chat nổi -->
  <button id="floatingChatBtn" onclick="handleOpenChat()">
    <i class="fa-solid fa-comments"></i>
  </button>

  <script>
    function handleOpenChat() {
      const isLoggedIn = <?= json_encode($isLoggedIn) ?>;

      if (isLoggedIn) {
        openChatboxOverlay(); // Hàm này bạn đã có
      } else {
        alert("Vui lòng đăng nhập để sử dụng chức năng chat.");

      }
    }
  </script>
  <!-- Boxchat -->
  <div id="chatboxOverlay">
    <div class="chatbox-header">
      <span><i class="fa-solid fa-robot me-2"></i> Chatbox</span>
      <button onclick="closeChatboxOverlay()" class="btn btn-sm btn-light">X</button>
    </div>
    <iframe src="/lvtn/public/chatbox.php" frameborder="0" style="width: 100%; height: calc(100% - 40px);"></iframe>
  </div>
  <script>
    function openChatboxOverlay() {
      const chatbox = document.getElementById('chatboxOverlay');
      const btn = document.getElementById('floatingChatBtn');

      chatbox.classList.add('show');
      btn.classList.add('hide');
    }

    function closeChatboxOverlay() {
      const chatbox = document.getElementById('chatboxOverlay');
      const btn = document.getElementById('floatingChatBtn');

      chatbox.classList.remove('show');
      btn.classList.remove('hide');
    }

    const CURRENT_USER_ID = <?= isset($_SESSION['user_id']) ? json_encode($_SESSION['user_id']) : 'null' ?>;

    const socket = new WebSocket("ws://" + window.location.host);


    socket.onopen = function() {
      console.log("WebSocket connected");
    };

    socket.onmessage = function(event) {
      const data = JSON.parse(event.data);

      if (
        data.type === "new_message" &&
        CURRENT_USER_ID && // Kiểm tra đã đăng nhập
        data.to_user_id === CURRENT_USER_ID
      ) {
        showNewMessageAlert(data); // Hiển thị tin nhắn mới hoặc xử lý
      }
    };

    function sendMessageViaSocket(messageObj) {
      socket.send(JSON.stringify(messageObj));
    }
  </script>
  <!-- NHÚNG Ở CUỐI TRANG -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>