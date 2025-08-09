<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? $title : 'Shop Online' ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .navbar-brand {
            font-weight: bold;
            color: #007bff !important;
        }
        
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        
        .main-content {
            min-height: calc(100vh - 200px);
            padding: 20px 0;
        }
        
        .footer {
            background-color: #343a40;
            color: white;
            padding: 40px 0;
            margin-top: 50px;
        }
        
        .card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
        }
        
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
        
        .text-primary {
            color: #007bff !important;
        }
        
        .image-format {
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        /* Custom styles for product detail */
        .color-option, .size-option {
            margin-bottom: 10px;
        }
        
        .color-label, .size-label {
            display: inline-block;
            padding: 8px 16px;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .color-label:hover, .size-label:hover {
            border-color: #007bff;
            background-color: #e7f3ff;
        }
        
        .btn-check:checked + .color-label,
        .btn-check:checked + .size-label {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .btn-check {
            display: none;
        }
        
        /* Topbar styles */
        .topbar {
            background-color: #343a40;
            color: white;
            padding: 8px 0;
        }
        
        .topbar a {
            color: white;
            text-decoration: none;
            font-size: 14px;
        }
        
        .topbar a:hover {
            color: #007bff;
        }
        
        /* Header styles */
        .header {
            background-color: white;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            padding: 15px 0;
        }
        
        .logo {
            max-height: 50px;
        }
        
        .search-bar {
            max-width: 400px;
        }
        
        .user-section {
            gap: 10px;
        }
        
        .cart-btn {
            position: relative;
        }
        
        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>
    <!-- Topbar -->
    <div class="topbar">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="topbar-left">
                <a href="mailto:lyxuanhoai18@gmail.com">lyxuanhoai18@gmail.com</a>
                <a href="tel:0935975736" class="ms-3">0935.975.736</a>
            </div>
            <div class="topbar-right">
                <a href="https://facebook.com/hoaily19.vn" target="_blank" class="me-3" title="Facebook">
                    <i class="fab fa-facebook"></i>
                </a>
                <a href="https://instagram.com/hoaily0602" target="_blank" title="Instagram">
                    <i class="fab fa-instagram"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="h3 mb-0">
                    <a href="/">
                        <img src="/uploads/products/logoshop.png" alt="Logo" class="logo">
                    </a>
                </h1>

                <!-- Menu Navigation -->
                <nav class="navbar navbar-expand-lg navbar-light">
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <ul class="navbar-nav ms-auto">
                            <li class="nav-item">
                                <a class="nav-link" href="/">TRANG CHỦ</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/products">SẢN PHẨM</a>
                            </li>
                            <?php if (isset($_SESSION['users']) && $_SESSION['users']['role'] === 'admin'): ?>
                                <li class="nav-item">
                                    <a class="nav-link" href="/admin">ADMIN</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </nav>

                <!-- Search Bar -->
                <form class="d-flex search-bar" action="/products" method="GET">
                    <input class="form-control me-2" type="search" name="query" placeholder="Tìm kiếm sản phẩm..." autocomplete="off">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
                
                <!-- User & Cart Section -->
                <div class="d-flex align-items-center user-section">
                    <a href="/carts" class="btn btn-outline-primary cart-btn">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count">0</span>
                    </a>
                    <?php if (!isset($_SESSION['users'])): ?>
                        <a href="/register" class="btn btn-primary me-2">Đăng Ký</a>
                        <a href="/login" class="btn btn-primary">Đăng Nhập</a>
                    <?php else: ?>
                        <div class="dropdown">
                            <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?= htmlspecialchars($_SESSION['users']['name']) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/profile/<?= $_SESSION['users']['id'] ?>">Thông tin cá nhân</a></li>
                                <li><a class="dropdown-item" href="/favorites">Sản phẩm đã thích</a></li>
                                <li><a class="dropdown-item" href="/orders">Đơn hàng</a></li>
                                <li><a class="dropdown-item" href="/tracking">Tra cứu đơn hàng</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/logout">Đăng Xuất</a></li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <?php
            // Display flash messages
            if (isset($_SESSION['flash'])) {
                $flash = $_SESSION['flash'];
                $alertClass = $flash['type'] === 'error' ? 'alert-danger' : 'alert-success';
                $icon = $flash['type'] === 'error' ? 'exclamation-triangle' : 'check-circle';
                echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
                echo '<i class="fas fa-' . $icon . ' me-2"></i>';
                echo htmlspecialchars($flash['message']);
                echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                echo '</div>';
                unset($_SESSION['flash']);
            }
            ?>
            
            <?php if (isset($content)): ?>
                <?= $content ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>Về Chúng Tôi</h5>
                    <p>Shop online chuyên cung cấp các sản phẩm thể thao chất lượng cao với giá cả hợp lý.</p>
                </div>
                <div class="col-md-4">
                    <h5>Liên Hệ</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-phone me-2"></i>0935.975.736</li>
                        <li><i class="fas fa-envelope me-2"></i>lyxuanhoai18@gmail.com</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i>Hà Nội, Việt Nam</li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Theo Dõi</h5>
                    <div class="social-links">
                        <a href="https://facebook.com/hoaily19.vn" target="_blank" class="text-white me-3">
                            <i class="fab fa-facebook fa-2x"></i>
                        </a>
                        <a href="https://instagram.com/hoaily0602" target="_blank" class="text-white">
                            <i class="fab fa-instagram fa-2x"></i>
                        </a>
                    </div>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                <p>&copy; 2024 Shop Online. Tất cả quyền được bảo lưu.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Update cart count
        function updateCartCount() {
            const cartCount = localStorage.getItem('cartCount') || 0;
            document.querySelector('.cart-count').textContent = cartCount;
        }
        
        // Initialize cart count
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
        });
    </script>
</body>
</html>