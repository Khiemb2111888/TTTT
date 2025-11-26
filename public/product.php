<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Product;
use LVTN\Category;
use LVTN\Review;
use LVTN\Discount;

if (isset($_SESSION['user_id'])) {
    $_SESSION['customer_id'] = $_SESSION['user_id'];
}

// Khởi tạo đối tượng
$product = new Product($PDO);
$category = new Category($PDO);
$review = new Review($PDO);
$discount = new Discount($PDO);

// Lấy danh mục sản phẩm
$categories = $category->getAllCategories();
$selectedCategory = isset($_GET['category_id']) ? $_GET['category_id'] : null;

// Lấy sản phẩm theo danh mục
$products = $selectedCategory ? $product->getProductsByCategory($selectedCategory) : $product->getAllProducts();
// print_r($products);
// exit();
require_once __DIR__ . '/../src/partials/header.php';
?>

<div class="container mb-5">
    <div class="row">
        <!-- Danh mục sản phẩm -->
        <!-- Desktop (md trở lên): Dạng sidebar -->
        <div class="d-none d-md-block col-md-2">
            <div class="category-sidebar p-3 shadow-sm rounded">
                <h5 class="text-uppercase text-center fw-bold">Danh Mục</h5>
                <ul class="list-unstyled mt-3">
                    <li class="<?= !$selectedCategory ? 'active' : '' ?>">
                        <a href="product.php"><i class="fa fa-th-large"></i> Tất cả sản phẩm</a>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                        <li class="<?= $selectedCategory == $cat->category_id ? 'active' : '' ?>">
                            <a href="product.php?category_id=<?= $cat->category_id ?>">
                                <i class="fa fa-tag"></i> <?= html_escape($cat->name) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Mobile (sm và nhỏ hơn): Dạng hàng ngang cuộn -->
        <div class="d-block d-md-none mb-3">
            <div class="category-mobile-scroll d-flex overflow-auto gap-2 px-2 py-2">
                <a href="product.php" class="btn btn-outline-secondary <?= !$selectedCategory ? 'active' : '' ?>">
                    Tất cả
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="product.php?category_id=<?= $cat->category_id ?>"
                        class="btn btn-outline-secondary <?= $selectedCategory == $cat->category_id ? 'active' : '' ?>">
                        <?= html_escape($cat->name) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>


        <!-- Hiển thị danh sách sản phẩm -->
        <div class="col-md-10">
            <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-5 gx-2 gy-3">

                <?php if (empty($products)): ?>
                    <p class="text-center text-muted">Không có sản phẩm nào.</p>
                <?php else: ?>
                    <?php foreach ($products as $prod): ?>
                        <div class="col">
                            <a href="product_detail.php?id=<?= htmlspecialchars($prod->product_id) ?>" class="product-card text-decoration-none mx-0">

                                <div class="product-image-container">

                                    <?php
                                    // Lấy ảnh đầu tiên của sản phẩm
                                    $firstImage = $product->getFirstImageByProductId($prod->product_id)
                                    ?>
                                    <img src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($firstImage) ?>"
                                        class="product-image"
                                        alt="<?= htmlspecialchars($prod->name) ?>">

                                    <?php
                                    // Lấy mảng khuyến mãi cho sản phẩm
                                    $discounts    = $discount->getDiscountsByProduct($prod->product_id);
                                    $discountInfo = $discounts[0] ?? null;
                                    $priceRange = $product->getMinMaxSalePriceByProductId($prod->product_id);
                                    // Hàm tính giá sau khuyến mãi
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


                                    if (!empty($discountInfo)) {
                                        // Có khuyến mãi → áp dụng giá sau khuyến mãi
                                        $minPrice = $priceRange ? applyDiscount($priceRange['min'], $discountInfo) : null;
                                        $maxPrice = $priceRange ? applyDiscount($priceRange['max'], $discountInfo) : null;
                                    } else {
                                        // Không có khuyến mãi → giữ nguyên giá gốc
                                        $minPrice = $priceRange['min'] ?? null;
                                        $maxPrice = $priceRange['max'] ?? null;
                                    }

                                    ?>
                                    <?php if ($discountInfo): ?>
                                        <div class="discount-info">
                                            <div class="discount-badge">
                                                <?php if ($discountInfo->discount_type === 'percentage'): ?>
                                                    -<?= htmlspecialchars($discountInfo->discount_value) ?>%
                                                <?php else: /* fixed */ ?>
                                                    -<?= number_format($discountInfo->discount_value, 0, ',', '.') ?>K
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                </div>

                                <div class="product-info pt-0">
                                    <h6 class="product-title m-0"><?= htmlspecialchars($prod->name) ?></h6>
                                    <div class="product-price-container">
                                        <?php if ($priceRange): ?>
                                            <?php if ($minPrice == $maxPrice): ?>
                                                <!-- Giá cố định sau khuyến mãi -->
                                                <p class="product-price text-danger fw-bold mb-0">
                                                    <?= number_format($minPrice, 0, ',', '.') ?>đ
                                                </p>
                                                <?php if ($discountInfo): ?>
                                                    <p class="text-muted text-decoration-line-through small m-0">
                                                        <?= number_format($priceRange['min'], 0, ',', '.') ?>đ
                                                    </p>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <!-- Khoảng giá sau khuyến mãi -->
                                                <p class="product-price text-danger fw-bold mb-0">
                                                    <?= number_format($minPrice, 0, ',', '.') ?>đ
                                                </p>
                                                <?php if ($discountInfo): ?>
                                                    <p class="text-muted text-decoration-line-through small m-0">
                                                        <?= number_format($priceRange['min'], 0, ',', '.') ?>đ
                                                    </p>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="product-price text-muted">Chưa có giá</p>
                                        <?php endif; ?>
                                    </div>

                                    <?php
                                    // Số đã bán
                                    $soldQuantity = $prod->sold_quantity >= 1000
                                        ? number_format($prod->sold_quantity / 1000, 1, ',', '') . 'K+'
                                        : $prod->sold_quantity;

                                    // Đánh giá
                                    $averageRating = $review->getAverageRatingByProductId($prod->product_id);
                                    $reviewCount   = $review->getReviewCountByProductId($prod->product_id);
                                    ?>

                                    <div class="small text-muted d-flex align-items-center gap-1">
                                        <div class="star-rating" title="Đánh giá <?= number_format($averageRating, 1) ?> sao">
                                            <div class="star-rating-top" style="width: <?= ($averageRating / 5) * 100 ?>%">
                                                ★★★★★
                                            </div>
                                            <div class="star-rating-bottom">
                                                ★★★★★
                                            </div>
                                        </div>
                                        <span><?= number_format($averageRating, 1) ?> (<?= $reviewCount ?>) | Đã bán <?= $soldQuantity ?></span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>

                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    /* Sidebar danh mục */
    .category-sidebar {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 15px;
        width: max-content;
    }

    .category-sidebar h5 {
        font-weight: bold;
        color: #333;
    }

    .category-sidebar ul li {
        padding: 10px;
        transition: all 0.3s ease;
    }

    .category-sidebar ul li a {
        text-decoration: none;
        color: #555;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .category-sidebar ul li:hover,
    .category-sidebar ul li.active {
        background: rgb(54, 200, 61);
        color: white;
    }

    .category-sidebar ul li.active a {
        color: white;
    }


    .discount-badge {
        position: absolute;
        top: 0px;
        right: 0px;
        background-color: rgb(237, 195, 181);
        color: #ff5722;
        font-weight: bold;
        padding: 5px 10px;

        font-size: 14px;
        z-index: 10;
    }

    .category-mobile-scroll::-webkit-scrollbar {
        height: 4px;
    }

    .category-mobile-scroll::-webkit-scrollbar-thumb {
        background-color: #ccc;
        border-radius: 10px;
    }

    .category-mobile-scroll a.active {
        background-color: #0d6efd;
        color: #fff;
    }

    /* Sản phẩm */
    .product-card {

        background: white;
        border-radius: 0;
        overflow: hidden;
        transition: transform 0.3s ease, border 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        border: 1px solid rgb(219, 223, 219);
    }

    /* Hover có viền */
    .product-card:hover {
        border: 1px solid #ff5722;
        transform: scale(1.05);
        box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.2);
    }

    .product-info {
        padding: 10px;
    }

    /* Hình ảnh */
    .product-image-container {
        width: 100%;
        height: 200px;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f9f9f9;
        overflow: hidden;
        /* Đảm bảo ảnh không bị kéo ra ngoài khung */
    }

    .product-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 0;
        /* Giữ nguyên tỷ lệ của ảnh mà không bị biến dạng */
    }


    /* Tên sản phẩm tối đa 2 dòng */
    .product-title {
        font-size: 16px;
        color: #333;
        height: 40px;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    /* Giá sản phẩm */
    .product-price {
        font-size: 14px;
    }

    /* Số lượng đã bán */
    .rating-sold-container {
        display: flex;
        align-items: center;
        font-size: 14px;
        color: #333;
    }

    .star-rating {
        position: relative;
        display: inline-block;
        font-size: 14px;
        color: #ccc;
        /* màu xám sao nền */
        line-height: 1;
    }

    .star-rating-top {
        color: #f8ce0b;
        /* màu vàng sao đánh giá */
        position: absolute;
        z-index: 1;
        display: inline-block;
        overflow: hidden;
        white-space: nowrap;
        top: 0;
        left: 0;
    }

    .star-rating-bottom {
        z-index: 0;
    }


    .sold-quantity {
        color: #555;
        font-size: 14px;
    }

    .product-price-container {
        display: flex;
        align-items: center;
    }

    .product-price {
        font-size: 16px;
        /* Kích thước của giá mới */
        font-weight: bold;
        margin-right: 10px;
        /* Khoảng cách giữa giá mới và giá cũ */
    }

    .product-old-price {
        font-size: 14px;
        /* Kích thước của giá cũ */
        color: #999;
        /* Màu xám cho giá cũ */
        text-decoration: line-through;
        /* Gạch ngang giá cũ */
    }

    /* Responsive */
    @media (max-width: 1200px) {
        .row-cols-lg-5 .col {
            flex: 0 0 20%;
            max-width: 20%;
        }
    }

    @media (max-width: 992px) {
        .row-cols-md-4 .col {
            flex: 0 0 25%;
            max-width: 25%;
        }
    }

    @media (max-width: 768px) {
        .row-cols-sm-3 .col {
            flex: 0 0 33.33%;
            max-width: 33.33%;
        }
    }

    @media (max-width: 576px) {
        .row-cols-2 .col {
            flex: 0 0 50%;
            max-width: 50%;
        }
    }
</style>

<?php require_once __DIR__ . '/../src/partials/footer.php'; ?>