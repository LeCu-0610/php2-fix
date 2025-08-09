<h1>Chi tiết biến thể <?= htmlspecialchars($product['name']) ?></h1>

<a href="/admin/products" class="btn btn-primary mb-3">Quay lại trang sản phẩm <i class="fa-solid fa-arrow-left"></i></a>

<div style="overflow-x: auto;">
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Màu sắc</th>
                <th>Size</th>
                <th>Số lượng</th>
                <th>Giá</th>
                <th>SKU</th>
                <th>Hình Ảnh</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($variants as $variant): ?>
                <tr>
                    <td><?= htmlspecialchars($variant['id']) ?></td>
                    <td><?= htmlspecialchars($variant['color_name']) ?></td>
                    <td><?= htmlspecialchars($variant['size_name']) ?></td>
                    <td><?= htmlspecialchars($variant['quantity']) ?></td>
                    <td><?= htmlspecialchars($variant['price']) ?></td>
                    <td><?= htmlspecialchars($variant['sku']) ?></td>
                    <td><img src="http://localhost:8000/<?= htmlspecialchars($variant['image']) ?>" alt="<?= htmlspecialchars($variant['sku']) ?>" width="100"></td>
                    <td>
                        <a href="/admin/products/variants/edit/<?= (int)$variant['id'] ?>" class="btn btn-warning btn-sm"><i class="fa-solid fa-pen-to-square"></i></a> |
                        <a href="/admin/products/variants/delete/<?= (int)$variant['id'] ?>" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if (isset($_SESSION['swal'])): ?>
    <script>
        Swal.fire({ icon: "<?= $_SESSION['swal']['type'] ?>", title: "Thông báo", text: "<?= addslashes($_SESSION['swal']['message']) ?>", confirmButtonText: "OK" });
    </script>
    <?php unset($_SESSION['swal']); ?>
<?php endif; ?>


