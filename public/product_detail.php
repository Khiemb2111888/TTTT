<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Product;
use LVTN\ProductVariant;
use LVTN\Review;
use LVTN\Discount;

$review = new Review($PDO);

// Kiểm tra ID sản phẩm
if (!isset($_GET['id'])) {
    die("Không tìm thấy sản phẩm.");
}
$discount = new Discount($PDO);
$productId = $_GET['id'];
$product = new Product($PDO);
$variant = new ProductVariant($PDO);
$productDetails = $product->getProductById($productId);
$discounts    = $discount->getDiscountsByProduct($productId);
$discountInfo = $discounts[0] ?? null;
if (!$productDetails) {
    die("Sản phẩm không tồn tại.");
}

// Lấy danh sách biến thể sản phẩm (màu sắc và size)
$variants = $variant->getVariantsByProductId($productId);

$availableColors = [];
$availableSizes = [];

foreach ($variants as $variant) {
    // Thêm vào mảng nếu chưa có (đảm bảo không trùng)
    if (!in_array($variant->color, $availableColors)) {
        $availableColors[] = $variant->color;
    }

    if (!in_array($variant->size, $availableSizes)) {
        $availableSizes[] = $variant->size;
    }
}

// print_r($availableColors);
// print_r($availableSizes);

// exit();


// Lấy đánh giá sản phẩm
$reviews = $review->getReviewsByProductId($productId);
$averageRating = $review->getAverageRatingByProductId($productId); // Tính toán điểm đánh giá trung bình
$reviewCount = $review->getReviewCountByProductId($productId);
$image = $product->getFirstImageByProductId($productDetails->product_id);
// print_r($image);
// exit();
require_once __DIR__ . '/../src/partials/header.php';
if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger">
        <?= $_SESSION['error']; ?>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif;
?>

