<?php
// Start output buffering to capture content
ob_start();
?>

<br>
<div class="container-fluid">
    <div class="row">
        <!-- Menu lọc bên trái -->
        <div class="col-md-2">
            <h2 class="my-4" style="color: brown;">Bộ lọc</h2>
            <div class="mb-4">
                <!-- Lọc theo danh mục -->
                <div class="mb-3">
                    <form action="" method="GET">
                        <div class="mb-3">
                            <label class="form-label">Danh mục</label><br>
                            <input type="radio" name="category" value="" <?= !isset($_GET['category']) ? 'checked' : '' ?>> Tất cả danh mục<br>
                            <?php foreach ($categories as $category): ?>
                                <input type="radio" name="category" value="<?= $category['id'] ?>" <?= isset($_GET['category']) && $_GET['category'] == $category['id'] ? 'checked' : '' ?>> <?= htmlspecialchars($category['name']) ?><br>
                            <?php endforeach; ?>
                        </div>
                    
                    
                        <input type="submit" value="Lọc" class="btn btn-primary w-100">
                    </form>
                    
                </div>
            </div>
        </div>

        <div class="col-md-10">
            <div class="row" id="productList">
                <?php if(empty($products) || count($products) == 0): ?>
                    <div class="col-12">
                        <p class="text-center">Không có sản phẩm phù hợp với bộ lọc của bạn.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $index => $product): ?>
                        <div class="col-md-4 mt-3">
                            <div class="card shadow-sm rounded">
                                <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="card-img-top" style="height: 250px; object-fit: cover;">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($product['name']) ?></h5>
                                    <p class="card-text">Số lượng: <?= htmlspecialchars($product['quantity']) ?></p>
                                    <p class="card-text text-danger"><strong><?= number_format($product['price'], 0, ',', '.') ?> VND</strong></p>
                                    <a href="/products/detail/<?= $product['id'] ?>" class="btn btn-primary btn-sm w-100">Xem Chi Tiết</a>
                                </div>
                            </div>
                        </div>
                        <?php if (($index + 1) % 3 == 0): ?>
                            </div>
                            <div class="row mt-4">
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.container-fluid .col-md-2 {
    background-color: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
}

.container-fluid .col-md-2 h2 {
    font-size: 20px;
    font-weight: bold;
}

input[type="radio"] {
    margin-right: 10px;
}

label {
    margin-right: 20px;
    font-size: 14px;
}

#filterButton {
    background-color: brown;
    border-color: brown;
}

.mb-3 {
    margin-bottom: 15px;
}

.mb-4 {
    margin-bottom: 20px;
}
</style>

<?php
// Get the content and clean the buffer
$content = ob_get_clean();

// Include the master layout
include __DIR__ . '/layouts/master.php';
?>
