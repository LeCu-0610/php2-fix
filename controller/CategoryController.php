<?php
require_once "BaseController.php";
require_once "model/CategoryModel.php";

/**
 * Category Controller
 * Handles category management
 */
class CategoryController extends BaseController
{
    private $categoryModel;

    public function __construct()
    {
        parent::__construct();
        $this->categoryModel = new CategoryModel();
    }

    /**
     * Admin: List all categories
     */
    public function index()
    {
        $this->requireAdmin();
        
        try {
            $categories = $this->categoryModel->getAllCategoriesWithProductCount();
            
            $data = [
                'categories' => $categories,
                'title' => 'Category Management'
            ];
            
            $this->render("admin/category/index", $data, "Category Management", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_categories_error', $e->getMessage());
            $this->handleError('Failed to load categories');
        }
    }

    /**
     * Admin: Show category details
     */
    public function show($id)
    {
        $this->requireAdmin();
        
        try {
            $category = $this->categoryModel->find($id);
            if (!$category) {
                $this->setSweetAlert('Category not found', 'error');
                $this->redirect('/admin/categories');
            }

            $data = [
                'category' => $category,
                'title' => 'Category Details'
            ];
            
            $this->render("admin/category/show", $data, "Category Details", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_category_show_error', $e->getMessage());
            $this->handleError('Failed to load category details');
        }
    }

    /**
     * Admin: Show create category form
     */
    public function create()
    {
        $this->requireAdmin();
        
        try {
            if ($this->request['method'] === 'POST') {
                return $this->store();
            }
            
            $this->render("admin/category/create", [], "Create Category", 'admin');
        } catch (Exception $e) {
            $this->logActivity('category_create_form_error', $e->getMessage());
            $this->handleError('Failed to load create form');
        }
    }

    /**
     * Admin: Store new category
     */
    public function store()
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData(['name', 'description', 'status', 'sort_order']));
            
            $result = $this->categoryModel->createCategory($data);
            
            if ($result['success']) {
                $this->logActivity('category_create', "Created category: {$data['name']}");
                $this->setSweetAlert('Category created successfully', 'success');
                $this->redirect('/admin/categories');
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to create category: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('category_store_error', $e->getMessage());
            $this->setFlashMessage('Failed to create category', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Show edit category form
     */
    public function edit($id)
    {
        $this->requireAdmin();
        
        try {
            $category = $this->categoryModel->find($id);
            if (!$category) {
                $this->setSweetAlert('Category not found', 'error');
                $this->redirect('/admin/categories');
            }

            if ($this->request['method'] === 'POST') {
                return $this->update($id);
            }
            
            $this->render("admin/category/edit", ['category' => $category], "Edit Category", 'admin');
        } catch (Exception $e) {
            $this->logActivity('category_edit_form_error', $e->getMessage());
            $this->handleError('Failed to load edit form');
        }
    }

    /**
     * Admin: Update category
     */
    public function update($id)
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData(['name', 'description', 'status', 'sort_order']));
            
            $result = $this->categoryModel->updateCategory($id, $data);
            
            if ($result['success']) {
                $this->logActivity('category_update', "Updated category ID: {$id}");
                $this->setSweetAlert('Category updated successfully', 'success');
                $this->redirect('/admin/categories');
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to update category: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('category_update_error', $e->getMessage());
            $this->setFlashMessage('Failed to update category', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Delete category
     */
    public function delete($id)
    {
        $this->requireAdmin();
        
        try {
            $result = $this->categoryModel->deleteCategory($id);
            
            if ($result['success']) {
                $this->logActivity('category_delete', "Deleted category ID: {$id}");
                $this->setSweetAlert($result['message'], 'success');
            } else {
                $this->setSweetAlert($result['errors']['general'][0] ?? 'Failed to delete category', 'error');
            }
            
            $this->redirect('/admin/categories');
        } catch (Exception $e) {
            $this->logActivity('category_delete_error', $e->getMessage());
            $this->setSweetAlert('Failed to delete category', 'error');
            $this->redirect('/admin/categories');
        }
    }

    /**
     * Admin: Reorder categories
     */
    public function reorder()
    {
        $this->requireAdmin();
        
        if ($this->request['method'] !== 'POST') {
            $this->jsonResponse(['error' => 'Invalid request method'], 405);
        }

        try {
            $orders = $_POST['orders'] ?? [];
            
            if (empty($orders)) {
                $this->jsonResponse(['error' => 'No order data provided'], 400);
            }

            $result = $this->categoryModel->reorderCategories($orders);
            
            if ($result['success']) {
                $this->logActivity('category_reorder', 'Reordered categories');
                $this->jsonResponse(['success' => true, 'message' => $result['message']]);
            } else {
                $this->jsonResponse(['error' => $result['errors']['general'][0] ?? 'Failed to reorder categories'], 500);
            }
        } catch (Exception $e) {
            $this->logActivity('category_reorder_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to reorder categories'], 500);
        }
    }

    /**
     * API: Get categories for frontend
     */
    public function getActiveCategories()
    {
        try {
            $categories = $this->categoryModel->getActiveCategories();
            $this->jsonResponse(['categories' => $categories]);
        } catch (Exception $e) {
            $this->logActivity('get_active_categories_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get categories'], 500);
        }
    }

    /**
     * Admin: Get category statistics
     */
    public function getStats()
    {
        $this->requireAdmin();
        
        try {
            $stats = $this->categoryModel->getCategoryStats();
            $this->jsonResponse($stats);
        } catch (Exception $e) {
            $this->logActivity('category_stats_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get category statistics'], 500);
        }
    }
}
?>