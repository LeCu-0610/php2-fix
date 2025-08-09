<?php
// Start output buffering to capture content
ob_start();
?>

<div class="success-page">
    <div class="container text-center">
        <div class="errors-icon">
            <i class="fas fa-times-circle"></i>
        </div>
        <h1 class="mt-4">Thanh toán không thành công!</h1>
        <p class="mt-3"><?php echo isset($message) ? htmlspecialchars($message) : 'Đã có lỗi xảy ra trong quá trình thanh toán.' ?></p>
        <div class="mt-3">
            <a href="/" class="btn btn-primary"><i class="fa-solid fa-house"></i> Quay lại Trang Chủ</a>
        </div>
    </div>
</div>

<style>
    .success-page {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 70vh;
        background-color: #f8f9fa;
    }

    .errors-icon {
        font-size: 100px;
        color: #dc3545;
    }

    .success-icon {
        font-size: 100px;
        color: #28a745;
    }

    .buttons .btn {
        padding: 10px 20px;
        font-size: 16px;
    }
</style>

<?php
// Get the content and clean the buffer
$content = ob_get_clean();

// Include the master layout
include __DIR__ . '/layouts/master.php';
?>
