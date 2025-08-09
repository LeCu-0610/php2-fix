<?php 
$title = "Favorites";
require_once __DIR__ . '/../layouts/master.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <h2>My Favorites</h2>
            
            <?php if (!empty($favorites)): ?>
                <div class="row">
                    <?php foreach ($favorites as $favorite): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card">
                                <img src="<?= htmlspecialchars($favorite['image'] ?? '/images/no-image.png') ?>" 
                                     class="card-img-top" alt="<?= htmlspecialchars($favorite['product_name']) ?>" 
                                     style="height: 200px; object-fit: cover;">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($favorite['product_name']) ?></h5>
                                    <p class="card-text text-primary">
                                        <?= number_format($favorite['price'], 0, ',', '.') ?> VND
                                    </p>
                                    <div class="btn-group w-100">
                                        <a href="/products/detail/<?= $favorite['product_id'] ?>" 
                                           class="btn btn-primary">View Product</a>
                                        <a href="/favorites/delete/<?= $favorite['id'] ?>" 
                                           class="btn btn-outline-danger"
                                           onclick="return confirm('Remove from favorites?')">
                                            <i class="fas fa-heart-broken"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="text-center mt-4">
                    <a href="/favorites/clearAll" class="btn btn-danger" 
                       onclick="return confirm('Clear all favorites?')">
                        Clear All Favorites
                    </a>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    <h4>No favorites yet!</h4>
                    <p>Start browsing products and add them to your favorites.</p>
                    <a href="/products" class="btn btn-primary">Browse Products</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
