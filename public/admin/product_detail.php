<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Product;
use LVTN\ProductVariant;
use LVTN\User;
use LVTN\Expense;

// Khởi tạo các đối tượng
$product = new Product($PDO);
$productVariant = new ProductVariant($PDO);
$user = new User($PDO);
$expense = new Expense($PDO);
$users = $user->getUserById($_SESSION['user_id']);
$role = $users->role;

// Lấy thông tin sản phẩm từ product_id
$product_id = $_GET['id'];
$productDetails = $product->getProductById($product_id);

// Lấy tất cả các biến thể của sản phẩm
$variants = $productVariant->getAllVariantsByProductId($product_id);

require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<!-- Nội dung chi tiết sản phẩm -->
<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex">
            <h5>Chi Tiết Sản Phẩm</h5>
            <div class="ml-auto">
                <button class="btn btn-light" data-toggle="modal" data-target="#addVariantModal">
                    <i class="fas fa-plus"></i> Nhập thêm
                </button>
                <div class="modal fade" id="addVariantModal" tabindex="-1" role="dialog" aria-labelledby="addVariantModalLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <form method="POST" action="add_variant.php" enctype="multipart/form-data" id="addVariantForm">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="addVariantModalLabel">Thêm Biến Thể Mới</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <!-- Chọn màu -->
                                    <div class="form-group">
                                        <label for="color">Màu</label>
                                        <input type="text" class="form-control" id="color" name="color" required>
                                    </div>

                                    <!-- Chọn kích thước -->
                                    <div class="form-group">
                                        <label for="size">Kích Thước</label>
                                        <input type="text" class="form-control" id="size" name="size" required>
                                    </div>

                                    <!-- Số lượng -->
                                    <div class="form-group">
                                        <label for="quantity">Số Lượng</label>
                                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                                    </div>

                                    <!-- Giá Nhập -->
                                    <div class="form-group">
                                        <label for="purchase_price">Giá Nhập</label>
                                        <input type="number" class="form-control" id="purchase_price" name="purchase_price" min="1" required>
                                    </div>

                                    <!-- Ảnh sản phẩm -->
                                    <div class="form-group" id="image-group">
                                        <label for="image">Hình Ảnh</label>
                                        <input type="file" class="form-control-file" id="image" name="image" accept="image/*" required>
                                    </div>

                                    <!-- Ẩn thông tin product_id -->
                                    <input type="hidden" name="product_id" value="<?= htmlspecialchars($product_id) ?>">

                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                                    <button type="submit" class="btn btn-primary">Lưu Biến Thể</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
        <div class="card-body">
            <h4 class="mb-4"><?= htmlspecialchars($productDetails->name) ?></h4>
            <table class="table table-bordered" id="variantTable">
                <thead class="thead-dark">
                    <tr>
                        <th>Màu</th>
                        <th>Kích Thước</th>
                        <th>Tồn kho</th>
                        <th>Giá Bán</th>
                        <th>Hình Ảnh</th>
                        <th><strong>Lịch sử nhập</strong></th> <!-- mới -->
                        <th>Chức Năng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($variants)): ?>
                        <tr>
                            <td colspan="7" class="text-center">Không có biến thể nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($variants as $variant): ?>
                            <tr>
                                <?php $variant->import_history = $expense->getAllImportDatesByVariant($variant->variant_id); ?>
                                <td><?= htmlspecialchars($variant->color) ?></td>
                                <td><?= htmlspecialchars($variant->size) ?></td>
                                <td><?= htmlspecialchars($variant->quantity_in_stock) ?></td>
                                <td><?= number_format($variant->sale_price, 0, ',', '.') ?> VND</td>
                                <td><img src="uploads/product_variants/<?= htmlspecialchars($variant->image) ?>" alt="<?= htmlspecialchars($variant->color) . ' ' . htmlspecialchars($variant->size) ?>" width="100"></td>
                                <td>
                                    <?php if (!empty($variant->import_history)): ?>
                                        <ul class="mb-0 pl-3">
                                            <?php foreach ($variant->import_history as $import): ?>
                                                <li>
                                                    <small class="text-secondary">Nhân viên: <strong><?= htmlspecialchars($import['staff_id']) ?></strong></small>
                                                    <br>
                                                    <?= date('d/m/Y H:i', strtotime($import['date'])) ?>:
                                                    <strong><?= $import['quantity'] ?></strong> cái –
                                                    <span class="text-muted"><?= number_format($import['price'], 0, ',', '.') ?> VND</span>
                                                </li>

                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <em>Chưa có nhập kho</em>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="#" class="btn btn-warning btn-sm edit-btn" data-variant-id="<?= $variant->variant_id ?>" data-sale-price="<?= $variant->sale_price ?>"><i class="fas fa-edit"></i></a>
                                    <a href="delete_variant.php?id=<?= $variant->variant_id ?>" class="btn btn-danger btn-sm" onclick="return confirm('Bạn có chắc muốn xoá biến thể này?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal chỉnh sửa giá bán -->
<div class="modal fade" id="editPriceModal" tabindex="-1" aria-labelledby="editPriceModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editPriceModalLabel">Chỉnh sửa Giá Bán</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editPriceForm" method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="salePrice">Giá Bán</label>
                        <input type="number" class="form-control" id="salePrice" name="sale_price" required>
                    </div>
                    <input type="hidden" id="variantId" name="variant_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                </div>
            </form>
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
        $('#variantTable').DataTable();
        $('.edit-btn').click(function() {
            var variantId = $(this).data('variant-id');
            var salePrice = $(this).data('sale-price');

            $('#variantId').val(variantId);
            $('#salePrice').val(salePrice);

            $('#editPriceModal').modal('show');
        });

        $('#editPriceForm').submit(function(e) {
            e.preventDefault();
            var variantId = $('#variantId').val();
            var salePrice = $('#salePrice').val();

            $.ajax({
                url: 'update_variant_price.php',
                type: 'POST',
                data: {
                    variant_id: variantId,
                    sale_price: salePrice
                },
                success: function(response) {
                    try {
                        if (typeof response === 'string') {
                            response = JSON.parse(response);
                        }

                        if (response.success) {
                            $('tr').each(function() {
                                var rowVariantId = $(this).find('.edit-btn').data('variant-id');
                                if (rowVariantId == variantId) {
                                    $(this).find('td:nth-child(5)').text(
                                        new Intl.NumberFormat('vi-VN').format(salePrice) + ' VND'
                                    );
                                }
                            });
                            $('#editPriceModal').modal('hide');
                            alert('Cập nhật giá bán thành công!');
                        } else {
                            alert('Cập nhật giá bán thất bại: ' + (response.error || 'Lỗi không xác định'));
                        }
                    } catch (e) {
                        alert('Lỗi khi xử lý phản hồi từ máy chủ: ' + e.message);
                    }
                }
            });
        });


        $('#color').on('input', function() {
            var color = $(this).val().trim();
            var productId = $('input[name="product_id"]').val();

            if (color === '') {
                $('#image').closest('.form-group').show();
                $('#image').prop('required', true);
                return;
            }

            $.post('check_variant_color.php', {
                color: color,
                product_id: productId
            }, function(response) {
                let data = {};
                try {
                    data = JSON.parse(response);
                } catch (e) {
                    console.error('Lỗi parse JSON:', e);
                }

                if (data.exists) {
                    $('#image').closest('.form-group').hide();
                    $('#image').prop('required', false);
                } else {
                    $('#image').closest('.form-group').show();
                    $('#image').prop('required', true);
                }
            });
        });
    });
</script>

</body>

</html>