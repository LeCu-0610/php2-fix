<?php 
$title = "Coupon Details";
require_once __DIR__ . '/../../layouts/admin.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Coupon Details</h4>
                    <div>
                        <a href="/admin/coupons/<?= $coupon['id'] ?>/edit" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="/admin/coupons" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Coupon Code:</strong></td>
                                    <td><code class="bg-light p-2"><?= htmlspecialchars($coupon['code']) ?></code></td>
                                </tr>
                                <tr>
                                    <td><strong>Discount:</strong></td>
                                    <td>
                                        <?php if ($coupon['discount_type'] === 'percentage'): ?>
                                            <span class="badge badge-info badge-lg"><?= $coupon['discount'] ?>%</span>
                                        <?php else: ?>
                                            <span class="badge badge-success badge-lg">
                                                <?= number_format($coupon['discount'], 0, ',', '.') ?> VND
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Type:</strong></td>
                                    <td><?= ucfirst($coupon['discount_type']) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <span class="badge badge-<?= $coupon['is_active'] ? 'success' : 'secondary' ?>">
                                            <?= $coupon['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Usage:</strong></td>
                                    <td>
                                        <?= $coupon['used_count'] ?? 0 ?> / <?= $coupon['usage_limit'] ?>
                                        <?php 
                                        $usage_percentage = ($coupon['usage_limit'] > 0) ? 
                                            (($coupon['used_count'] ?? 0) / $coupon['usage_limit'] * 100) : 0;
                                        ?>
                                        <div class="progress mt-1" style="height: 20px;">
                                            <div class="progress-bar <?= $usage_percentage >= 100 ? 'bg-danger' : 'bg-primary' ?>" 
                                                 style="width: <?= min(100, $usage_percentage) ?>%">
                                                <?= round($usage_percentage, 1) ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Expiry Date:</strong></td>
                                    <td>
                                        <?php 
                                        $expiry = new DateTime($coupon['expiry_date']);
                                        $now = new DateTime();
                                        $isExpired = $expiry < $now;
                                        ?>
                                        <span class="<?= $isExpired ? 'text-danger' : 'text-success' ?>">
                                            <?= $expiry->format('d/m/Y') ?>
                                            <?php if ($isExpired): ?>
                                                <i class="fas fa-exclamation-triangle"></i> Expired
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Created:</strong></td>
                                    <td>
                                        <?php if (isset($coupon['created_at'])): ?>
                                            <?= (new DateTime($coupon['created_at']))->format('d/m/Y H:i') ?>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Last Updated:</strong></td>
                                    <td>
                                        <?php if (isset($coupon['updated_at'])): ?>
                                            <?= (new DateTime($coupon['updated_at']))->format('d/m/Y H:i') ?>
                                        <?php else: ?>
                                            <span class="text-muted">Never</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <?php if ($usage_percentage >= 100): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i>
                            This coupon has reached its usage limit and can no longer be used.
                        </div>
                    <?php elseif ($isExpired): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-clock"></i>
                            This coupon has expired and can no longer be used.
                        </div>
                    <?php elseif (!$coupon['is_active']): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-pause-circle"></i>
                            This coupon is currently inactive.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            This coupon is active and ready to use.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
