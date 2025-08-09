<?php
require_once "BaseModel.php";

/**
 * Category Model
 * Handles all category-related database operations
 */
class CategoryModel extends BaseModel
{
    protected $table = 'categories';
    protected $fillable = ['name', 'description', 'status', 'sort_order'];

    // Category status constants
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    /**
     * Get all active categories
     */
    public function getActiveCategories()
    {
        return $this->where(['status' => self::STATUS_ACTIVE], '*');
    }

    /**
     * Get all categories with product count
     */
    public function getAllCategoriesWithProductCount()
    {
        try {
            $query = "SELECT c.*, COUNT(p.id) as product_count
                      FROM {$this->table} c
                      LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
                      GROUP BY c.id
                      ORDER BY c.sort_order ASC, c.name ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting categories with product count: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create category with validation
     */
    public function createCategory($data)
    {
        $rules = [
            'name' => 'required|min:2|max:100',
            'description' => 'max:500'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check for duplicate name
        if ($this->first(['name' => $data['name']])) {
            return ['success' => false, 'errors' => ['name' => ['Category name already exists']]];
        }

        $categoryData = [
            'name' => trim($data['name']),
            'description' => isset($data['description']) ? trim($data['description']) : null,
            'status' => $data['status'] ?? self::STATUS_ACTIVE,
            'sort_order' => $data['sort_order'] ?? 0
        ];

        $category = $this->create($categoryData);
        if ($category) {
            return ['success' => true, 'category' => $category];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to create category']]];
    }

    /**
     * Update category with validation
     */
    public function updateCategory($id, $data)
    {
        $rules = [
            'name' => 'required|min:2|max:100',
            'description' => 'max:500'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check for duplicate name (excluding current category)
        $existing = $this->first(['name' => $data['name']]);
        if ($existing && $existing['id'] != $id) {
            return ['success' => false, 'errors' => ['name' => ['Category name already exists']]];
        }

        $updateData = [
            'name' => trim($data['name']),
            'description' => isset($data['description']) ? trim($data['description']) : null
        ];

        if (isset($data['status'])) {
            $updateData['status'] = $data['status'];
        }

        if (isset($data['sort_order'])) {
            $updateData['sort_order'] = (int)$data['sort_order'];
        }

        if ($this->update($id, $updateData)) {
            $category = $this->find($id);
            return ['success' => true, 'category' => $category];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to update category']]];
    }

    /**
     * Delete category (check for products first)
     */
    public function deleteCategory($id)
    {
        try {
            // Check if category has products
            $productCount = $this->getProductCount($id);
            if ($productCount > 0) {
                return ['success' => false, 'errors' => ['general' => ['Cannot delete category with existing products']]];
            }

            if ($this->delete($id)) {
                return ['success' => true, 'message' => 'Category deleted successfully'];
            }

            return ['success' => false, 'errors' => ['general' => ['Failed to delete category']]];
        } catch (PDOException $e) {
            $this->logError("Error deleting category: " . $e->getMessage());
            return ['success' => false, 'errors' => ['general' => ['Failed to delete category']]];
        }
    }

    /**
     * Get product count for a category
     */
    private function getProductCount($categoryId)
    {
        try {
            $query = "SELECT COUNT(*) as count FROM products WHERE category_id = :category_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $categoryId);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['count'];
        } catch (PDOException $e) {
            $this->logError("Error getting product count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get category statistics
     */
    public function getCategoryStats()
    {
        try {
            $stats = [];
            
            // Total categories
            $stats['total_categories'] = $this->count();
            
            // Active categories
            $stats['active_categories'] = $this->count(['status' => self::STATUS_ACTIVE]);
            
            // Categories with products
            $query = "SELECT COUNT(DISTINCT c.id) as count 
                      FROM {$this->table} c 
                      INNER JOIN products p ON c.id = p.category_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['categories_with_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            return $stats;
        } catch (PDOException $e) {
            $this->logError("Error getting category stats: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Reorder categories
     */
    public function reorderCategories($categoryOrders)
    {
        $this->beginTransaction();
        try {
            foreach ($categoryOrders as $id => $order) {
                $this->update($id, ['sort_order' => (int)$order]);
            }
            
            $this->commit();
            return ['success' => true, 'message' => 'Categories reordered successfully'];
        } catch (Exception $e) {
            $this->rollback();
            $this->logError("Error reordering categories: " . $e->getMessage());
            return ['success' => false, 'errors' => ['general' => ['Failed to reorder categories']]];
        }
    }
}
?>