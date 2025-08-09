<?php
// Start output buffering to capture content
ob_start();
?>

<div class="container mt-4">
    <h2>Chi tiết đơn hàng</h2>
    
    <?php if (isset($order) && !empty($order)): ?>
        <div class="card">
            <div class="card-header">
                <h5>Đơn hàng #<?= htmlspecialchars($order['id']) ?></h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Khách hàng:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                        <p><strong>Số điện thoại:</strong> <?= htmlspecialchars($order['phone']) ?></p>
                        <p><strong>Địa chỉ giao hàng:</strong> <?= htmlspecialchars($order['shipping_address']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Ngày đặt:</strong> <?= htmlspecialchars($order['created_at']) ?></p>
                        <p><strong>Trạng thái:</strong> 
                            <span class="badge bg-<?= $order['status'] === 'completed' ? 'success' : ($order['status'] === 'pending' ? 'warning' : 'danger') ?>">
                                <?= htmlspecialchars($order['status']) ?>
                            </span>
                        </p>
                        <p><strong>Phương thức thanh toán:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
                        <p><strong>Tổng tiền:</strong> <?= number_format($order['total_price'], 0, ',', '.') ?> VND</p>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            <p>Không tìm thấy thông tin đơn hàng.</p>
        </div>
    <?php endif; ?>
    
    <div class="mt-3">
        <a href="/orders" class="btn btn-primary">Quay lại danh sách đơn hàng</a>
    </div>
</div>

<?php
// Get the content and clean the buffer
$content = ob_get_clean();

// Include the master layout
include __DIR__ . '/layouts/master.php';
?>