<div class="container mt-5">
    <div class="row bg-light">
        <div class="col-md-5">
            <div class="product-image-box text-center">
                <img id="product-image" src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($image) ?>"
                    alt="<?= htmlspecialchars($productDetails->name) ?>" class="img-fluid rounded main-image">
            </div>
        </div>

        <div class="col-md-7">
            <h2 class="product-title"><?= htmlspecialchars($productDetails->name) ?></h2>
            <div class="rating-sold-container">
                <span class="star-filled">★</span>
                <span class="text-muted mr-1"><?= number_format($averageRating, 1) ?>(<?= $reviewCount ?>)</span>|
                <span class="sold-quantity pl-1">Đã bán <?= number_format($productDetails->sold_quantity) ?></span>
            </div>

            <div class="product-price-container">
                <?php
                $priceRange = $product->getMinMaxSalePriceByProductId($productDetails->product_id);

                if (!function_exists('applyDiscount')) {
                    function applyDiscount($price, $discountInfo)
                    {
                        if (!$discountInfo) return $price;

                        if ($discountInfo->discount_type === 'percentage') {
                            return round($price * (1 - $discountInfo->discount_value / 100));
                        } elseif ($discountInfo->discount_type === 'fixed') {
                            return max(0, $price - $discountInfo->discount_value * 1000);
                        }

                        return $price;
                    }
                }

                $minOriginalPrice = $priceRange['min'] ?? null;
                $maxOriginalPrice = $priceRange['max'] ?? null;

                if (!empty($discountInfo)) {
                    // Có khuyến mãi → áp dụng giá sau khuyến mãi
                    $minPrice = applyDiscount($minOriginalPrice, $discountInfo);
                    $maxPrice = applyDiscount($maxOriginalPrice, $discountInfo);
                } else {
                    // Không có khuyến mãi → giữ nguyên giá gốc
                    $minPrice = $minOriginalPrice;
                    $maxPrice = $maxOriginalPrice;
                }
                ?>

                <!-- Giá sau giảm -->
                <p class="product-price text-danger fw-bold" id="variant-price-display">
                    <?= number_format($minPrice, 0, ',', '.') ?>
                    <?= $minPrice != $maxPrice ? ' - ' . number_format($maxPrice, 0, ',', '.') : '' ?>đ
                </p>

                <!-- Giá gốc nếu có khuyến mãi -->
                <?php if (!empty($discountInfo)): ?>
                    <p class="product-old-price text-muted" id="variant-old-price-display" style="text-decoration: line-through;">
                        <?= number_format($minOriginalPrice, 0, ',', '.') ?>
                        <?= $minOriginalPrice != $maxOriginalPrice ? ' - ' . number_format($maxOriginalPrice, 0, ',', '.') : '' ?>đ
                    </p>
                <?php else: ?>
                    <p class="product-old-price text-muted" id="variant-old-price-display" style="display: none;"></p>
                <?php endif; ?>
            </div>

            <p class="product-description" style="white-space: pre-line;">
                <?= htmlspecialchars(str_replace('-', "\n-", $productDetails->description)) ?>
            </p>



            <form action="add_cart.php" method="POST">
                <input type="hidden" name="product_id" value="<?= $productDetails->product_id ?>">
                <input type="hidden" name="price" id="variant-price-input" value="">


                <div class="form-group">
                    <label><strong>Chọn màu:</strong></label>
                    <div class="color-options">
                        <?php foreach ($availableColors as $colorName): ?>
                            <button type="button" class="btn color-btn border border-secondary-subtle" data-value="<?= htmlspecialchars($colorName) ?>">
                                <?= htmlspecialchars($colorName) ?>
                            </button>
                        <?php endforeach; ?>
                        <input type="hidden" name="color" id="selected-color" required>
                    </div>
                </div>

                <div class="form-group mt-2">
                    <label><strong>Chọn kích thước:</strong></label>
                    <div class="size-options">
                        <?php foreach ($availableSizes as $sizeName): ?>
                            <button type="button" class="btn size-btn border border-secondary-subtle" data-value="<?= htmlspecialchars($sizeName) ?>">
                                <?= htmlspecialchars($sizeName) ?>
                            </button>
                        <?php endforeach; ?>
                        <input type="hidden" name="size" id="selected-size" required>
                    </div>
                </div>
                <style>
                    input[type=number]::-webkit-inner-spin-button,
                    input[type=number]::-webkit-outer-spin-button {
                        -webkit-appearance: none;
                        margin: 0;
                    }

                    input[type=number] {
                        -moz-appearance: textfield;
                    }
                </style>


                <div class="form-group mt-4">
                    <label for="quantity"><strong>Số lượng</strong></label>
                    <div class="quantity-box">
                        <button type="button" class="btn quantity-btn" id="decrease-qty">-</button>

                        <input type="number"
                            id="quantity"
                            class="quantity-value"
                            value="1"
                            min="1"
                            style="width: 40px; text-align: center;" />

                        <button type="button" class="btn quantity-btn" id="increase-qty">+</button>
                    </div>
                    <input type="hidden" name="quantity" id="quantity-input" value="1" />
                    <div id="stock-warning" style="color: red; display: none;"></div>

                    <p class="text-danger mt-2" id="stock-warning" style="display:none;"></p>
                    <p class="text-muted mt-1" id="variant-stock-display">Chọn màu và kích thước để xem tồn kho</p>

                </div>
                <?php if (isset($_SESSION['stock_error'])): ?>
                    <div class="alert alert-danger mt-3">
                        <?= $_SESSION['stock_error'] ?>
                    </div>
                    <?php unset($_SESSION['stock_error']); ?>
                <?php endif; ?>

                <button type="submit" id="add-to-cart-button" class="btn btn-success mt-3 w-100">Thêm vào giỏ hàng</button>
            </form>
        </div>
    </div>

    <!-- Phần đánh giá sản phẩm -->
    <div class="container py-5">
        <div class="review-summary bg-white p-4 rounded shadow-sm">
            <h3 class="mb-4">Đánh giá sản phẩm</h3>

            <!-- Đánh giá trung bình -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="d-flex align-items-center">
                    <span class="display-4 fw-bold text-warning"><?= number_format($averageRating, 1) ?></span>
                    <span class="h5 ms-2 text-muted">/5</span>
                </div>
                <div class="d-flex">
                    <?= str_repeat('<span class="text-warning">★</span>', floor($averageRating)) ?>
                    <?= ($averageRating - floor($averageRating)) >= 0.5 ? '<span class="text-warning">★</span>' : '' ?>
                    <?= str_repeat('<span class="text-muted">☆</span>', 5 - ceil($averageRating)) ?>
                </div>
            </div>

            <!-- Tổng số lượng đánh giá -->
            <p class="text-muted text-center"><?= $reviewCount ?> đánh giá</p>

            <!-- Biểu đồ phân bố đánh giá -->
            <div class="rating-distribution">
                <?php foreach ([5, 4, 3, 2, 1] as $star): ?>
                    <?php
                    $count = $review->getReviewCountByRating($productId, $star);
                    $percentage = $reviewCount > 0 ? ($count / $reviewCount) * 100 : 0;
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="star-label"><?= $star ?> ★</span>
                        <div class="progress w-75" style="height: 8px;">
                            <div class="progress-bar" role="progressbar" style="width: <?= $percentage ?>%;" aria-valuenow="<?= $percentage ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <span class="rating-number"><?= $count ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Danh sách đánh giá -->
        <div class="review-list mt-5">
            <h5 class="mb-3">Các đánh giá từ khách hàng</h5>
            <ul class="list-group">
                <?php foreach ($reviews as $review): ?>
                    <li class="list-group-item p-4 mb-3 rounded shadow-sm">
                        <div class="d-flex justify-content-between mb-2">
                            <strong class="fs-5"><?= htmlspecialchars($review->username) ?></strong>
                            <span class="badge bg-success text-white p-2">✔ Đã mua</span>
                        </div>
                        <div class="d-flex mb-2">
                            <?= str_repeat('<span class="text-warning">★</span>', $review->rating) ?>
                            <?= str_repeat('<span class="text-muted">☆</span>', 5 - $review->rating) ?>
                        </div>
                        <p class="review-text mb-3"><?= htmlspecialchars($review->review_text) ?></p>
                        <small class="text-muted"><?= date("F j, Y", strtotime($review->created_at)) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Nút tải thêm đánh giá -->
            <div class="text-center mt-3">
                <button id="load-more-reviews" class="btn btn-outline-primary px-4 py-2">Xem thêm đánh giá</button>
            </div>
        </div>
    </div>

