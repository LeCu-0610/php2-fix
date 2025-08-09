<?php

/**
 * Application Routes Configuration
 * Organized route definitions using the improved Router class
 */

// ============================================================================
// PUBLIC ROUTES (No authentication required)
// ============================================================================

// Homepage
$router->get('/', [Controller::class, 'index'], [], 'home');

// Authentication routes (guest only)
$router->group('', ['guestOnly'], function($router) {
    $router->get('/login', [AuthController::class, 'showLogin'], [], 'login');
    $router->post('/login', [AuthController::class, 'login'], [], 'login.post');
    $router->get('/register', [AuthController::class, 'showRegister'], [], 'register');
    $router->post('/register', [AuthController::class, 'register'], [], 'register.post');
    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword'], [], 'forgot-password');
    $router->post('/forgot-password', [AuthController::class, 'forgotPassword'], [], 'forgot-password.post');
    $router->get('/reset-password', [AuthController::class, 'showResetPassword'], [], 'reset-password');
    $router->post('/reset-password', [AuthController::class, 'resetPassword'], [], 'reset-password.post');
});

// Google OAuth
$router->get('/login/google', [AuthController::class, 'redirectToGoogle'], [], 'google.login');
$router->get('/auth/google-callback', [AuthController::class, 'googleCallback'], [], 'google.callback');

// Logout
$router->get('/logout', [AuthController::class, 'logout'], ['checkLogin'], 'logout');

// Public product pages
$router->get('/products', [ProductController::class, 'frontendIndex'], [], 'products');
$router->get('/products/detail/{id}', [ProductController::class, 'show'], [], 'product.detail');
$router->get('/products/search', [ProductController::class, 'search'], [], 'products.search');

// Order tracking
$router->get('/tracking', [OrderController::class, 'track'], [], 'order.track');

// Cart routes
$router->get('/cart', [CartController::class, 'index'], [], 'cart');
$router->post('/cart/add', [CartController::class, 'addToCart'], [], 'cart.add');
$router->post('/cart/update', [CartController::class, 'updateCart'], [], 'cart.update');
$router->get('/cart/remove/{cartId}', [CartController::class, 'removeFromCart'], [], 'cart.remove');
$router->get('/cart/clear', [CartController::class, 'clearCart'], [], 'cart.clear');
$router->get('/cart/count', [CartController::class, 'getCartCount'], [], 'cart.count');

// ============================================================================
// API ROUTES
// ============================================================================

$router->group('/api', ['jsonResponse'], function($router) {
    $router->get('/categories', [CategoryController::class, 'getActiveCategories']);
    $router->get('/colors', [ColorController::class, 'getActiveColors']);
    $router->get('/sizes', [SizeController::class, 'getActiveSizes']);
    $router->get('/variants/{sku}', [ProductVariantController::class, 'getVariantBySku']);
    $router->get('/cart/validate', [CartController::class, 'validateCart']);
});

// ============================================================================
// USER ROUTES (Authentication required)
// ============================================================================

$router->group('', ['checkLogin'], function($router) {
    // User profile
    $router->get('/profile', [AuthController::class, 'showProfile'], [], 'profile');
    $router->post('/profile', [AuthController::class, 'updateProfile'], [], 'profile.update');
    
    // User orders
    $router->get('/orders', [OrderController::class, 'index'], [], 'orders');
    $router->get('/orders/{id}', [OrderController::class, 'show'], [], 'order.show');
    $router->post('/orders/{id}/cancel', [OrderController::class, 'cancel'], [], 'order.cancel');
    
    // Checkout process
    $router->get('/checkout', [OrderController::class, 'checkout'], [], 'checkout');
    $router->post('/checkout', [OrderController::class, 'processCheckout'], [], 'checkout.process');
    
    // Order pages
    $router->get('/order-success', [OrderController::class, 'orderSuccess'], [], 'order.success');
    $router->get('/order-error', [OrderController::class, 'orderError'], [], 'order.error');
    
    // VNPay payment
    $router->get('/vnpay/payment/{orderId}', [VnpayController::class, 'createPayment'], [], 'vnpay.payment');
    $router->get('/vnpay/return', [VnpayController::class, 'vnpayReturn'], [], 'vnpay.return');
});

// VNPay IPN (webhook)
$router->post('/vnpay/ipn', [VnpayController::class, 'vnpayIPN'], [], 'vnpay.ipn');

// ============================================================================
// ADMIN ROUTES (Admin authentication required)
// ============================================================================

