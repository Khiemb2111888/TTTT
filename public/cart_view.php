<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Cart;
use LVTN\Product;
use LVTN\ProductVariant;

$cart = new Cart($PDO);
$products = new Product($PDO);
$variant = new ProductVariant($PDO);
$customer_id = $_SESSION['customer_id'] ?? null;
if (!$customer_id) {
    header('Location: login.php');
    exit;
}

$cartProducts = $cart->getCartByCustomer($customer_id);
$totalPrice = 0;
require_once __DIR__ . '/../src/partials/header.php';
// echo '<pre>';
// print_r($cartProducts);
// echo '</pre>';
// exit;

?>
<div class="container my-5">
    <h2 class="mt-5 text-success"> Giỏ hàng của bạn</h2>
    <?php if (!empty($cartProducts)): ?>
        <table class="table table-striped shadow-sm cart-table">
            <thead class="table-success">
                <tr>
                    <th class="text-center">
                        <input type="checkbox" id="select-all">
                    </th>
                    <th class="col-5">Sản phẩm</th>
                    <th class="col-5">Chi tiết</th>
                    <th class="col-1 text-center">Giá</th>
                    <th class="col-1 text-center">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cartProducts as $product):
                    $totalPrice += $product->price * $product->quantity;

                    // Lấy thông tin biến thể sản phẩm
                    $product_variant = $variant->getVariantById($product->variant_id);
                    $availableColors = $variant->getAvailableColorsByProductId($product_variant->product_id);
                    $availableSizes = $variant->getAvailableSizesByProductId($product_variant->product_id);
                    $productImage = $products->getProductImagesByColor($product_variant->product_id, $product_variant->color);
                    $isOutOfStock = ($product_variant->quantity_in_stock <= 0);
                ?>
                    <tr>
                        <!-- Checkbox -->
                        <td class="text-center align-middle">
                            <input type="checkbox"
                                class="check-item <?= $isOutOfStock ? 'out-of-stock' : '' ?>"
                                value="<?= $product->cart_id ?>">
                        </td>


                        <!-- Hình ảnh + tên -->
                        <td class="d-flex align-items-center">
                            <img src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($productImage->image) ?>"
                                alt="<?= htmlspecialchars($product_variant->product_name) ?>"
                                class="img-thumbnail me-3 product-image"
                                style="width: 80px; height: 80px; object-fit: cover;">
                            <div>
                                <style>
                                    .line-clamp-2 {
                                        display: -webkit-box;
                                        -webkit-line-clamp: 2;
                                        -webkit-box-orient: vertical;
                                        overflow: hidden;
                                        text-overflow: ellipsis;
                                        max-height: 3.2em;
                                    }
                                </style>
                                <a href="product_detail.php?id=<?= $product_variant->product_id ?>" style="text-decoration: none; color: black;">
                                    <p class="fw-bold mb-1 line-clamp-2"><?= htmlspecialchars($product_variant->product_name) ?></p>
                                </a>
                                <?php if ($isOutOfStock): ?>
                                    <span class="badge bg-danger">Hết hàng</span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <!-- Cột tùy chọn sản phẩm -->
                        <td class="align-middle">
                            <div class="update-cart-form d-flex flex-wrap align-items-center"
                                data-cart-id="<?= $product->cart_id ?>"
                                data-product-id="<?= $product_variant->product_id ?>">

                                <!-- Màu sắc -->
                                <div class="me-2">
                                    <label class="small text-muted">Màu sắc</label>
                                    <select class="form-select form-select-sm color-select auto-update" <?= $isOutOfStock ? 'disabled' : '' ?>>
                                        <?php foreach ($availableColors as $color): ?>
                                            <option value="<?= $color->color ?>" <?= ($color->color == $product_variant->color) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($color->color) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Kích thước -->
                                <div class="me-2">
                                    <label class="small text-muted">Kích thước</label>
                                    <select class="form-select form-select-sm size-select auto-update" <?= $isOutOfStock ? 'disabled' : '' ?>>
                                        <?php foreach ($availableSizes as $size): ?>
                                            <option value="<?= $size->size ?>" <?= ($size->size == $product_variant->size) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($size->size) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Số lượng -->
                                <div class="me-2">
                                    <label class="small text-muted">Số lượng</label>
                                    <input type="number"
                                        class="form-control form-control-sm quantity-input auto-update"
                                        value="<?= $product->quantity ?>"
                                        min="1"
                                        max="<?= $product_variant->quantity_in_stock ?>"
                                        <?= $isOutOfStock ? 'disabled' : '' ?>>
                                </div>

                            </div>
                        </td>

                        <!-- Giá -->
                        <td class="col-1 text-center unit-price">
                            <?= number_format($product->price, 0, ',', '.') ?> VND
                        </td>

                        <!-- Thành tiền -->
                        <td class="col-1 text-center fw-bold text-danger total-price">
                            <?= number_format(($product->price * $product->quantity), 0, ',', '.') ?> VND
                        </td>
                    </tr>
                <?php endforeach; ?>

            </tbody>
        </table>

        <div class="text-end">
            <form id="bulk-action-form" action="bulk_action.php" method="POST">
                <input type="hidden" name="action" id="bulk-action-type">
                <input type="hidden" name="cart_ids" id="selected-cart-ids">

                <button type="submit" class="btn btn-danger" onclick="return submitBulkAction('delete')">🗑️ Xóa sản phẩm đã chọn</button>
                <button type="submit" class="btn btn-success" onclick="return submitBulkAction('checkout')">💳 Thanh toán sản phẩm đã chọn</button>
            </form>


        </div>
    <?php else: ?>
        <p class="alert alert-warning">Giỏ hàng của bạn trống.</p>
    <?php endif; ?>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        $('.auto-update').on('change', function() {
            const $container = $(this).closest('.update-cart-form');
            const product_id = $container.data('product-id');
            const cart_id = $container.data('cart-id');
            const color = $container.find('.color-select').val();
            const size = $container.find('.size-select').val();
            const quantity = $container.find('.quantity-input').val();

            $.ajax({
                url: 'update_cart.php',
                method: 'POST',
                data: {
                    product_id,
                    cart_id,
                    color,
                    size,
                    quantity
                },
                success: function(response) {
                    const res = JSON.parse(response);
                    const $row = $container.closest('tr');

                    if (!res.success) {
                        alert('❌ ' + res.message);

                        // Gán lại số lượng cũ từ server (nếu có)
                        if (res.data && res.data.quantity) {
                            $container.find('.quantity-input').val(res.data.quantity);
                            $row.find('.total-price').text(Number(res.data.total_price).toLocaleString('vi-VN') + ' VND');
                            $row.find('.unit-price').text(Number(res.data.unit_price).toLocaleString('vi-VN') + ' VND');
                        }

                        return;
                    }

                    const data = res.data;

                    // ✅ Gán lại max tồn kho
                    $container.find('.quantity-input').attr('max', data.quantity_in_stock);

                    // Cập nhật giao diện
                    $row.find('.total-price').text(Number(data.total_price).toLocaleString('vi-VN') + ' VND');
                    $row.find('.unit-price').text(Number(data.unit_price).toLocaleString('vi-VN') + ' VND');
                    $row.find('.product-image').attr('src', '/lvtn/public/admin/uploads/product_variants/' + data.image);
                    $row.children().eq(1).find('.fw-bold').text(data.product_name);

                }


            });
        });

        // Nếu nhấn Enter trong input quantity, cũng gọi change
        $('.quantity-input').on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $(this).trigger('change');
            }
        });

    });
    document.getElementById('select-all').addEventListener('change', function() {
        document.querySelectorAll('.check-item').forEach(cb => cb.checked = this.checked);
    });

    function submitBulkAction(action) {
        const selectedItems = Array.from(document.querySelectorAll('.check-item:checked'));

        if (action === 'checkout') {
            // Lọc ra sản phẩm hợp lệ (không hết hàng)
            const validItems = selectedItems.filter(item => !item.classList.contains('out-of-stock'));

            if (validItems.length === 0) {
                alert('Không có sản phẩm nào hợp lệ để thanh toán.');
                return false;
            }

            // Chỉ gửi ID sản phẩm hợp lệ
            document.getElementById('selected-cart-ids').value = validItems.map(i => i.value).join(',');
        } else if (action === 'delete') {
            // Cho phép xóa tất cả, kể cả hết hàng
            document.getElementById('selected-cart-ids').value = selectedItems.map(i => i.value).join(',');
        }

        document.getElementById('bulk-action-type').value = action;
        return true;
    }
</script>
<?php require_once __DIR__ . '/../src/partials/footer.php'; ?>