<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Product;
use LVTN\Category;
use LVTN\Review;
use LVTN\Discount;

$product = new Product($PDO);
$category = new Category($PDO);
$review = new Review($PDO);
$discount = new Discount($PDO);

$categories = $category->getAllCategories();
$bestSellers = $product->getTopSellingProductsInLast30Days(8);
$newArrivals = $product->getNewArrivals(8);
if (isset($_SESSION['user_id'])) {
    $availableVouchers = $discount->getAvailableDiscountsForCustomer($_SESSION['user_id']);
} else {
    $availableVouchers = $discount->getActivePromotionsForAllOrCustomer();
}

// echo '<pre>';
// print_r($bestSellers);
// echo '</pre>';
// exit;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['discount_id'])) {
    if (!isset($_SESSION['user_id'])) {
        die('Bạn cần đăng nhập để nhận voucher.');
    }
    if (isset($_POST['discount_id'])) {
        $promoId = $_POST['discount_id'];
        $discount->claimDiscount($userId, $promoId);
        echo "Chúc mừng! Bạn đã nhận được voucher.";
        header("Location: vouchers.php");
        exit();
    }
}

require_once __DIR__ . '/../src/partials/header.php';
?>

<style>
    .carousel-inner img {
        height: 650px;
        object-fit: cover;
    }

    .carousel-item {
        min-height: 650px;
    }
</style>

<div id="mainCarousel" class="carousel slide carousel-fade " data-bs-ride="carousel" data-bs-interval="3000">
    <div class="carousel-inner">
        <div class="carousel-item active">
            <img src="/lvtn/public/assets/img/banner1.jpg" class="d-block w-100" alt="Banner 1">
        </div>
        <div class="carousel-item">
            <img src="/lvtn/public/assets/img/banner2.jpg" class="d-block w-100" alt="Banner 2">
        </div>
        <div class="carousel-item">
            <img src="/lvtn/public/assets/img/banner3.jpg" class="d-block w-100" alt="Banner 3">
        </div>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#mainCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#mainCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>

<style>
    /* body {
        background-color: #cee2ff;
    } */
    .bg-voucher {
        background-color: #cee2ff;
    }

    .voucher-list {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
    }

    .bg-voucher {
        background-color: #cee2ff
    }

    .voucher-card {
        flex: 1 1 calc(25% - 20px);
        background: #fff;
        border: 1px solid #eee;
        border-left: 6px solid #0d6efd;
        border-radius: 10px;
        padding: 15px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.3s;
    }

    .voucher-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .voucher-discount {
        font-size: 26px;
        font-weight: bold;
        color: #dc3545;
        text-align: center;
    }

    .voucher-info h5 {
        margin: 10px 0 5px;
        font-size: 18px;
        color: #0d6efd;
    }

    .voucher-dates {
        font-size: 14px;
        color: #555;
    }

    .voucher-btn {
        text-align: right;
        margin-top: 10px;
    }
</style>
<!-- Sản phẩm mới -->
<div class=" pb-5">
    <div class="container">
        <h3 class=" py-4 fw-bold text-center">SẢN PHẨM MỚI</h3>
        <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-4 g-3">
            <?php foreach ($newArrivals as $prod): ?>
                <?= renderProductCard($prod, $product, $discount, $review) ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<div class="bg-voucher pb-5">
    <div class="container">
        <h3 class="py-4 fw-bold text-center">Khuyến mãi</h3>

        <?php if (!empty($availableVouchers)): ?>
            <div class="row g-3">
                <?php foreach ($availableVouchers as $voucher): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <div class="voucher-card h-100">
                            <div class="voucher-discount">
                                <?= $voucher->discount_type === 'percentage'
                                    ? $voucher->discount_value . '%'
                                    : number_format($voucher->discount_value * 1000, 0, ',', '.') . 'đ'; ?>
                            </div>
                            <div class="voucher-info">
                                <h5><?= htmlspecialchars($voucher->discount_name) ?></h5>
                                <div class="voucher-dates">
                                    <strong>Hiệu lực:</strong>
                                    <?php if ($voucher->start_date && $voucher->end_date): ?>
                                        <?= 'Từ ' . date('d/m/Y H:i:s', strtotime($voucher->start_date)) . ' đến ' . date('d/m/Y H:i:s', strtotime($voucher->end_date)) ?>
                                    <?php else: ?>
                                        Có hiệu lực ngay lập tức.
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="voucher-btn">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <form action="vouchers.php" method="post">
                                        <input type="hidden" name="discount_id" value="<?= $voucher->discount_id ?>">
                                        <button type="submit" class="btn btn-success btn-sm">Nhận</button>
                                    </form>
                                <?php else: ?>
                                    <a href="/lvtn/public/login.php" class="btn btn-outline-secondary btn-sm">
                                        <i class="fa fa-sign-in-alt me-1"></i> Đăng nhập để nhận
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="alert alert-info">Không có voucher nào để nhận.</p>
        <?php endif; ?>
    </div>
