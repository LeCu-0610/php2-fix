<?php
// Initialize error reporting for development

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load environment configuration
require_once "env.php";

// Load controllers
require_once "controller/BaseController.php";
require_once "controller/Controller.php";
require_once "controller/AuthController.php";
require_once "controller/ProductController.php";
require_once "controller/CategoryController.php";
require_once "controller/SizeController.php";
require_once "controller/ColorController.php";
require_once "controller/ProductVariantController.php";
require_once "controller/CartController.php";
require_once "controller/OrderController.php";
require_once "controller/VnpayController.php";
require_once "controller/FavoriteController.php";
require_once "controller/AddressController.php";
require_once "controller/RatingController.php";
require_once "controller/CouponController.php";

// Load models
require_once "model/BaseModel.php";
require_once "model/UserModel.php";
require_once "model/ProductModel.php";
require_once "model/CategoryModel.php";
require_once "model/SizeModel.php";
require_once "model/ColorModel.php";
require_once "model/ProductVariantModel.php";
require_once "model/CartModel.php";
require_once "model/OrderModel.php";
require_once "model/FavoriteModel.php";
require_once "model/AddressModel.php";
require_once "model/RatingModel.php";
require_once "model/CouponModel.php";

// Load router and middleware
require_once __DIR__ . "/router/Router.php";
require_once __DIR__ . "/middleware.php";


// Initialize router
$router = new Router();


// Add global middleware
$router->addMiddleware('logRequest');
$router->addMiddleware('securityHeaders');

// Load route definitions
require_once "router/routes.php";

// Dispatch routes
try {
    $router->dispatch();
} catch (Exception $e) {
    error_log("Application error: " . $e->getMessage());
    http_response_code(500);
    
    if (defined('APP_ENV') && APP_ENV === 'development') {
        echo "<h1>Application Error</h1>";
        echo "<pre>" . $e->getMessage() . "\n\n" . $e->getTraceAsString() . "</pre>";
    } else {
        if (class_exists('BladeServiceProvider')) {
            try {
                BladeServiceProvider::render('errors/500', ['error' => 'An unexpected error occurred'], 'Server Error');
            } catch (Exception $renderException) {
                echo "<h1>500 Internal Server Error</h1>";
                echo "<p>An error occurred while processing your request.</p>";
            }
        } else {
            echo "<h1>500 Internal Server Error</h1>";
            echo "<p>An error occurred while processing your request.</p>";
        }
    }
}
?>