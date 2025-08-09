<?php
require_once "BaseModel.php";

/**
 * Size Model
 * Handles all size-related database operations
 */
class SizeModel extends BaseModel
{
    protected $table = 'sizes';
    protected $fillable = ['name', 'abbreviation', 'sort_order', 'status'];

    // Size status constants
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    /**
     * Get all active sizes
     */
    public function getActiveSizes()
    {
        return $this->where(['status' => self::STATUS_ACTIVE], '*');
    }

    /**
     * Get all sizes ordered by sort_order
     */
    public function getAllSizesOrdered()
    {
        try {
            $query = "SELECT * FROM {$this->table} ORDER BY sort_order ASC, name ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting ordered sizes: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create size with validation
     */
    public function createSize($data)
    {
        $rules = [
            'name' => 'required|min:1|max:20'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check for duplicate name
        if ($this->first(['name' => $data['name']])) {
            return ['success' => false, 'errors' => ['name' => ['Size name already exists']]];
        }

        $sizeData = [
            'name' => trim($data['name']),
            'abbreviation' => isset($data['abbreviation']) ? trim($data['abbreviation']) : null,
            'sort_order' => isset($data['sort_order']) ? (int)$data['sort_order'] : 0,
            'status' => $data['status'] ?? self::STATUS_ACTIVE
        ];

        $size = $this->create($sizeData);
        if ($size) {
            return ['success' => true, 'size' => $size];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to create size']]];
    }

    /**
     * Update size with validation
     */
    public function updateSize($id, $data)
    {
        $rules = [
            'name' => 'required|min:1|max:20'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check for duplicate name (excluding current size)
        $existing = $this->first(['name' => $data['name']]);
        if ($existing && $existing['id'] != $id) {
            return ['success' => false, 'errors' => ['name' => ['Size name already exists']]];
        }

        $updateData = [
            'name' => trim($data['name']),
            'abbreviation' => isset($data['abbreviation']) ? trim($data['abbreviation']) : null,
            'sort_order' => isset($data['sort_order']) ? (int)$data['sort_order'] : 0,
            'status' => $data['status'] ?? self::STATUS_ACTIVE
        ];

        if ($this->update($id, $updateData)) {
            $size = $this->find($id);
            return ['success' => true, 'size' => $size];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to update size']]];
    }

    /**
     * Delete size (check for product variants first)
     */
    public function deleteSize($id)
    {
        try {
            // Check if size is used in product variants
            $variantCount = $this->getVariantCount($id);
            if ($variantCount > 0) {
                return ['success' => false, 'errors' => ['general' => ['Cannot delete size that is used in product variants']]];
            }

            if ($this->delete($id)) {
                return ['success' => true, 'message' => 'Size deleted successfully'];
            }

            return ['success' => false, 'errors' => ['general' => ['Failed to delete size']]];
        } catch (PDOException $e) {
            $this->logError("Error deleting size: " . $e->getMessage());
            return ['success' => false, 'errors' => ['general' => ['Failed to delete size']]];
        }
    }

    /**
     * Get variant count for a size
     */
    private function getVariantCount($sizeId)
    {
        try {
            $query = "SELECT COUNT(*) as count FROM products_variants WHERE size_id = :size_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':size_id', $sizeId);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['count'];
        } catch (PDOException $e) {
            $this->logError("Error getting variant count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get sizes with usage count
     */
    public function getSizesWithUsageCount()
    {
        try {
            $query = "SELECT s.*, COUNT(pv.id) as usage_count
                      FROM {$this->table} s
                      LEFT JOIN products_variants pv ON s.id = pv.size_id
                      GROUP BY s.id
                      ORDER BY s.sort_order ASC, s.name ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting sizes with usage count: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Reorder sizes
     */
    public function reorderSizes($sizeOrders)
    {
        $this->beginTransaction();
        try {
            foreach ($sizeOrders as $id => $order) {
                $this->update($id, ['sort_order' => (int)$order]);
            }
            
            $this->commit();
            return ['success' => true, 'message' => 'Sizes reordered successfully'];
        } catch (Exception $e) {
            $this->rollback();
            $this->logError("Error reordering sizes: " . $e->getMessage());
            return ['success' => false, 'errors' => ['general' => ['Failed to reorder sizes']]];
        }
    }
}
?>