<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\User;
use LVTN\Customer;
use LVTN\Cart;
use LVTN\ProductVariant;
use LVTN\Product;
use LVTN\Address;
use LVTN\Discount;

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: login.php');
    exit;
}

$userModel = new User($PDO);
$customerModel = new Customer($PDO);
$cartModel = new Cart($PDO);
$variants = new ProductVariant($PDO);
$product = new Product($PDO);
$address = new Address($PDO);
$discount = new Discount($PDO);

$receivedVouchers = $discount->getActiveDiscountsByCustomer($userId);
// Lấy thông tin user
$userInfo = $userModel->getUserById($userId);
// print_r($userInfo);
// exit;
// Lấy địa chỉ giao hàng
$shippingAddress = $customerModel->getAddressByUserId($userId);

// Lấy danh sách cart_id từ URL
$cartIds = isset($_GET['cart_ids']) ? explode(',', $_GET['cart_ids']) : [];
$_SESSION['cart_ids'] = $_GET['cart_ids'];
$cartItems = $cartModel->getCartItemsByIds($cartIds);
$totalPrice = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $provinceId = $_POST['province'] ?? null;
    $districtId = $_POST['district'] ?? null;
    $specificAddress = trim($_POST['specific_address'] ?? '');
    $province = $address->getProvinceById($provinceId);
    // Kiểm tra dữ liệu nhập vào
    if ($provinceId && $districtId && $specificAddress) {
        $customerModel->saveShippingAddress($userId, $specificAddress, $districtId, $province->name);
        header('Location: checkout.php?cart_ids=' . $_GET['cart_ids']);
        exit;
    }
}



$discountAmount = 0;
$totalPrice = $_POST['total_price'] ?? 0;
$discountedPrice = $totalPrice;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['discount_id'])) {
        $promoId = $_POST['discount_id'];
        $voucher = $discount->getDiscountById($promoId);

        if ($voucher) {
            $priceMin = $voucher->order_minimum * 1000;

            // ⚠️ So sánh điều kiện với giá GỐC
            if ($totalPrice < $priceMin) {
                echo json_encode([
                    'error' => true,
                    'message' => 'Đơn hàng không đủ điều kiện áp dụng mã (tối thiểu ' . number_format($priceMin, 0, ',', '.') . 'đ).'
                ]);
                exit;
            }

            // ✅ Đủ điều kiện → áp dụng giảm giá
            if ($voucher->discount_type === 'percentage') {
                $discountAmount = $totalPrice * ($voucher->discount_value / 100);
            } elseif ($voucher->discount_type === 'fixed') {
                $discountAmount = $voucher->discount_value * 1000;
            }

            $discountedPrice = $totalPrice - $discountAmount;

            echo json_encode([
                'discountAmount' => number_format($discountAmount, 0, ',', '.') . 'đ',
                'discountedPrice' => number_format($discountedPrice, 0, ',', '.') . 'đ',
                'error' => false
            ]);
            exit;
        }
    }

    // ❌ Không tìm thấy mã
    echo json_encode([
        'error' => true,
        'message' => 'Không thể áp dụng mã giảm giá.'
    ]);
    exit;
}

require_once __DIR__ . '/../src/partials/header.php';

?>



