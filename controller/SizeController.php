<?php
require_once "BaseController.php";
require_once "model/SizeModel.php";

/**
 * Size Controller
 * Handles size attribute management
 */
class SizeController extends BaseController
{
    private $sizeModel;

    public function __construct()
    {
        parent::__construct();
        $this->sizeModel = new SizeModel();
    }

    /**
     * Admin: List all sizes
     */
    public function index()
    {
        $this->requireAdmin();
        
        try {
            $sizes = $this->sizeModel->getSizesWithUsageCount();
            
            $data = [
                'sizes' => $sizes,
                'title' => 'Size Management'
            ];
            
            $this->render("admin/skus/size/index", $data, "Size Management", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_sizes_error', $e->getMessage());
            $this->handleError('Failed to load sizes');
        }
    }

    /**
     * Admin: Show size details
     */
    public function show($id)
    {
        $this->requireAdmin();
        
        try {
            $size = $this->sizeModel->find($id);
            if (!$size) {
                $this->setSweetAlert('Size not found', 'error');
                $this->redirect('/admin/sizes');
            }

            $data = [
                'size' => $size,
                'title' => 'Size Details'
            ];
            
            $this->render("admin/skus/size/show", $data, "Size Details", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_size_show_error', $e->getMessage());
            $this->handleError('Failed to load size details');
        }
    }

    /**
     * Admin: Show create size form
     */
    public function create()
    {
        $this->requireAdmin();
        
        try {
            if ($this->request['method'] === 'POST') {
                return $this->store();
            }
            
            $this->render("admin/skus/size/create", ['title' => 'Create Size'], "Create Size", 'admin');
        } catch (Exception $e) {
            $this->logActivity('size_create_form_error', $e->getMessage());
            $this->handleError('Failed to load create form');
        }
    }

    /**
     * Admin: Store new size
     */
    public function store()
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData(['name', 'abbreviation', 'sort_order', 'status']));
            
            $result = $this->sizeModel->createSize($data);
            
            if ($result['success']) {
                $this->logActivity('size_create', "Created size: {$data['name']}");
                $this->setSweetAlert('Size created successfully', 'success');
                $this->redirect('/admin/sizes');
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to create size: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('size_store_error', $e->getMessage());
            $this->setFlashMessage('Failed to create size', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Show edit size form
     */
    public function edit($id)
    {
        $this->requireAdmin();
        
        try {
            $size = $this->sizeModel->find($id);
            if (!$size) {
                $this->setSweetAlert('Size not found', 'error');
                $this->redirect('/admin/sizes');
            }

            if ($this->request['method'] === 'POST') {
                return $this->update($id);
            }
            
            $this->render("admin/skus/size/edit", ['size' => $size], "Edit Size", 'admin');
        } catch (Exception $e) {
            $this->logActivity('size_edit_form_error', $e->getMessage());
            $this->handleError('Failed to load edit form');
        }
    }

    /**
     * Admin: Update size
     */
    public function update($id)
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData(['name', 'abbreviation', 'sort_order', 'status']));
            
            $result = $this->sizeModel->updateSize($id, $data);
            
            if ($result['success']) {
                $this->logActivity('size_update', "Updated size ID: {$id}");
                $this->setSweetAlert('Size updated successfully', 'success');
                $this->redirect('/admin/sizes');
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to update size: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('size_update_error', $e->getMessage());
            $this->setFlashMessage('Failed to update size', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Delete size
     */
    public function delete($id)
    {
        $this->requireAdmin();
        
        try {
            $result = $this->sizeModel->deleteSize($id);
            
            if ($result['success']) {
                $this->logActivity('size_delete', "Deleted size ID: {$id}");
                $this->setSweetAlert($result['message'], 'success');
            } else {
                $this->setSweetAlert($result['errors']['general'][0] ?? 'Failed to delete size', 'error');
            }
            
            $this->redirect('/admin/sizes');
        } catch (Exception $e) {
            $this->logActivity('size_delete_error', $e->getMessage());
            $this->setSweetAlert('Failed to delete size', 'error');
            $this->redirect('/admin/sizes');
        }
    }

    /**
     * Admin: Reorder sizes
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

            $result = $this->sizeModel->reorderSizes($orders);
            
            if ($result['success']) {
                $this->logActivity('size_reorder', 'Reordered sizes');
                $this->jsonResponse(['success' => true, 'message' => $result['message']]);
            } else {
                $this->jsonResponse(['error' => $result['errors']['general'][0] ?? 'Failed to reorder sizes'], 500);
            }
        } catch (Exception $e) {
            $this->logActivity('size_reorder_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to reorder sizes'], 500);
        }
    }

    /**
     * API: Get active sizes
     */
    public function getActiveSizes()
    {
        try {
            $sizes = $this->sizeModel->getActiveSizes();
            $this->jsonResponse(['sizes' => $sizes]);
        } catch (Exception $e) {
            $this->logActivity('get_active_sizes_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get sizes'], 500);
        }
    }
}
?>