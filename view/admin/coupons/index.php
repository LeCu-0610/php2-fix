<?php 
$title = "Coupon Management";
require_once __DIR__ . '/../../layouts/admin.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Coupon Management</h2>
                <a href="/admin/coupons/create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Coupon
                </a>
            </div>
            
            <?php if (!empty($coupons)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead class="thead-dark">
                            <tr>
                                <th>ID</th>
                                <th>Code</th>
                                <th>Discount</th>
                                <th>Type</th>
                                <th>Expiry Date</th>
                                <th>Usage</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($coupons as $coupon): ?>
                                <tr>
                                    <td><?= $coupon['id'] ?></td>
                                    <td><code><?= htmlspecialchars($coupon['code']) ?></code></td>
                                    <td>
                                        <?php if ($coupon['discount_type'] === 'percentage'): ?>
                                            <?= $coupon['discount'] ?>%
                                        <?php else: ?>
                                            <?= number_format($coupon['discount'], 0, ',', '.') ?> VND
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $coupon['discount_type'] === 'percentage' ? 'info' : 'success' ?>">
                                            <?= ucfirst($coupon['discount_type']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $expiry = new DateTime($coupon['expiry_date']);
                                        $now = new DateTime();
                                        $isExpired = $expiry < $now;
                                        ?>
                                        <span class="<?= $isExpired ? 'text-danger' : 'text-success' ?>">
                                            <?= $expiry->format('d/m/Y') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= $coupon['used_count'] ?? 0 ?> / <?= $coupon['usage_limit'] ?>
                                        <?php if (($coupon['used_count'] ?? 0) >= $coupon['usage_limit']): ?>
                                            <span class="badge badge-danger">Full</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $coupon['is_active'] ? 'success' : 'secondary' ?>">
                                            <?= $coupon['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="/admin/coupons/<?= $coupon['id'] ?>" 
                                               class="btn btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="/admin/coupons/<?= $coupon['id'] ?>/edit" 
                                               class="btn btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="/admin/coupons/<?= $coupon['id'] ?>/delete" 
                                               class="btn btn-danger" title="Delete"
                                               onclick="return confirm('Delete this coupon?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    <h4>No coupons found!</h4>
                    <p>Create your first coupon to offer discounts to customers.</p>
                    <a href="/admin/coupons/create" class="btn btn-primary">Create Coupon</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