<div class="container mt-2 mb-5">


    <div class="mb-4">
        <h5>👤 Thông tin người dùng</h5>
        <p><strong>Tên:</strong> <?= htmlspecialchars($userInfo->username) ?></p>
        <?php if (empty($userInfo->phone)): ?>
            <script>
                alert('Vui lòng cập nhật số điện thoại để tiếp tục.');
                window.location.href = 'profile.php'; // Đổi thành đường dẫn đúng của trang hồ sơ
            </script>
            <?php exit; ?>
        <?php endif; ?>

        <p><strong>SĐT:</strong> <?= htmlspecialchars($userInfo->phone) ?></p>
    </div>

    <div class="mb-4">

        <?php if ($shippingAddress && !empty($shippingAddress->shipping_address)): ?>
            <p>
                <strong>Địa chỉ:</strong>
                <?= htmlspecialchars($shippingAddress->shipping_address) ?>
                <a href="#" id="changeAddressLink" style="text-decoration: none;" class="change-address-link">...</a>
                <span class="change-address-text">Thay đổi địa chỉ</span>
                <style>
                    .change-address-text {
                        display: none;
                        margin-left: 6px;
                        font-size: 14px;
                        color: #007bff;
                    }

                    .change-address-link:hover+.change-address-text {
                        display: inline;
                    }
                </style>
            </p>

            <!-- Form ẩn để thay đổi địa chỉ -->
            <form method="POST" id="changeAddressForm" style="display: none;">
                <!-- Chọn Tỉnh -->
                <label for="province">Chọn tỉnh:</label>
                <select name="province" id="province" class="form-select mb-2" required>
                    <option value="">Chọn tỉnh</option>
                    <?php
                    $provinces = $address->getAllProvinces();
                    foreach ($provinces as $province):
                    ?>
                        <option value="<?= $province->province_id ?>"><?= htmlspecialchars($province->name) ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- Chọn Xã -->
                <label for="district">Chọn xã:</label>
                <select name="district" id="district" class="form-select mb-2" required>
                    <option value="">Chọn xã/phường</option>
                </select>

                <!-- Nhập địa chỉ cụ thể -->
                <label for="specific_address">Nhập địa chỉ cụ thể:</label>
                <textarea name="specific_address" id="specific_address" class="form-control mb-2" rows="3" required></textarea>

                <button type="submit" class="btn btn-primary">Lưu địa chỉ</button>
            </form>

        <?php else: ?>
            <!-- Nếu chưa có địa chỉ thì hiện form luôn -->
            <form method="POST">
                <label for="province">Chọn tỉnh:</label>
                <select name="province" id="province" class="form-select mb-2" required>
                    <option value="">Chọn tỉnh</option>
                    <?php
                    $provinces = $address->getAllProvinces();
                    foreach ($provinces as $province):
                    ?>
                        <option value="<?= $province->province_id ?>"><?= htmlspecialchars($province->name) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="district">Chọn xã:</label>
                <select name="district" id="district" class="form-select mb-2" required>
                    <option value="">Chọn xã/phường</option>
                </select>

                <label for="specific_address">Nhập địa chỉ cụ thể:</label>
                <textarea name="specific_address" id="specific_address" class="form-control mb-2" rows="3" required></textarea>

                <button type="submit" class="btn btn-primary">Lưu địa chỉ</button>
            </form>
        <?php endif; ?>
    </div>



    <h5>🛍️ Sản phẩm thanh toán</h5>
    <table class="table align-middle table-hover border shadow-sm">
        <thead class="table-success text-center">
            <tr>
                <th style="width: 35%;">Sản phẩm</th>
                <th>Màu</th>
                <th>Size</th>
                <th>SL</th>
                <th>Đơn giá</th>
                <th>Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cartItems as $item):
                $variant = $variants->getVariantById($item->variant_id);
                $lineTotal = $item->price * $item->quantity;
                $totalPrice += $lineTotal;
                $productImage = $product->getProductImagesByColor($variant->product_id, $variant->color);
            ?>
                <tr class="text-center align-middle">
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($productImage->image) ?>"
                                alt="<?= htmlspecialchars($variant->product_name) ?>"
                                class="img-thumbnail me-3"
                                style="width: 80px; height: 80px; object-fit: cover;">
                            <div style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($variant->product_name) ?>
                            </div>
                        </div>
                    </td>

                    <td><?= htmlspecialchars($variant->color) ?></td>
                    <td><?= htmlspecialchars($variant->size) ?></td>
                    <td><?= $item->quantity ?></td>
                    <td><?= number_format($variant->sale_price, 0, ',', '.') ?>đ</td>
                    <td><?= number_format($lineTotal, 0, ',', '.') ?>đ</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (!empty($receivedVouchers)): ?>
        <div class="form-group">
            <label class="form-label">Chọn Voucher</label>
            <select name="discount_id" class="form-select" id="discount_id">
                <option value="">Chọn Voucher</option>
                <?php foreach ($receivedVouchers as $voucher): ?>
                    <option value="<?= $voucher->discount_id ?>"
                        <?= isset($_POST['discount_id']) && $_POST['discount_id'] == $voucher->discount_id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($voucher->discount_name) ?> (Giảm: <?=
                                                                                $voucher->discount_type === 'percentage'
                                                                                    ? $voucher->discount_value . ' %'
                                                                                    : number_format($voucher->discount_value * 1000, 0, ',', '.') . 'đ'
                                                                                ?>) Áp dụng cho đơn trên <?= number_format($voucher->order_minimum * 1000, 0, ',', '.') ?>đ

                    </option>

                <?php endforeach; ?>
            </select>
        </div>
    <?php else: ?>
        <p class="alert alert-info">Không có voucher nào để nhận.</p>
    <?php endif; ?>

    <!-- Hiển thị giá giảm -->
    <div class="row justify-content-end mt-5">
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="d-flex justify-content-between">
                        <span>Tạm tính:</span>
                        <span class="text-end text-muted"><?= number_format($totalPrice, 0, ',', '.') ?> VND</span>
                    </h5>

                    <h5 class="d-flex justify-content-between text-success">
                        <span>Giảm giá:</span>
                        <span id="discount-amount"><?= number_format($discountAmount, 0, ',', '.') ?> VND</span>
                    </h5>

                    <hr>

                    <h4 class="d-flex justify-content-between text-danger">
                        <strong>Tổng cộng:</strong>
                        <strong id="total-price">
                            <?= number_format($discountedPrice > 0 ? $discountedPrice : $totalPrice, 0, ',', '.') ?> VND
                        </strong>
                    </h4>
                </div>
            </div>
        </div>
    </div>



    <?php if ($shippingAddress): ?>
        <form action="process_payment.php" method="POST" id="paymentForm">
            <!-- Ẩn cart_ids -->
            <input type="hidden" name="cart_ids" value="<?= htmlspecialchars(implode(',', $cartIds)) ?>">

            <!-- Ẩn discount_id -->
            <input type="hidden" name="discount_id" id="hidden_discount_id">

            <!-- Ẩn total_price (dùng để thanh toán) -->
            <input type="hidden" name="total_price" id="hidden_total_price"
                value="<?= $discountedPrice > 0 ? $discountedPrice : $totalPrice ?>">

            <!-- Chọn phương thức thanh toán -->
            <div class="mb-4">
                <label for="payment_method" class="form-label">💳 Chọn phương thức thanh toán:</label>
                <select name="payment_method" id="payment_method" class="form-select" required>
                    <option value="">-- Chọn phương thức --</option>
                    <option value="COD">Thanh toán khi nhận hàng (COD)</option>
                    <option value="VNPay">Tài khoản ngân hàng (VNPay)</option>
                </select>
            </div>

            <!-- Nút xác nhận -->
            <div class="text-end">
                <button type="submit" class="btn btn-success btn-lg">💳 Xác nhận đặt hàng</button>
            </div>
        </form>

        <script>
            // Gán discount_id vào input ẩn
            const discountSelect = document.getElementById('discount_id');
            const hiddenDiscountInput = document.getElementById('hidden_discount_id');
            const hiddenTotalInput = document.getElementById('hidden_total_price');

            function updateHiddenFields() {
                hiddenDiscountInput.value = discountSelect.value;

                // Lấy giá sau giảm từ DOM (nếu có)
                const displayedTotal = document.getElementById('total-price')?.textContent?.replace(/\./g, '').replace(' VND', '') || '0';
                hiddenTotalInput.value = displayedTotal;
            }

            // Cập nhật khi chọn voucher
            discountSelect?.addEventListener('change', updateHiddenFields);

            // Gán khi load trang
            window.addEventListener('DOMContentLoaded', updateHiddenFields);
        </script>
    <?php endif; ?>

