<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Product;
use LVTN\ProductVariant;
use LVTN\User;
use LVTN\Expense;
use LVTN\Category;

$expense = new Expense($PDO);
$user = new User($PDO);
$product = new Product($PDO);
$productVariant = new ProductVariant($PDO);
$category = new Category($PDO);
$userole = $user->getUserById($_SESSION['user_id']);
$role = $userole->role;
$staffId = $user->getStaffIdByUserId($_SESSION['user_id']) ?? $_SESSION['user_id'];


// Thêm các biến thể sản phẩm
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lấy thông tin sản phẩm
    $name = $_POST['name'];
    $description = $_POST['description'];
    $category_id = $_POST['category_id'];
    if ($category_id === '__new__') {
        $newCategoryName = trim($_POST['new_category_name'] ?? '');
        if ($newCategoryName !== '') {
            $existing = $category->getByName($newCategoryName);
            if ($existing) {
                $category_id = $existing->category_id;
            } else {
                $category_id = $category->create($newCategoryName, '');
            }
        } else {
            $_SESSION['error'] = "Vui lòng nhập tên danh mục mới.";
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit();
        }
    }
    // Thêm sản phẩm vào bảng products
    $product_id = $product->addProduct($name, $description, $category_id);

    if ($product_id) {
        // Lặp qua từng biến thể
        $colors = $_POST['colors'];
        $sizes = $_POST['sizes']; // Sizes sẽ là chuỗi "S,M,L"
        $stocks = $_POST['stocks'];
        $prices = $_POST['variant_prices'];
        $images = $_FILES['variant_images']['name'];

        foreach ($colors as $index => $color) {
            // Xử lý hình ảnh
            $image = null;
            if ($_FILES['variant_images']['name'][$index]) {
                $image = $_FILES['variant_images']['name'][$index];
                $imageTmpPath = $_FILES['variant_images']['tmp_name'][$index];
                $imageExt = strtolower(pathinfo($image, PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];

                if (in_array($imageExt, $allowedExts)) {
                    $uniqueImageName = uniqid() . '.' . $imageExt;
                    $targetDir = __DIR__ . "/uploads/product_variants/";

                    if (!is_dir($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }

                    if (move_uploaded_file($imageTmpPath, $targetDir . $uniqueImageName)) {
                        $image = $uniqueImageName;
                    }
                }
            }

            $productVariant->addVariantImage($product_id, $color, $image);
            // Cắt chuỗi kích thước từ `sizes[]` thành các phần tử riêng biệt
            $sizesArray = explode(',', $sizes[$index]);
            $stocksArray = explode(',', $stocks[$index]);
            if (empty($stocksArray)) {
                $stocksArray = array_fill(0, count($sizesArray), $stocks[$index]);
            }
            // Lưu từng size vào bảng `product_variant`

            foreach ($sizesArray as $i => $size) {
                // Lấy số lượng tương ứng với size, nếu không có giá trị riêng cho size thì lấy số lượng chung
                $stock = isset($stocksArray[$i]) ? $stocksArray[$i] : $stocks[$index];
                $varianId = $productVariant->addVariant($product_id, $size, $color, $prices[$index], $stock);
                $expenseId = uniqid('EXP'); // Tạo ID chi phí
                $amount = $prices[$index] * $stock;

                $expense->create(
                    $expenseId,
                    'Nhập hàng',
                    $amount,
                    $staffId,
                    "Nhập biến thể màu $color - size $size - SL $stock - giá $prices[$index] cho sản phẩm ID $product_id",
                    $varianId

                );
            }
        }

        $_SESSION['success'] = "Thêm sản phẩm thành công!";
        header("Location: reception_staff.php"); // Chuyển hướng
        exit();
    } else {
        $_SESSION['error'] = "Có lỗi khi thêm sản phẩm!";
    }
}


// Lấy danh mục, màu sắc và kích thước có sẵn
$categories = $product->getCategories();
require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<div class="main-content my-5">
    <h2 class="text-center mb-4 text-uppercase">Nhập hàng</h2>
    <form action="" method="POST" enctype="multipart/form-data" class="bg-light p-5 shadow-sm rounded">
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="name">Tên Sản Phẩm</label>
                <input type="text" class="form-control" name="name" required placeholder="Nhập tên sản phẩm">
            </div>
        </div>
        <div class="form-group">
            <label for="description">Mô Tả</label>
            <textarea class="form-control" name="description" rows="4" required placeholder="Nhập mô tả sản phẩm"></textarea>
        </div>
        <div class="form-group">
            <label for="category_id">Danh Mục</label>
            <select class="form-control" name="category_id" id="category-select" required>
                <option value="">Chọn danh mục</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= htmlspecialchars($category->category_id) ?>"><?= htmlspecialchars($category->name) ?></option>
                <?php endforeach; ?>
                <option value="__new__">+ Nhập danh mục mới...</option>
            </select>
            <input type="text" class="form-control mt-2 d-none" id="new-category-input" name="new_category_name" placeholder="Nhập tên danh mục mới">
        </div>
        <h4 class="mt-4 mb-3 text-primary">Chọn Biến Thể</h4>
        <table class="table table-bordered table-striped">
            <thead class="thead-dark">
                <tr>
                    <th>Màu Sắc</th>
                    <th>Kích Thước</th>
                    <th>Số Lượng</th>
                    <th>Giá</th>
                    <th>Hình Ảnh</th>
                    <th>Hành Động</th>
                </tr>
            </thead>
            <tbody id="variant-table">
                <tr class="variant-row">
                    <td>
                        <input type="text" class="form-control" name="colors[]" placeholder="Nhập màu sắc" required>
                    </td>
                    <td>
                        <input type="text" class="form-control size-input" name="sizes[]" placeholder="Nhập kích thước(VD:S,M,L)" required>
                    </td>

                    <td>
                        <input type="text" class="form-control stock-input" name="stocks[]" placeholder="Nhập số lượng(VD:10,5,3)" required>
                        <div class="text-danger stock-error" style="font-size: 13px;"></div>
                    </td>
                    <td>
                        <input type="number" class="form-control" name="variant_prices[]" min="0" required>
                    </td>
                    <td>
                        <input type="file" class="form-control-file" name="variant_images[]">
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger remove-variant">Xóa</button>
                    </td>
                </tr>
            </tbody>
        </table>
        <button type="button" id="add-variant" class="btn btn-success mb-3">+ Thêm Biến Thể</button>

        <button type="submit" class="btn btn-primary mb-3">Thêm Sản Phẩm</button>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        // Thêm biến thể khi nhấn nút "Thêm Biến Thể"
        $("#add-variant").click(function() {
            var newRow = `<tr class="variant-row">
                <td>
                    <input type="text" class="form-control color-input" name="colors[]" placeholder="Nhập màu sắc" required>
                </td>

                <td>
                    <input type="text" class="form-control size-input" name="sizes[]" placeholder="Nhập kích thước(VD:S,M,L)" required>
                </td>

                <td>
                    <input type="text" class="form-control stock-input" name="stocks[]" placeholder="Nhập số lượng(VD:10,5,3)" required>
                    <div class="text-danger stock-error" style="font-size: 13px;"></div>
                </td>

                <td>
                    <input type="number" class="form-control" name="variant_prices[]" min="0" required>
                </td>

                <td>
                    <input type="file" class="form-control-file" name="variant_images[]">
                </td>

                <td>
                    <button type="button" class="btn btn-danger remove-variant">Xóa</button>
                </td>
            </tr>`;
            $("#variant-table").append(newRow);
        });

        // Xóa biến thể
        $(document).on("click", ".remove-variant", function() {
            $(this).closest("tr").remove();
        });

        // Kiểm tra dữ liệu khi gửi form
        $("form").submit(function(e) {
            var valid = true;

            $(".variant-row").each(function() {
                var sizeInput = $(this).find(".size-input").val().trim();
                var stockInput = $(this).find(".stock-input").val().trim();
                var errorDiv = $(this).find(".stock-error");

                var sizeArray = sizeInput.split(',').map(s => s.trim()).filter(s => s !== "");
                var stockArray = stockInput.split(',').map(s => s.trim()).filter(s => s !== "");

                var regex = /^\d+(?:,\d+)*$/;

                if (!regex.test(stockInput.replace(/\s+/g, ''))) {
                    errorDiv.text("Vui lòng nhập số hợp lệ, cách nhau bằng dấu phẩy (VD: 10,20,30)");
                    valid = false;
                    return false;
                }

                if (stockArray.length !== 1 && sizeArray.length !== stockArray.length) {
                    errorDiv.text("Số lượng kích thước (" + sizeArray.length + ") và tồn kho (" + stockArray.length + ") không khớp!");
                    valid = false;
                    return false;
                }


                errorDiv.text(""); // Xóa lỗi nếu hợp lệ
            });

            if (!valid) {
                e.preventDefault();
            }
        });

        $(document).on("input", ".size-input, .stock-input", function() {
            var row = $(this).closest(".variant-row");
            var sizeInput = row.find(".size-input").val().trim();
            var stockInput = row.find(".stock-input").val().trim();
            var errorDiv = row.find(".stock-error");

            var sizeArray = sizeInput.split(',').map(s => s.trim()).filter(s => s !== "");
            var stockArray = stockInput.split(',').map(s => s.trim()).filter(s => s !== "");

            // Chỉ kiểm tra khi người dùng đã nhập xong stock (không còn trống)
            if (stockInput !== "") {
                if (!/^\d+(?:,\d+)*$/.test(stockInput.replace(/\s+/g, ''))) {
                    errorDiv.text("Vui lòng nhập số hợp lệ, cách nhau bằng dấu phẩy (VD: 10,20,30)");
                    return;
                }

                if (stockArray.length !== 1 && sizeArray.length !== stockArray.length) {
                    errorDiv.text("Số lượng kích thước (" + sizeArray.length + ") và tồn kho (" + stockArray.length + ") không khớp.");
                    return;
                }
            }

            // Nếu không có lỗi
            errorDiv.text("");
        });

        document.getElementById("category-select").addEventListener("change", function() {
            const input = document.getElementById("new-category-input");
            if (this.value === "__new__") {
                input.classList.remove("d-none");
                input.required = true;
            } else {
                input.classList.add("d-none");
                input.required = false;
                input.value = "";
            }
        });

    });
</script>



</body>

</html>