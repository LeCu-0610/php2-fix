<?php
// Start output buffering to capture content
ob_start();
?>

<div class="text-center">
    <img src="https://media.istockphoto.com/id/1404059706/vector/website-page-not-found-error-404-oops-worried-robot-character-peeking-out-of-outer-space.jpg?s=612x612&w=0&k=20&c=DvPAUof9UsNuNqCJy2Z7ZLLk75qDA3bbLXOOW_50wAk=" alt="unauthorized" class="img-fluid mb-4">
    <h2 class="text-danger">Truy cập bị từ chối</h2>
    <p class="lead">Bạn không có quyền truy cập vào trang này.</p>
    <div class="mt-3">
        <a class="btn btn-danger" href="/">Quay lại trang chủ</a>
    </div>
</div>

<?php
// Get the content and clean the buffer
$content = ob_get_clean();

// Include the master layout
include __DIR__ . '/layouts/master.php';
?>
