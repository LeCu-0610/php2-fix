<?php
// Start output buffering to capture content
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Quản lí màu sắc</h1>
    <a href="/admin/colors/create" class="btn btn-success">
        <i class="fas fa-plus"></i> Thêm màu sắc mới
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
        <?php foreach ($colors as $color): ?>
        <tr>
            <td><?= htmlspecialchars($color['id']) ?></td>
            <td><?= htmlspecialchars($color['name']) ?></td>
            <td>
                <a href="/admin/colors/edit/<?= (int)$color['id'] ?>" class="btn btn-warning btn-sm"><i class="fa-solid fa-pen-to-square"></i></a> |
                <a href="/admin/colors/delete/<?= (int)$color['id'] ?>" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></a>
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