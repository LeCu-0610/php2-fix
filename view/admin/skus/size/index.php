<?php
// Start output buffering to capture content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Quản lí kích thước</h1>
    <a href="/admin/sizes/create" class="btn btn-success">
        <i class="fas fa-plus"></i> Thêm kích thước mới
    </a>
</div>

<table class="table table-bordered table-striped">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Tên</th>
            <th>Hành Động</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($sizes as $size): ?>
        <tr>
            <td><?= htmlspecialchars($size['id']) ?></td>
            <td><?= htmlspecialchars($size['name']) ?></td>
            <td>
                <a href="/admin/sizes/edit/<?= (int)$size['id'] ?>" class="btn btn-warning btn-sm">
                    <i class="fa-solid fa-pen-to-square"></i>
                </a>
                <a href="/admin/sizes/delete/<?= (int)$size['id'] ?>" class="btn btn-danger btn-sm"
                   onclick="return confirm('Bạn có chắc chắn muốn xóa kích thước này?')">
                    <i class="fa-solid fa-trash"></i>
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if (!empty($_SESSION['success'])): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        Swal.fire({ icon: 'success', title: 'Thành công!', text: '<?= addslashes($_SESSION['success']) ?>', confirmButtonText: 'OK' });
    </script>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php
// Get the content and clean the buffer
$content = ob_get_clean();

// Include the admin layout
include __DIR__ . '/../../../layouts/admin.php';
?>