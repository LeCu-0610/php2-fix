<?php
// Start output buffering to capture content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Quản lí sản phẩm</h1>
    <a href="/admin/products/create" class="btn btn-success">
        <i class="fas fa-plus"></i> Thêm sản phẩm mới
    </a>
</div>

<div style="overflow-x: auto;">
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr class="text-center">
                <th>ID</th>
                <th>Tên</th>
                <th>Giá</th>
                <th>Hình Ảnh</th>
                <th>Biến Thể</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
                <tr class="align-middle text-center">
                    <td><?= htmlspecialchars($product['id']) ?></td>
                    <td><?= htmlspecialchars($product['name']) ?></td>
                    <td><?= number_format((float)$product['price'], 0, ',', '.') ?>₫</td>
                    <td><img src="http://localhost:8000/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" width="100"></td>
                    <td>
                        <a href="/admin/products/show_variant/<?= (int)$product['id'] ?>" class="btn btn-info btn-sm"><i class="fa-solid fa-eye"></i> Xem biến thể</a>
                    </td>
                    <td>
                        <a href="/admin/products/variants/create/<?= (int)$product['id'] ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Thêm biến thể</a> |
                        <a href="/admin/products/edit/<?= (int)$product['id'] ?>" class="btn btn-warning btn-sm"><i class="fa-solid fa-pen-to-square"></i></a> |
                        <a href="/admin/products/delete/<?= (int)$product['id'] ?>" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (isset($_SESSION['swal'])): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        Swal.fire({
            icon: "<?= $_SESSION['swal']['type'] ?>",
            title: "Thông báo",
            text: "<?= addslashes($_SESSION['swal']['message']) ?>",
            confirmButtonText: "OK"
        });
    </script>
    <?php unset($_SESSION['swal']); ?>
<?php endif; ?>

<?php
// Get the content and clean the buffer
$content = ob_get_clean();

// Include the admin layout
include __DIR__ . '/../../layouts/admin.php';
?>