</div>

<!-- CSS -->
<style>
    .product-price-container {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .product-price {
        font-size: 22px;
        font-weight: bold;
    }

    .product-old-price {
        font-size: 16px;
        color: #999;
        text-decoration: line-through;
    }

    .product-description {
        line-height: 1.1;
        /* hoặc thấp hơn tùy ý */
    }

    .review-summary {
        max-width: 800px;
        margin: 0 auto;
        background-color: #fff;
    }

    .review-summary h3 {
        font-size: 1.5rem;
    }

    .star-label {
        font-size: 1rem;
    }

    .progress-bar {
        background-color: #ff9800;
        /* Màu vàng cho thanh tiến độ */
    }

    .text-warning {
        color: #ff9800 !important;
    }

    .text-muted {
        color: #6c757d !important;
    }

    .list-group-item {
        border: 1px solid #ddd;
        background-color: #f8f9fa;
    }

    .review-text {
        font-size: 1rem;
        line-height: 1.6;
    }

    #load-more-reviews {
        font-size: 1rem;
        font-weight: 500;
        text-transform: uppercase;
    }

    .fs-5 {
        font-size: 1.25rem;
    }

    .display-4 {
        font-size: 3rem;
    }

    .badge {
        font-size: 0.9rem;
        font-weight: 400;
    }

    .progress {
        background-color: #f1f1f1;
        border-radius: 10px;
    }

    .progress-bar {
        border-radius: 10px;
    }

    h5 {
        font-size: 1.2rem;
        font-weight: bold;
    }

    .selected-btn {
        border: 2px solid #007bff;
        /* Viền màu xanh */
        background-color: #e9f7fe;
        /* Màu nền sáng khi chọn */
        color: #007bff;
        /* Màu chữ xanh */
    }
</style>

