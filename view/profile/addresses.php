<?php 
$title = "My Addresses";
require_once __DIR__ . '/../layouts/master.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>My Addresses</h2>
                <a href="/addresses/create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Address
                </a>
            </div>
            
            <?php if (!empty($addresses)): ?>
                <div class="row">
                    <?php foreach ($addresses as $address): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <?= htmlspecialchars($address['full_name']) ?>
                                        <?php if (isset($address['is_default']) && $address['is_default']): ?>
                                            <span class="badge badge-primary">Default</span>
                                        <?php endif; ?>
                                    </h5>
                                    <p class="card-text">
                                        <i class="fas fa-phone"></i> <?= htmlspecialchars($address['phone']) ?><br>
                                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($address['address']) ?>
                                    </p>
                                    <div class="btn-group">
                                        <a href="/addresses/<?= $address['id'] ?>/edit" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="/addresses/<?= $address['id'] ?>/delete" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Delete this address?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    <h4>No addresses saved!</h4>
                    <p>Add your first address to make checkout faster.</p>
                    <a href="/addresses/create" class="btn btn-primary">Add Address</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
