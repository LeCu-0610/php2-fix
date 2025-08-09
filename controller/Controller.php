<?php
require_once "BaseController.php";
require_once "model/CategoryModel.php";
require_once "model/ProductModel.php";

/**
 * Main Controller
 * Handles homepage and admin dashboard
 */
class Controller extends BaseController
{
    private $categoryModel;
    private $productModel;

    public function __construct()
    {
        parent::__construct();
        $this->categoryModel = new CategoryModel();
        $this->productModel = new ProductModel();
    }

    /**
     * Homepage
     */
    public function index()
    {
        try {
            // Get active categories and featured products for homepage
            $categories = $this->categoryModel->getActiveCategories();
            $products = $this->productModel->getFeaturedProducts(6);
            
            $this->render('index', compact('categories', 'products'), 'Home');
        } catch (Exception $e) {
            $this->logActivity('homepage_error', $e->getMessage());
            $this->handleError('Unable to load homepage');
        }
    }

    /**
     * Admin Dashboard
     */
    public function admin()
    {
        $this->requireAdmin();
        
        try {
            // Get statistics for admin dashboard
            $categoryStats = $this->categoryModel->getCategoryStats();
            $productStats = $this->productModel->getProductStats();
            
            // Get recent data
            $categories = $this->categoryModel->getActiveCategories();
            $products = $this->productModel->getAllProducts();
            
            $data = [
                'categories' => $categories,
                'products' => $products,
                'categoryStats' => $categoryStats,
                'productStats' => $productStats
            ];
            
            $this->render('admin/index', $data, 'Admin Dashboard', 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_dashboard_error', $e->getMessage());
            $this->handleError('Unable to load admin dashboard');
        }
    }
}
?>