</div>
<script>
    document.getElementById('discount_id').addEventListener('change', function() {
        var discountId = this.value;
        var totalPrice = <?= intval($totalPrice) ?>; // tổng tiền gốc từ PHP

        if (!discountId) return; // Không chọn gì thì không gửi

        var xhr = new XMLHttpRequest();
        xhr.open('POST', '', true); // gửi tới chính trang hiện tại
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);

                    if (response.error) {
                        alert(response.message);
                        window.location.reload();
                    } else {
                        alert("Áp dụng mã khuyến mãi thành công!");

                        // Cập nhật giá trị hiển thị
                        document.getElementById('discount-amount').textContent = response.discountAmount + ' VND';
                        document.getElementById('total-price').textContent = response.discountedPrice + ' VND';

                        // Nếu bạn muốn reload lại cũng được
                        // window.location.reload();
                    }
                } catch (e) {
                    alert("Lỗi xử lý dữ liệu phản hồi.");
                }
            } else {
                alert("Không thể kết nối tới máy chủ.");
            }
        };

        xhr.send(
            'discount_id=' + encodeURIComponent(discountId) +
            '&total_price=' + encodeURIComponent(totalPrice)
        );
    });
</script>



<script>
    // Khi người dùng chọn tỉnh, tải danh sách xã/phường
    document.getElementById('province').addEventListener('change', function() {
        var provinceId = this.value;
        if (provinceId) {
            fetch('get_districts.php?province_id=' + provinceId)
                .then(response => response.json())
                .then(data => {
                    var districtSelect = document.getElementById('district');
                    districtSelect.innerHTML = '<option value="">Chọn xã/phường</option>'; // Reset district list
                    data.districts.forEach(function(district) {
                        var option = document.createElement('option');
                        option.textContent = district.name;
                        districtSelect.appendChild(option);
                    });
                });
        }
    });
    document.getElementById('changeAddressLink')?.addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('changeAddressForm').style.display = 'block';
        this.style.display = 'none'; // Ẩn dấu ...
    });

    document.getElementById('payment_method').addEventListener('change', function() {
        const paymentMethod = this.value;

        if (paymentMethod) {
            fetch('set_payment_method.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'payment_method=' + encodeURIComponent(paymentMethod)
                })
                .then(response => response.text())
                .then(data => {
                    console.log('Lưu phương thức thanh toán:', data);
                });
        }
    });
</script>
<?php require_once __DIR__ . '/../src/partials/footer.php'; ?>