$router->group('/admin', ['checkAdmin'], function($router) {
    // Dashboard
    $router->get('', [Controller::class, 'admin'], [], 'admin.dashboard');
    
    // User management
    $router->get('/users', [AuthController::class, 'adminUsers'], [], 'admin.users');
    $router->get('/users/{id}/edit', [AuthController::class, 'adminEditUser'], [], 'admin.users.edit');
    $router->post('/users/{id}', [AuthController::class, 'adminEditUser'], [], 'admin.users.update');
    $router->get('/users/{id}/delete', [AuthController::class, 'adminDeleteUser'], [], 'admin.users.delete');
    
    // Category management
    $router->get('/categories', [CategoryController::class, 'index'], [], 'admin.categories');
    $router->get('/categories/create', [CategoryController::class, 'create'], [], 'admin.categories.create');
    $router->post('/categories', [CategoryController::class, 'store'], [], 'admin.categories.store');
    $router->get('/categories/{id}', [CategoryController::class, 'show'], [], 'admin.categories.show');
    $router->get('/categories/{id}/edit', [CategoryController::class, 'edit'], [], 'admin.categories.edit');
    $router->post('/categories/{id}', [CategoryController::class, 'update'], [], 'admin.categories.update');
    $router->get('/categories/{id}/delete', [CategoryController::class, 'delete'], [], 'admin.categories.delete');
    $router->post('/categories/reorder', [CategoryController::class, 'reorder'], [], 'admin.categories.reorder');
    
    // Product management
    $router->get('/products', [ProductController::class, 'index'], [], 'admin.products');
    $router->get('/products/create', [ProductController::class, 'create'], [], 'admin.products.create');
    $router->post('/products', [ProductController::class, 'store'], [], 'admin.products.store');
    $router->get('/products/{id}', [ProductController::class, 'show'], [], 'admin.products.show');
    $router->get('/products/{id}/edit', [ProductController::class, 'edit'], [], 'admin.products.edit');
    $router->post('/products/{id}', [ProductController::class, 'update'], [], 'admin.products.update');
    $router->get('/products/{id}/delete', [ProductController::class, 'delete'], [], 'admin.products.delete');
    
    // Product variants
    $router->get('/products/{id}/variants', [ProductVariantController::class, 'showVariants'], [], 'admin.variants.show');
    $router->get('/products/variants/create/{id?}', [ProductVariantController::class, 'create'], [], 'admin.variants.create');
    $router->post('/products/variants', [ProductVariantController::class, 'store'], [], 'admin.variants.store');
    $router->get('/variants/{id}/edit', [ProductVariantController::class, 'edit'], [], 'admin.variants.edit');
    $router->post('/variants/{id}', [ProductVariantController::class, 'update'], [], 'admin.variants.update');
    $router->get('/variants/{id}/delete', [ProductVariantController::class, 'delete'], [], 'admin.variants.delete');
    
    // Size management
    $router->get('/sizes', [SizeController::class, 'index'], [], 'admin.sizes');
    $router->get('/sizes/create', [SizeController::class, 'create'], [], 'admin.sizes.create');
    $router->post('/sizes', [SizeController::class, 'store'], [], 'admin.sizes.store');
    $router->get('/sizes/{id}/edit', [SizeController::class, 'edit'], [], 'admin.sizes.edit');
    $router->post('/sizes/{id}', [SizeController::class, 'update'], [], 'admin.sizes.update');
    $router->get('/sizes/{id}/delete', [SizeController::class, 'delete'], [], 'admin.sizes.delete');
    
    // Color management
    $router->get('/colors', [ColorController::class, 'index'], [], 'admin.colors');
    $router->get('/colors/create', [ColorController::class, 'create'], [], 'admin.colors.create');
    $router->post('/colors', [ColorController::class, 'store'], [], 'admin.colors.store');
    $router->get('/colors/{id}/edit', [ColorController::class, 'edit'], [], 'admin.colors.edit');
    $router->post('/colors/{id}', [ColorController::class, 'update'], [], 'admin.colors.update');
    $router->get('/colors/{id}/delete', [ColorController::class, 'delete'], [], 'admin.colors.delete');
    
    // Order management
    $router->get('/orders', [OrderController::class, 'admin'], [], 'admin.orders');
    $router->post('/orders/{id}/status', [OrderController::class, 'updateStatus'], [], 'admin.orders.status');
    $router->post('/orders/{id}/payment-status', [OrderController::class, 'updatePaymentStatus'], [], 'admin.orders.payment-status');
});

// Error routes
$router->get('/unauthorized', function() {
    if (class_exists('BladeServiceProvider')) {
        BladeServiceProvider::render('unauthorized', [], 'Unauthorized');
    } else {
        http_response_code(401);
        echo "<h1>401 Unauthorized</h1><p>You don't have permission to access this resource.</p>";
    }
}, [], 'unauthorized');

// Legacy routes for backward compatibility
$router->get('/carts', [CartController::class, 'index'], [], 'cart.legacy');
$router->post('/carts/addToCart', [CartController::class, 'addToCart'], [], 'cart.add.legacy');
$router->get('/carts/delete/{id}', [CartController::class, 'removeFromCart'], [], 'cart.remove.legacy');
$router->get('/carts/deleteAll', [CartController::class, 'clearCart'], [], 'cart.clear.legacy');
$router->post('/carts/update', [CartController::class, 'updateCart'], [], 'cart.update.legacy');

// Legacy admin routes
$router->get('/admin/category', [CategoryController::class, 'index'], ['checkAdmin'], 'admin.categories.legacy');
$router->get('/admin/products/show_variant/{id}', [ProductVariantController::class, 'showVariants'], ['checkAdmin'], 'admin.variants.show.legacy');
?>