<!-- jQuery để xử lý các sự kiện tăng/giảm số lượng, chọn màu sắc và kích cỡ, tải đánh giá -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    $(document).ready(function() {
        let currentPage = 1;

        // Kiểm tra phần tử tồn tại trước khi thêm sự kiện
        if ($('#load-more-reviews').length) {
            $('#load-more-reviews').on('click', function() {
                currentPage++;
                $.ajax({
                    url: 'load_reviews.php',
                    method: 'GET',
                    data: {
                        page: currentPage,
                        product_id: <?= $productId ?>
                    },
                    success: function(response) {
                        if (response) {
                            $('#reviews-list').append(response);
                        } else {
                            $('#load-more-reviews').hide(); // Ẩn nút nếu không có thêm đánh giá
                        }
                    },
                    error: function() {
                        alert('Có lỗi khi tải thêm đánh giá.');
                    }
                });
            });
        }
        let maxStock = 0;

        function formatPrice(number) {
            return Number(number).toLocaleString('vi-VN');
        }
        // Khi người dùng chọn màu
        $('.color-btn').click(function() {
            var selectedColor = $(this).text().trim(); // Lấy màu đã chọn
            $('#selected-color').val(selectedColor); // Lưu màu vào input hidden
            var selectedProductId = "<?= addslashes($productDetails->product_id) ?>";
            // Cập nhật viền của nút màu đã chọn
            $('.color-btn').removeClass('selected-btn'); // Loại bỏ lớp 'selected-btn' khỏi tất cả các nút
            $(this).addClass('selected-btn'); // Thêm lớp 'selected-btn' vào nút được chọn
            var selectedSize = $('#selected-size').val().trim();

            // Gửi AJAX để thay đổi ảnh
            $.ajax({
                url: 'get_product_image.php',
                method: 'POST',
                data: {
                    product_id: selectedProductId,
                    color: selectedColor
                },
                success: function(response) {
                    console.log(response); // In ra phản hồi từ server
                    try {
                        const data = JSON.parse(response); // Kiểm tra phân tích JSON
                        if (data.image) {
                            $('#product-image').attr('src', '/lvtn/public/admin/uploads/product_variants/' + data.image);
                        }
                    } catch (e) {
                        console.error("Lỗi khi phân tích JSON:", e);
                    }
                },
                error: function() {
                    alert('Có lỗi khi tải ảnh sản phẩm.');
                }
            });

            if (selectedColor && selectedSize) {
                $.ajax({
                    url: 'get_variant_price.php',
                    method: 'POST',
                    data: {
                        product_id: selectedProductId,
                        color: selectedColor,
                        size: selectedSize
                    },
                    success: function(response) {
                        try {
                            const data = JSON.parse(response);
                            if (data.price) {
                                $('#variant-price-display').text(formatPrice(data.price) + 'đ');
                                $('#variant-price-input').val(data.price);

                                if (data.original_price > data.price) {
                                    $('#variant-old-price-display')
                                        .text(formatPrice(data.original_price) + 'đ')
                                        .show();
                                } else {
                                    $('#variant-old-price-display').hide();
                                }
                            }

                            if (typeof data.quantity_in_stock !== 'undefined') {
                                const inStock = data.quantity_in_stock;
                                const inCart = data.quantity_in_cart || 0;
                                const available = data.available_quantity || 0;

                                // ✅ Hiển thị chi tiết
                                $('#variant-stock-display').text(
                                    `Còn lại: ${inStock} sản phẩm (${inCart} trong giỏ hàng)`
                                );

                                // ✅ Cập nhật max cho input số lượng
                                $('#quantity-input').attr('max', available);
                                maxStock = available;

                                // Nếu số lượng hiện tại > max thì giảm lại
                                if (quantity > maxStock) {
                                    quantity = maxStock;
                                    updateQuantity();
                                }
                                if (available === 0) {
                                    $('#variant-stock-display').html(
                                        `<span class="text-danger">⚠️ Hết hàng (Bạn đã chọn ${inCart})</span>`
                                    );

                                    // Chặn nút submit hoặc form
                                    $('#add-to-cart-button').prop('disabled', true);
                                } else {
                                    $('#variant-stock-display').html(
                                        `Còn lại: <strong>${inStock}</strong> sản phẩm ` +
                                        `<span class="text-muted">(Giỏ hàng bạn đang có ${inCart})</span>`
                                    );

                                    $('#add-to-cart-button').prop('disabled', false);
                                }

                            }
                        } catch (e) {
                            console.error('Lỗi JSON:', e, response);
                        }
                    }


                });
            }

        });

        // Khi người dùng chọn kích cỡ
        $('.size-btn').click(function() {
            var selectedColor = $('#selected-color').val(); // Lấy màu đã chọn
            var selectedSize = $(this).text(); // Lấy kích cỡ đã chọn
            $('#selected-size').val(selectedSize); // Lưu kích cỡ vào input hidden
            var selectedProductId = "<?= addslashes($productDetails->product_id) ?>";

            // Cập nhật viền của nút kích cỡ đã chọn
            $('.size-btn').removeClass('selected-btn'); // Loại bỏ lớp 'selected-btn' khỏi tất cả các nút
            $(this).addClass('selected-btn'); // Thêm lớp 'selected-btn' vào nút được chọn


            // Nếu đã chọn cả màu và size thì gửi AJAX để thay đổi giá
            if (selectedColor && selectedSize) {
                $.ajax({
                    url: 'get_variant_price.php',
                    method: 'POST',
                    data: {
                        product_id: selectedProductId,
                        color: selectedColor,
                        size: selectedSize
                    },
                    success: function(response) {
                        try {
                            const data = JSON.parse(response);
                            if (data.price) {
                                $('#variant-price-display').text(formatPrice(data.price) + 'đ');
                                $('#variant-price-input').val(data.price);

                                if (data.original_price > data.price) {
                                    $('#variant-old-price-display')
                                        .text(formatPrice(data.original_price) + 'đ')
                                        .show();
                                } else {
                                    $('#variant-old-price-display').hide();
                                }
                            }

                            if (typeof data.quantity_in_stock !== 'undefined') {
                                const inStock = data.quantity_in_stock;
                                const inCart = data.quantity_in_cart || 0;
                                const available = data.available_quantity || 0;

                                // ✅ Hiển thị chi tiết
                                $('#variant-stock-display').text(
                                    `Còn lại: ${inStock} sản phẩm (${inCart} trong giỏ hàng)`
                                );

                                // ✅ Cập nhật max cho input số lượng
                                $('#quantity-input').attr('max', available);
                                maxStock = available;

                                // Nếu số lượng hiện tại > max thì giảm lại
                                if (quantity > maxStock) {
                                    quantity = maxStock;
                                    updateQuantity();
                                }
                                if (available === 0) {
                                    $('#variant-stock-display').html(
                                        `<span class="text-danger">⚠️ Hết hàng (Giỏ hàng bạn đang có ${inCart})</span>`
                                    );

                                    // Chặn nút submit hoặc form
                                    $('#add-to-cart-button').prop('disabled', true);
                                } else {
                                    $('#variant-stock-display').html(
                                        `Còn lại: <strong>${inStock}</strong> sản phẩm ` +
                                        `<span class="text-muted">(Giỏ hàng bạn đang có ${inCart})</span>`
                                    );

                                    $('#add-to-cart-button').prop('disabled', false);
                                }

                            }
                        } catch (e) {
                            console.error('Lỗi JSON:', e, response);
                        }
                    }


                });
            }
        });

        const decreaseBtn = document.getElementById("decrease-qty");
        const increaseBtn = document.getElementById("increase-qty");
        const quantityInputVisible = document.getElementById("quantity"); // input number
        const quantityInputHidden = document.getElementById("quantity-input"); // hidden input
        const stockWarning = document.getElementById("stock-warning");

        function updateQuantity(newQty) {
            if (newQty < 1) newQty = 1;
            if (typeof maxStock !== 'undefined' && maxStock && newQty > maxStock) {
                stockWarning.textContent = "⚠️ Số lượng vượt quá tồn kho!";
                stockWarning.style.display = "block";
                newQty = maxStock;
            } else {
                stockWarning.style.display = "none";
            }

            quantityInputVisible.value = newQty;
            quantityInputHidden.value = newQty;
        }

        // Kiểm tra nếu các phần tử tồn tại
        if (decreaseBtn && increaseBtn && quantityInputVisible && quantityInputHidden) {
            decreaseBtn.addEventListener("click", function() {
                let qty = parseInt(quantityInputVisible.value) || 1;
                updateQuantity(qty - 1);
            });

            increaseBtn.addEventListener("click", function() {
                let qty = parseInt(quantityInputVisible.value) || 1;

                // ✅ Chặn tăng vượt tồn kho ngay lập tức
                if (typeof maxStock !== 'undefined' && maxStock && qty >= maxStock) {
                    stockWarning.textContent = "⚠️ Số lượng tối đa bạn có thể mua là " + maxStock;
                    stockWarning.style.display = "block";
                    return; // Không cho tăng nữa
                }

                updateQuantity(qty + 1);
            });


            // Cho phép xóa và nhập dần (không ép giá trị ngay)
            quantityInputVisible.addEventListener("input", function() {
                const val = this.value;

                if (val === '') return; // Nếu đang xóa, chờ người dùng nhập tiếp

                const qty = parseInt(val);
                if (!isNaN(qty)) {
                    updateQuantity(qty);
                }
            });

            // Khi rời ô input → kiểm tra và sửa lại nếu trống hoặc sai
            quantityInputVisible.addEventListener("blur", function() {
                const val = parseInt(this.value);
                if (isNaN(val) || val < 1) {
                    updateQuantity(1);
                }
            });
        }



    });
</script>

<?php require_once __DIR__ . '/../src/partials/footer.php'; ?>