</div>
<div class="container my-5">


    <!-- Bán chạy (cuộn ngang) -->
    <h3 class="my-4 fw-bold text-center">SẢN PHẨM CHẠY NHẤT</h3>
    <div class="carousel-scroll-container">
        <div class="carousel-scroll-track" id="carouselBestSellers">
            <?php foreach (array_merge($bestSellers, $bestSellers) as $prod): ?>
                <?= renderProductCard($prod, $product, $discount, $review, true) ?>
            <?php endforeach; ?>
        </div>
    </div>

</div>


<?php
require_once __DIR__ . '/../src/partials/footer.php';

function renderProductCard($prod, $product, $discount, $review, $isCarousel = false)
{
    $firstImage = $product->getFirstImageByProductId($prod->product_id);
    $discounts = $discount->getDiscountsByProduct($prod->product_id);
    $discountInfo = $discounts[0] ?? null;
    $priceRange = $product->getMinMaxSalePriceByProductId($prod->product_id);

    $minPrice = $priceRange['min'] ?? null;
    $maxPrice = $priceRange['max'] ?? null;

    if ($discountInfo) {
        $minPrice = applyDiscount($minPrice, $discountInfo);
        $maxPrice = applyDiscount($maxPrice, $discountInfo);
    }

    $soldQuantity = $prod->sold_quantity >= 1000
        ? number_format($prod->sold_quantity / 1000, 1, ',', '') . 'K+'
        : $prod->sold_quantity;

    $averageRating = $review->getAverageRatingByProductId($prod->product_id);
    $reviewCount = $review->getReviewCountByProductId($prod->product_id);

    ob_start();
?>
    <div class="<?= $isCarousel ? 'carousel-scroll-item' : 'col' ?>">
        <a href="product_detail.php?id=<?= $prod->product_id ?>" class="text-decoration-none">
            <div class="card h-100 border-0 shadow-sm">
                <div class="position-relative">
                    <img src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($firstImage) ?>" class="card-img-top" alt="<?= htmlspecialchars($prod->name) ?>" style="height: 200px; object-fit: cover;">
                    <?php if ($discountInfo): ?>
                        <span class="badge bg-danger position-absolute top-0 start-0 m-1">
                            <?= $discountInfo->discount_type === 'percentage'
                                ? '-' . $discountInfo->discount_value . '%'
                                : '-' . number_format($discountInfo->discount_value, 0, ',', '.') . 'K' ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="card-body p-2">
                    <h6 class="card-title text-dark text-truncate-2 mb-1"><?= htmlspecialchars($prod->name) ?></h6>

                    <div class="text-danger fw-bold">
                        <?= number_format($minPrice, 0, ',', '.') ?>đ
                        <?php if ($discountInfo): ?>
                            <span class="text-muted text-decoration-line-through small">
                                <?= number_format($priceRange['min'], 0, ',', '.') ?>đ
                            </span>
                        <?php endif; ?>
                    </div>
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
            </div>
        </a>
    </div>
<?php
    return ob_get_clean();
}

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
?>

<style>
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

    .text-truncate-2 {
        font-size: 16px;
        color: #333;
        height: 40px;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .carousel-scroll-container {
        overflow: hidden;
        position: relative;
        width: 100%;
    }

    .carousel-scroll-track {
        display: flex;
        transition: transform 0.5s ease-in-out;
        will-change: transform;
    }

    .carousel-scroll-item {
        flex: 0 0 25%;
        box-sizing: border-box;
        padding: 10px;
        min-width: 25%;
    }



    @media (max-width: 768px) {
        .carousel-scroll-item {
            flex: 0 0 50%;
            min-width: 50%;
        }
    }
</style>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const track = document.getElementById("carouselBestSellers");
        const items = track.children;
        const totalItems = items.length;
        const itemWidth = items[0].offsetWidth;
        let position = 0;

        function slideNext() {
            position++;
            track.style.transition = "transform 0.5s ease-in-out";
            track.style.transform = `translateX(-${position * itemWidth}px)`;

            if (position >= totalItems / 2) {
                setTimeout(() => {
                    track.style.transition = "none";
                    position = 0;
                    track.style.transform = `translateX(0px)`;
                }, 500);
            }
        }

        setInterval(slideNext, 3000);
    });
</script>