<?php 
$title = "Create Coupon";
require_once __DIR__ . '/../../layouts/admin.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Create New Coupon</h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="/admin/coupons">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="code">Coupon Code <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?= isset($errors['code']) ? 'is-invalid' : '' ?>" 
                                           id="code" name="code" value="<?= htmlspecialchars($code ?? '') ?>" 
                                           placeholder="e.g., SAVE20" required>
                                    <?php if (isset($errors['code'])): ?>
                                        <div class="invalid-feedback"><?= $errors['code'] ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="discount_type">Discount Type <span class="text-danger">*</span></label>
                                    <select class="form-control" id="discount_type" name="discount_type" required>
                                        <option value="percentage" <?= ($discount_type ?? '') === 'percentage' ? 'selected' : '' ?>>
                                            Percentage (%)
                                        </option>
                                        <option value="fixed" <?= ($discount_type ?? '') === 'fixed' ? 'selected' : '' ?>>
                                            Fixed Amount (VND)
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="discount">Discount Value <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control <?= isset($errors['discount']) ? 'is-invalid' : '' ?>" 
                                           id="discount" name="discount" value="<?= htmlspecialchars($discount ?? '') ?>" 
                                           min="1" step="0.01" required>
                                    <?php if (isset($errors['discount'])): ?>
                                        <div class="invalid-feedback"><?= $errors['discount'] ?></div>
                                    <?php endif; ?>
                                    <small class="form-text text-muted">
                                        For percentage: enter number (e.g., 20 for 20%). For fixed: enter amount in VND.
                                    </small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="usage_limit">Usage Limit <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control <?= isset($errors['usage_limit']) ? 'is-invalid' : '' ?>" 
                                           id="usage_limit" name="usage_limit" value="<?= htmlspecialchars($usage_limit ?? '') ?>" 
                                           min="1" required>
                                    <?php if (isset($errors['usage_limit'])): ?>
                                        <div class="invalid-feedback"><?= $errors['usage_limit'] ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="expiry_date">Expiry Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control <?= isset($errors['expiry_date']) ? 'is-invalid' : '' ?>" 
                                   id="expiry_date" name="expiry_date" value="<?= htmlspecialchars($expiry_date ?? '') ?>" 
                                   min="<?= date('Y-m-d') ?>" required>
                            <?php if (isset($errors['expiry_date'])): ?>
                                <div class="invalid-feedback"><?= $errors['expiry_date'] ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Create Coupon</button>
                            <a href="/admin/coupons" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
