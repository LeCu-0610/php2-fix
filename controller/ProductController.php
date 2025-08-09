<?php
require_once "BaseController.php";
require_once "model/ProductModel.php";
require_once "model/ProductVariantModel.php";
require_once "model/CategoryModel.php";

/**
 * Product Controller
 * Handles product management and display
 */
class ProductController extends BaseController
{
    private $productModel;
    private $variantModel;
    private $categoryModel;

    public function __construct()
    {
        parent::__construct();
        $this->productModel = new ProductModel();
        $this->variantModel = new ProductVariantModel();
        $this->categoryModel = new CategoryModel();
    }

    /**
     * Admin: List all products
     */
    public function index()
    {
        $this->requireAdmin();
        
        try {
            $pagination = $this->getPaginationParams(12);
            $filters = $this->getQueryData(['search', 'category_id', 'status']);
            
            $result = $this->productModel->getProductsPaginated($pagination['page'], $pagination['per_page'], $filters);
            $categories = $this->categoryModel->getActiveCategories();
            
            $data = [
                'products' => $result['products'],
                'categories' => $categories,
                'pagination' => $result,
                'filters' => $filters,
                'title' => 'Product Management'
            ];
            
            $this->render("admin/products/index", $data, 'Product Management', 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_products_error', $e->getMessage());
            $this->handleError('Failed to load products');
        }
    }

    /**
     * Frontend: Display products with filtering
     */
    public function frontendIndex()
    {
        try {
            $filters = $this->getQueryData(['category', 'search', 'sort_by', 'sort_order']);
            
            // Map frontend parameters to backend
            if (!empty($filters['category'])) {
                $filters['category_id'] = $filters['category'];
            }
            
            $pagination = $this->getPaginationParams(12);
            $result = $this->productModel->getProductsPaginated($pagination['page'], $pagination['per_page'], $filters);
            $categories = $this->categoryModel->getActiveCategories();
            
            $data = [
                'products' => $result['products'],
                'categories' => $categories,
                'pagination' => $result,
                'filters' => $filters
            ];
            
            $this->render("product", $data, 'Products');
        } catch (Exception $e) {
            $this->logActivity('frontend_products_error', $e->getMessage());
            $this->handleError('Failed to load products');
        }
    }

    /**
     * Show product details
     */
    public function show($id)
    {
        try {
            $product = $this->productModel->getProductById($id);
            if (!$product) {
                $this->setFlashMessage('Product not found', 'error');
                $this->redirect('/products');
            }

            // Get product variants
            $variants = $this->variantModel->getProductVariantsByProductId($id);
            
            // Get related products
            $relatedProducts = $this->productModel->getRelatedProducts($id, $product['category_id'], 4);
            
            $data = [
                'products' => $product, // Keep as 'products' for compatibility
                'variants' => $variants,
                'relatedProducts' => $relatedProducts
            ];
            
            $this->render("product_detail", $data, $product['name']);
        } catch (Exception $e) {
            $this->logActivity('product_detail_error', $e->getMessage());
            $this->handleError('Failed to load product details');
        }
    }

    /**
     * Admin: Show create product form
     */
    public function create()
    {
        $this->requireAdmin();
        
        try {
            if ($this->request['method'] === 'POST') {
                return $this->store();
            }
            
            $categories = $this->categoryModel->getActiveCategories();
            $this->render("admin/products/create", ['categories' => $categories], "Create Product", 'admin');
        } catch (Exception $e) {
            $this->logActivity('product_create_form_error', $e->getMessage());
            $this->handleError('Failed to load create form');
        }
    }

    /**
     * Admin: Store new product
     */
    public function store()
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData([
                'name', 'description', 'price', 'quantity', 'category_id', 'featured'
            ]));
            
