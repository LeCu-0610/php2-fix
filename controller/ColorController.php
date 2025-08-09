<?php
require_once "BaseController.php";
require_once "model/ColorModel.php";

/**
 * Color Controller
 * Handles color attribute management
 */
class ColorController extends BaseController
{
    private $colorModel;

    public function __construct()
    {
        parent::__construct();
        $this->colorModel = new ColorModel();
    }

    /**
     * Admin: List all colors
     */
    public function index()
    {
        $this->requireAdmin();
        
        try {
            $colors = $this->colorModel->getColorsWithUsageCount();
            
            $data = [
                'colors' => $colors,
                'title' => 'Color Management'
            ];
            
            $this->render("admin/skus/color/index", $data, "Color Management", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_colors_error', $e->getMessage());
            $this->handleError('Failed to load colors');
        }
    }

    /**
     * Admin: Show color details
     */
    public function show($id)
    {
        $this->requireAdmin();
        
        try {
            $color = $this->colorModel->find($id);
            if (!$color) {
                $this->setSweetAlert('Color not found', 'error');
                $this->redirect('/admin/colors');
            }

            $data = [
                'color' => $color,
                'title' => 'Color Details'
            ];
            
            $this->render("admin/skus/color/show", $data, "Color Details", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_color_show_error', $e->getMessage());
            $this->handleError('Failed to load color details');
        }
    }

    /**
     * Admin: Show create color form
     */
    public function create()
    {
        $this->requireAdmin();
        
        try {
            if ($this->request['method'] === 'POST') {
                return $this->store();
            }
            
            $this->render("admin/skus/color/create", ['title' => 'Create Color'], "Create Color", 'admin');
        } catch (Exception $e) {
            $this->logActivity('color_create_form_error', $e->getMessage());
            $this->handleError('Failed to load create form');
        }
    }

    /**
     * Admin: Store new color
     */
    public function store()
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData(['name', 'hex_code', 'status']));
            
            $result = $this->colorModel->createColor($data);
            
            if ($result['success']) {
                $this->logActivity('color_create', "Created color: {$data['name']}");
                $this->setSweetAlert('Color created successfully', 'success');
                $this->redirect('/admin/colors');
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to create color: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('color_store_error', $e->getMessage());
            $this->setFlashMessage('Failed to create color', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Show edit color form
     */
    public function edit($id)
    {
        $this->requireAdmin();
        
        try {
            $color = $this->colorModel->find($id);
            if (!$color) {
                $this->setSweetAlert('Color not found', 'error');
                $this->redirect('/admin/colors');
            }

            if ($this->request['method'] === 'POST') {
                return $this->update($id);
            }
            
            $this->render("admin/skus/color/edit", ['color' => $color], "Edit Color", 'admin');
        } catch (Exception $e) {
            $this->logActivity('color_edit_form_error', $e->getMessage());
            $this->handleError('Failed to load edit form');
        }
    }

    /**
     * Admin: Update color
     */
    public function update($id)
    {
        $this->requireAdmin();
        
        try {
            $data = $this->sanitizeInput($this->getPostData(['name', 'hex_code', 'status']));
            
            $result = $this->colorModel->updateColor($id, $data);
            
            if ($result['success']) {
                $this->logActivity('color_update', "Updated color ID: {$id}");
                $this->setSweetAlert('Color updated successfully', 'success');
                $this->redirect('/admin/colors');
            } else {
                $errors = [];
                if (isset($result['errors'])) {
                    foreach ($result['errors'] as $field => $fieldErrors) {
                        $errors[] = implode(', ', $fieldErrors);
                    }
                }
                $this->setFlashMessage('Failed to update color: ' . implode('; ', $errors), 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('color_update_error', $e->getMessage());
            $this->setFlashMessage('Failed to update color', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Delete color
     */
    public function delete($id)
    {
        $this->requireAdmin();
        
        try {
            $result = $this->colorModel->deleteColor($id);
            
            if ($result['success']) {
                $this->logActivity('color_delete', "Deleted color ID: {$id}");
                $this->setSweetAlert($result['message'], 'success');
            } else {
                $this->setSweetAlert($result['errors']['general'][0] ?? 'Failed to delete color', 'error');
            }
            
            $this->redirect('/admin/colors');
        } catch (Exception $e) {
            $this->logActivity('color_delete_error', $e->getMessage());
            $this->setSweetAlert('Failed to delete color', 'error');
            $this->redirect('/admin/colors');
        }
    }

    /**
     * API: Get active colors
     */
    public function getActiveColors()
    {
        try {
            $colors = $this->colorModel->getActiveColors();
            $this->jsonResponse(['colors' => $colors]);
        } catch (Exception $e) {
            $this->logActivity('get_active_colors_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get colors'], 500);
        }
    }
}
?>