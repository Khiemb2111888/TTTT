<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Product;
use LVTN\Category;
use LVTN\User;

// Khởi tạo các đối tượng
$product = new Product($PDO);
$category = new Category($PDO);
$user = new user($PDO);
$users = $user->getUserById($_SESSION['user_id']);
$role = $users->role;
// Lấy danh sách sản phẩm
$products = $product->getAllProductsAdmin();
$categoryList = $category->getAllCategories(); // mỗi phần tử: ['id' => ..., 'name' => ...]
$categoryFilter = $_GET['category_id'] ?? '';

if (!empty($categoryFilter)) {
    $products = array_filter($products, function ($pro) use ($categoryFilter) {
        return $pro->category_id == $categoryFilter;
    });
}


require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<!-- Nội dung chính -->
<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex">
            <h5 class="m-auto" style="width:250px">Quản lý Sản Phẩm</h5>
            <a href="export_inventory.php<?= !empty($categoryFilter) ? '?category_id=' . urlencode($categoryFilter) : '' ?>"
                class="btn btn-success" style="width:250px">
                Xuất phiếu kho
            </a>


            <div class="container d-flex justify-content-end ">
                <form id="filterForm" class="d-flex gap-2 align-items-center" method="GET">
                    <label for="filter_category" class="form-label mb-0">Lọc theo danh mục:</label>
                    <select name="category_id" id="filter_category" class="form-select w-auto" onchange="this.form.submit()">
                        <option value="" <?= empty($_GET['category_id']) ? 'selected' : '' ?>>Tất cả</option>
                        <?php foreach ($categoryList as $cat): ?>
                            <option value="<?= $cat->category_id ?>"
                                <?= (isset($_GET['category_id']) && $_GET['category_id'] == $cat->category_id) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat->name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>

            </div>
        </div>
        <div class="card-body">
            <table id="productTable" class="table table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th class="col-id">Mã</th>
                        <th class="col-name">Tên Sản Phẩm</th>
                        <th class="col-quantity">Tồn kho</th>
                        <th class="col-status">Đã bán</th>
                        <th class="col-category">Danh mục</th>
                        <th class="col-actions">Chức năng</th>
                        <th class="col-edit">Cập nhật</th>
                        <th style="display: none;">Ngày tạo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" class="text-center">Không có sản phẩm nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $prod): ?>
                            <tr style="font-size:15px;">
                                <td><a href="product_detail.php?id=<?= $prod->product_id ?>"><?= htmlspecialchars($prod->product_id) ?></a></td>
                                <td class="col-name" title="<?= htmlspecialchars($prod->name) ?>">
                                    <?= mb_strimwidth(htmlspecialchars($prod->name), 0, 30, "...") ?>
                                </td>
                                <td><?= htmlspecialchars($prod->quantity) ?></td>
                                <td><?= htmlspecialchars($prod->sold_quantity) ?></td>
                                <td><?= htmlspecialchars($category->getCategoryNameById($prod->category_id)) ?></td>
                                <td>
                                    <a href="delete_product.php?id=<?= $prod->product_id ?>" class="btn btn-danger btn-sm" onclick="return confirm('Bạn có chắc muốn xoá sản phẩm này?')"><i class="fas fa-trash"></i></a>
                                </td>
                                <td>
                                    <a href="delete_product.php?id=<?= $prod->product_id ?>" class="btn btn-danger btn-sm" onclick="return confirm('Bạn có chắc muốn xoá sản phẩm này?')"><i class="fas fa-trash"></i></a>
                                    <button class="btn btn-warning btn-sm" data-toggle="modal" data-target="#editModal<?= $prod->product_id ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <!-- Modal -->
                                    <div class="modal fade" id="editModal<?= $prod->product_id ?>" tabindex="-1" role="dialog" aria-labelledby="editModalLabel<?= $prod->product_id ?>" aria-hidden="true">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="editModalLabel<?= $prod->product_id ?>">Cập nhật sản phẩm</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <form action="update_product.php" method="post">
                                                    <div class="modal-body">
                                                        <!-- Hidden: ID sản phẩm -->
                                                        <input type="hidden" name="product_id" value="<?= $prod->product_id ?>">

                                                        <!-- Tên sản phẩm -->
                                                        <div class="form-group">
                                                            <label for="productName"><strong>Tên sản phẩm</strong></label>
                                                            <input type="text" class="form-control" id="productName" name="name"
                                                                value="<?= htmlspecialchars($prod->name) ?>"
                                                                required autocomplete="off">
                                                        </div>

                                                        <!-- Mô tả -->
                                                        <div class="form-group">
                                                            <label for="productDescription"><strong>Mô tả</strong></label>
                                                            <textarea class="form-control" id="productDescription" name="description"
                                                                rows="4" required><?= htmlspecialchars($prod->description) ?></textarea>
                                                        </div>

                                                        <!-- Danh mục -->
                                                        <div class="form-group">
                                                            <label for="categorySelect"><strong>Danh mục</strong></label>
                                                            <select name="category_id" id="categorySelect" class="form-control" required>
                                                                <?php foreach ($category->getAllCategories() as $cat): ?>
                                                                    <option value="<?= $cat->category_id ?>"
                                                                        <?= $cat->category_id == $prod->category_id ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($cat->name) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                    </div>

                                                    <!-- Footer -->
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                                            <i class="fas fa-times mr-1"></i> Đóng
                                                        </button>
                                                        <button type="submit" class="btn btn-primary">
                                                            <i class="fas fa-save mr-1"></i> Lưu thay đổi
                                                        </button>
                                                    </div>
                                                </form>

                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="display: none;" data-order="<?= htmlspecialchars($prod->created_at) ?>">
                                    <?= htmlspecialchars($prod->created_at) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.datatables.net/1.10.21/js/jquery.dataTables.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>

<script>
    $(document).ready(function() {
        $('#productTable').DataTable({
            "order": [
                [5, "desc"]
            ],
            "columnDefs": [{
                "targets": 5,
                "visible": false,
                "searchable": false
            }]
        });
    });
</script>
</body>

</html>