            // Handle file upload
            $uploadResult = $this->handleFileUpload('image', 'uploads/');
            if ($uploadResult['success']) {
                $data['image'] = $uploadResult['path'];
            } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $this->setFlashMessage($uploadResult['message'], 'error');
                $this->redirectBack();
            }

            $result = $this->productModel->createProduct($data);
            
            if ($result['success']) {
                $this->logActivity('product_create', "Created product: {$data['name']}");
                $this->setSweetAlert('Product created successfully', 'success');
                $this->redirect('/admin/products');
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to create product: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('product_store_error', $e->getMessage());
            $this->setFlashMessage('Failed to create product', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Show edit product form
     */
    public function edit($id)
    {
        $this->requireAdmin();
        
        try {
            $product = $this->productModel->getProductById($id);
            if (!$product) {
                $this->setSweetAlert('Product not found', 'error');
                $this->redirect('/admin/products');
            }

            if ($this->request['method'] === 'POST') {
                return $this->update($id);
            }
            
            $categories = $this->categoryModel->getActiveCategories();
            $data = [
                'product' => $product,
                'categories' => $categories
            ];
            
            $this->render("admin/products/edit", $data, "Edit Product", 'admin');
        } catch (Exception $e) {
            $this->logActivity('product_edit_form_error', $e->getMessage());
            $this->handleError('Failed to load edit form');
        }
    }

    /**
     * Admin: Update product
     */
    public function update($id)
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData([
                'name', 'description', 'price', 'quantity', 'category_id', 'featured', 'status'
            ]));
            
            // Handle file upload
            $uploadResult = $this->handleFileUpload('image', 'uploads/');
            if ($uploadResult['success']) {
                $data['image'] = $uploadResult['path'];
            } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $this->setFlashMessage($uploadResult['message'], 'error');
                $this->redirectBack();
            }

            $result = $this->productModel->updateProduct($id, $data);
            
            if ($result['success']) {
                $this->logActivity('product_update', "Updated product ID: {$id}");
                $this->setSweetAlert('Product updated successfully', 'success');
                $this->redirect('/admin/products');
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to update product: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('product_update_error', $e->getMessage());
            $this->setFlashMessage('Failed to update product', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Delete product
     */
    public function delete($id)
    {
        $this->requireAdmin();
        
        try {
            $product = $this->productModel->getProductById($id);
            if (!$product) {
                $this->setSweetAlert('Product not found', 'error');
                $this->redirect('/admin/products');
            }

            // Check if product has variants
            $variants = $this->variantModel->getProductVariantsByProductId($id);
            if (!empty($variants)) {
                $this->setSweetAlert('Cannot delete product with existing variants', 'error');
                $this->redirect('/admin/products');
            }

            if ($this->productModel->delete($id)) {
                // Delete product image if exists
                if (!empty($product['image']) && file_exists($product['image'])) {
                    unlink($product['image']);
                }
                
                $this->logActivity('product_delete', "Deleted product: {$product['name']}");
                $this->setSweetAlert('Product deleted successfully', 'success');
            } else {
                $this->setSweetAlert('Failed to delete product', 'error');
            }
            
            $this->redirect('/admin/products');
        } catch (Exception $e) {
            $this->logActivity('product_delete_error', $e->getMessage());
            $this->setSweetAlert('Failed to delete product', 'error');
            $this->redirect('/admin/products');
        }
    }

    /**
     * Admin: Bulk update product status
     */
    public function bulkUpdateStatus()
    {
        $this->requireAdmin();
        
        if ($this->request['method'] !== 'POST') {
            $this->jsonResponse(['error' => 'Invalid request method'], 405);
        }

        try {
            $ids = $_POST['ids'] ?? [];
            $status = $_POST['status'] ?? '';
            
            if (empty($ids) || empty($status)) {
                $this->jsonResponse(['error' => 'Missing required parameters'], 400);
            }

            if ($this->productModel->bulkUpdateStatus($ids, $status)) {
                $this->logActivity('product_bulk_update', "Bulk updated " . count($ids) . " products to status: {$status}");
                $this->jsonResponse(['success' => true, 'message' => 'Products updated successfully']);
            } else {
                $this->jsonResponse(['error' => 'Failed to update products'], 500);
            }
        } catch (Exception $e) {
            $this->logActivity('product_bulk_update_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to update products'], 500);
        }
    }

    /**
     * API: Search products
     */
    public function search()
    {
        try {
            $query = $_GET['q'] ?? '';
            $limit = min(20, max(1, (int)($_GET['limit'] ?? 10)));
            
            if (empty($query)) {
                $this->jsonResponse(['products' => []]);
            }

            $products = $this->productModel->searchProducts($query, $limit);
            $this->jsonResponse(['products' => $products]);
        } catch (Exception $e) {
            $this->logActivity('product_search_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Search failed'], 500);
        }
    }

    /**
     * API: Search suggestions for autocomplete
     */
    public function searchSuggestions()
    {
        try {
            $query = $_GET['q'] ?? '';
            $limit = min(10, max(1, (int)($_GET['limit'] ?? 5)));
            
            if (empty($query) || strlen($query) < 2) {
                $this->jsonResponse(['suggestions' => []]);
            }

            $products = $this->productModel->searchProducts($query, $limit);
            $suggestions = array_map(function($product) {
                return [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image']
                ];
            }, $products);
            
            $this->jsonResponse(['suggestions' => $suggestions]);
        } catch (Exception $e) {
            $this->logActivity('product_search_suggestions_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Search suggestions failed'], 500);
        }
    }

    /**
     * Legacy method: index2 (alias for frontendIndex)
     */
    public function index2()
    {
        return $this->frontendIndex();
    }

    /**
     * Admin: Get product statistics
     */
    public function getStats()
    {
        $this->requireAdmin();
        
        try {
            $stats = $this->productModel->getProductStats();
            $this->jsonResponse($stats);
        } catch (Exception $e) {
            $this->logActivity('product_stats_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get statistics'], 500);
        }
    }

    /**
     * Admin: Get low stock products
     */
    public function getLowStock()
    {
        $this->requireAdmin();
        
        try {
            $threshold = max(1, (int)($_GET['threshold'] ?? 10));
            $products = $this->productModel->getLowStockProducts($threshold);
            $this->jsonResponse(['products' => $products]);
        } catch (Exception $e) {
            $this->logActivity('low_stock_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get low stock products'], 500);
        }
    }
}
?>