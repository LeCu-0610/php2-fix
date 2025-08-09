<?php
require_once "BaseController.php";
require_once "model/ProductVariantModel.php";
require_once "model/ProductModel.php";
require_once "model/ColorModel.php";
require_once "model/SizeModel.php";

/**
 * Product Variant Controller
 * Handles product variant management
 */
class ProductVariantController extends BaseController
{
    private $variantModel;
    private $productModel;
    private $colorModel;
    private $sizeModel;

    public function __construct()
    {
        parent::__construct();
        $this->variantModel = new ProductVariantModel();
        $this->productModel = new ProductModel();
        $this->colorModel = new ColorModel();
        $this->sizeModel = new SizeModel();
    }

    /**
     * Admin: List all variants
     */
    public function index()
    {
        $this->requireAdmin();
        
        try {
            $pagination = $this->getPaginationParams(20);
            $filters = $this->getQueryData(['product_id', 'status', 'search']);
            
            $result = $this->variantModel->getVariantsPaginated($pagination['page'], $pagination['per_page'], $filters);
            $products = $this->productModel->getAllProducts();
            
            $data = [
                'variants' => $result['variants'],
                'products' => $products,
                'pagination' => $result,
                'filters' => $filters,
                'title' => 'Variant Management'
            ];
            
            $this->render("admin/products/variants", $data, "Variant Management", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_variants_error', $e->getMessage());
            $this->handleError('Failed to load variants');
        }
    }

    /**
     * Admin: Show variants for a product
     */
    public function showVariants($productId)
    {
        $this->requireAdmin();
        
        try {
            $product = $this->productModel->getProductById($productId);
            if (!$product) {
                $this->setSweetAlert('Product not found', 'error');
                $this->redirect('/admin/products');
            }

            $variants = $this->variantModel->getProductVariantsByProductId($productId);
            
            $data = [
                'product' => $product,
                'variants' => $variants,
                'title' => 'Product Variants'
            ];
            
            $this->render("admin/products/show_variant", $data, "Product Variants", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_show_variants_error', $e->getMessage());
            $this->handleError('Failed to load product variants');
        }
    }

    /**
     * Admin: Show create variant form
     */
    public function create($productId = null)
    {
        $this->requireAdmin();
        
        try {
            if ($this->request['method'] === 'POST') {
                return $this->store();
            }

            $products = $this->productModel->getAllProducts();
            $colors = $this->colorModel->getActiveColors();
            $sizes = $this->sizeModel->getActiveSizes();
            
            $data = [
                'products' => $products,
                'colors' => $colors,
                'sizes' => $sizes,
                'product_id' => $productId,
                'title' => 'Create Variant'
            ];
            
            $this->render("admin/products/variants", $data, "Create Variant", 'admin');
        } catch (Exception $e) {
            $this->logActivity('variant_create_form_error', $e->getMessage());
            $this->handleError('Failed to load create form');
        }
    }

    /**
     * Admin: Store new variant
     */
    public function store()
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData([
                'product_id', 'color_id', 'size_id', 'sku', 'price', 'quantity', 'weight', 'dimensions'
            ]));
            
            // Handle file upload
            $uploadResult = $this->handleFileUpload('image', 'uploads/');
            if ($uploadResult['success']) {
                $data['image'] = $uploadResult['path'];
            } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $this->setFlashMessage($uploadResult['message'], 'error');
                $this->redirectBack();
            }

            $result = $this->variantModel->createProductVariant($data);
            
            if ($result['success']) {
                $this->logActivity('variant_create', "Created variant: {$data['sku']}");
                $this->setSweetAlert('Variant created successfully', 'success');
                
                if (!empty($data['product_id'])) {
                    $this->redirect("/admin/products/show_variant/{$data['product_id']}");
                } else {
                    $this->redirect('/admin/products/variants');
                }
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to create variant: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('variant_store_error', $e->getMessage());
            $this->setFlashMessage('Failed to create variant', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Show edit variant form
     */
    public function edit($id)
    {
        $this->requireAdmin();
        
        try {
            $variant = $this->variantModel->getVariantById($id);
            if (!$variant) {
                $this->setSweetAlert('Variant not found', 'error');
                $this->redirect('/admin/products/variants');
            }

            if ($this->request['method'] === 'POST') {
                return $this->update($id);
            }

            $products = $this->productModel->getAllProducts();
            $colors = $this->colorModel->getActiveColors();
            $sizes = $this->sizeModel->getActiveSizes();
            
            $data = [
                'variant' => $variant,
                'products' => $products,
                'colors' => $colors,
                'sizes' => $sizes
            ];
            
            $this->render("admin/products/edit_variant", $data, "Edit Variant", 'admin');
        } catch (Exception $e) {
            $this->logActivity('variant_edit_form_error', $e->getMessage());
            $this->handleError('Failed to load edit form');
        }
    }

    /**
     * Admin: Update variant
     */
    public function update($id)
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData([
                'product_id', 'color_id', 'size_id', 'sku', 'price', 'quantity', 'status', 'weight', 'dimensions'
            ]));
            
            // Handle file upload
            $uploadResult = $this->handleFileUpload('image', 'uploads/');
            if ($uploadResult['success']) {
                $data['image'] = $uploadResult['path'];
            } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $this->setFlashMessage($uploadResult['message'], 'error');
                $this->redirectBack();
            }

