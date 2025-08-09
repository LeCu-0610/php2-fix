<h1>Thêm biến thể</h1>
<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="product_id" value="<?= isset($product_id) ? (int)$product_id : '' ?>">

    <div class="mb-3">
        <label for="color_id" class="form-label">Màu</label>
        <select name="color_id" id="color_id" class="form-control">
            <?php foreach ($colors as $color): ?>
                <option value="<?= $color['id'] ?>"><?= htmlspecialchars($color['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['color_id'])): ?><div class="text-danger"><?= htmlspecialchars($errors['color_id']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="size_id" class="form-label">Size</label>
        <select name="size_id" id="size_id" class="form-control">
            <?php foreach ($sizes as $size): ?>
                <option value="<?= $size['id'] ?>"><?= htmlspecialchars($size['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['size_id'])): ?><div class="text-danger"><?= htmlspecialchars($errors['size_id']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="quantity" class="form-label">Số lượng</label>
        <input type="text" class="form-control" id="quantity" name="quantity">
        <?php if (isset($errors['quantity'])): ?><div class="text-danger"><?= htmlspecialchars($errors['quantity']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="price" class="form-label">Giá</label>
        <input type="text" class="form-control" id="price" name="price">
        <?php if (isset($errors['price'])): ?><div class="text-danger"><?= htmlspecialchars($errors['price']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="image" class="form-label">Hình ảnh</label>
        <input type="file" class="form-control" id="image" name="image">
        <?php if (isset($errors['image'])): ?><div class="text-danger"><?= htmlspecialchars($errors['image']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="sku" class="form-label">SKU</label>
        <input type="text" class="form-control" id="sku" name="sku">
        <?php if (isset($errors['sku'])): ?><div class="text-danger"><?= htmlspecialchars($errors['sku']) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn btn-success">Thêm</button>
    <a href="/admin/products" class="btn btn-danger">Quay lại trang sản phẩm <i class="fa-solid fa-arrow-left"></i></a>
</form>

<script>
function generateSku() {
    const randSku = 'SKU' + Math.floor(Math.random() * 1000000);
    document.getElementById('sku').value = randSku;
}
document.addEventListener('DOMContentLoaded', function() { generateSku(); });
</script>


