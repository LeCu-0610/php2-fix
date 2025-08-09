<?php
// Start output buffering to capture content
ob_start();
?>

<div class="hero-section bg-primary text-white py-5 mb-5">
    <div class="container text-center">
        <h1 class="display-4">Chào mừng đến với Shop Online</h1>
        <p class="lead">Khám phá những sản phẩm tuyệt vời với giá cả hợp lý</p>
        <a href="/products" class="btn btn-light btn-lg">
            <i class="fas fa-shopping-bag"></i> Xem sản phẩm
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <h2 class="text-center mb-4">Sản phẩm nổi bật</h2>
    </div>
</div>

<?php if (isset($products) && !empty($products)): ?>
<div class="row">
    <?php foreach ($products as $product): ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <img src="<?= htmlspecialchars($product['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($product['name']) ?>" style="height: 250px; object-fit: cover;">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title"><?= htmlspecialchars($product['name']) ?></h5>
                    <p class="card-text flex-grow-1"><?= htmlspecialchars(substr($product['description'], 0, 100)) ?>...</p>
                    <div class="mt-auto">
                        <p class="card-text"><strong class="text-danger"><?= number_format($product['price'], 0, ',', '.') ?> VND</strong></p>
                        <a href="/products/detail/<?= $product['id'] ?>" class="btn btn-primary w-100">Xem chi tiết</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="row">
    <div class="col-12 text-center">
        <p>Không có sản phẩm nào để hiển thị.</p>
        <a href="/products" class="btn btn-primary">Xem tất cả sản phẩm</a>
    </div>
</div>
<?php endif; ?>

<div class="row mt-5">
    <div class="col-md-4 text-center">
        <div class="feature-box p-4">
            <i class="fas fa-shipping-fast fa-3x text-primary mb-3"></i>
            <h4>Giao hàng nhanh</h4>
            <p>Giao hàng trong 24h với dịch vụ chuyển phát nhanh</p>
        </div>
    </div>
    <div class="col-md-4 text-center">
        <div class="feature-box p-4">
            <i class="fas fa-shield-alt fa-3x text-success mb-3"></i>
            <h4>Bảo hành chất lượng</h4>
            <p>Cam kết chất lượng sản phẩm với chính sách bảo hành tốt nhất</p>
        </div>
    </div>
    <div class="col-md-4 text-center">
        <div class="feature-box p-4">
            <i class="fas fa-headset fa-3x text-warning mb-3"></i>
            <h4>Hỗ trợ 24/7</h4>
            <p>Đội ngũ chăm sóc khách hàng luôn sẵn sàng hỗ trợ bạn</p>
        </div>
    </div>
</div>

<style>
.hero-section {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
}

.feature-box {
    background: #f8f9fa;
    border-radius: 10px;
    transition: transform 0.3s;
}

.feature-box:hover {
    transform: translateY(-5px);
}

.card {
    transition: transform 0.3s, box-shadow 0.3s;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}
</style>

<?php
// Get the content and clean the buffer
$content = ob_get_clean();

// Include the master layout
include __DIR__ . '/layouts/master.php';
?>