            $result = $this->variantModel->updateProductVariant($id, $data);
            
            if ($result['success']) {
                $this->logActivity('variant_update', "Updated variant ID: {$id}");
                $this->setSweetAlert('Variant updated successfully', 'success');
                
                if (!empty($data['product_id'])) {
                    $this->redirect("/admin/products/show_variant/{$data['product_id']}");
                } else {
                    $this->redirect('/admin/products/variants');
                }
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to update variant: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('variant_update_error', $e->getMessage());
            $this->setFlashMessage('Failed to update variant', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Delete variant
     */
    public function delete($id)
    {
        $this->requireAdmin();
        
        try {
            $variant = $this->variantModel->getVariantById($id);
            if (!$variant) {
                $this->setSweetAlert('Variant not found', 'error');
                $this->redirect('/admin/products/variants');
            }

            if ($this->variantModel->delete($id)) {
                // Delete variant image if exists
                if (!empty($variant['image']) && file_exists($variant['image'])) {
                    unlink($variant['image']);
                }
                
                $this->logActivity('variant_delete', "Deleted variant: {$variant['sku']}");
                $this->setSweetAlert('Variant deleted successfully', 'success');
            } else {
                $this->setSweetAlert('Failed to delete variant', 'error');
            }
            
            $this->redirect("/admin/products/show_variant/{$variant['product_id']}");
        } catch (Exception $e) {
            $this->logActivity('variant_delete_error', $e->getMessage());
            $this->setSweetAlert('Failed to delete variant', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Update variant stock
     */
    public function updateStock($id)
    {
        $this->requireAdmin();
        
        if ($this->request['method'] !== 'POST') {
            $this->jsonResponse(['error' => 'Invalid request method'], 405);
        }

        try {
            $quantity = (int)($_POST['quantity'] ?? 0);
            $operation = $_POST['operation'] ?? 'set'; // set, increase, decrease
            
            if ($quantity < 0) {
                $this->jsonResponse(['error' => 'Invalid quantity'], 400);
            }

            if ($this->variantModel->updateStock($id, $quantity, $operation)) {
                $this->logActivity('variant_stock_update', "Updated variant {$id} stock: {$operation} {$quantity}");
                $this->jsonResponse(['success' => true, 'message' => 'Stock updated successfully']);
            } else {
                $this->jsonResponse(['error' => 'Failed to update stock'], 500);
            }
        } catch (Exception $e) {
            $this->logActivity('variant_stock_update_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to update stock'], 500);
        }
    }

    /**
     * Admin: Bulk update variant status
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

            if ($this->variantModel->bulkUpdateStatus($ids, $status)) {
                $this->logActivity('variant_bulk_update', "Bulk updated " . count($ids) . " variants to status: {$status}");
                $this->jsonResponse(['success' => true, 'message' => 'Variants updated successfully']);
            } else {
                $this->jsonResponse(['error' => 'Failed to update variants'], 500);
            }
        } catch (Exception $e) {
            $this->logActivity('variant_bulk_update_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to update variants'], 500);
        }
    }

    /**
     * Admin: Get low stock variants
     */
    public function getLowStock()
    {
        $this->requireAdmin();
        
        try {
            $threshold = max(1, (int)($_GET['threshold'] ?? 10));
            $variants = $this->variantModel->getLowStockVariants($threshold);
            $this->jsonResponse(['variants' => $variants]);
        } catch (Exception $e) {
            $this->logActivity('low_stock_variants_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get low stock variants'], 500);
        }
    }

    /**
     * Admin: Get variant statistics
     */
    public function getStats()
    {
        $this->requireAdmin();
        
        try {
            $stats = $this->variantModel->getVariantStats();
            $this->jsonResponse($stats);
        } catch (Exception $e) {
            $this->logActivity('variant_stats_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get variant statistics'], 500);
        }
    }

    /**
     * API: Get variant by SKU
     */
    public function getVariantBySku($sku)
    {
        try {
            $variant = $this->variantModel->getVariantBySku($sku);
            if ($variant) {
                $this->jsonResponse(['variant' => $variant]);
            } else {
                $this->jsonResponse(['error' => 'Variant not found'], 404);
            }
        } catch (Exception $e) {
            $this->logActivity('get_variant_by_sku_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get variant'], 500);
        }
    }
}
?>