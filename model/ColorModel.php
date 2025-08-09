<?php
require_once "BaseModel.php";

/**
 * Color Model
 * Handles all color-related database operations
 */
class ColorModel extends BaseModel
{
    protected $table = 'colors';
    protected $fillable = ['name', 'hex_code', 'status'];

    // Color status constants
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    /**
     * Get all active colors
     */
    public function getActiveColors()
    {
        return $this->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Create color with validation
     */
    public function createColor($data)
    {
        $rules = [
            'name' => 'required|min:2|max:50'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check for duplicate name
        if ($this->first(['name' => $data['name']])) {
            return ['success' => false, 'errors' => ['name' => ['Color name already exists']]];
        }

        $colorData = [
            'name' => trim($data['name']),
            'hex_code' => isset($data['hex_code']) ? $data['hex_code'] : null,
            'status' => $data['status'] ?? self::STATUS_ACTIVE
        ];

        $color = $this->create($colorData);
        if ($color) {
            return ['success' => true, 'color' => $color];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to create color']]];
    }

    /**
     * Update color with validation
     */
    public function updateColor($id, $data)
    {
        $rules = [
            'name' => 'required|min:2|max:50'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check for duplicate name (excluding current color)
        $existing = $this->first(['name' => $data['name']]);
        if ($existing && $existing['id'] != $id) {
            return ['success' => false, 'errors' => ['name' => ['Color name already exists']]];
        }

        $updateData = [
            'name' => trim($data['name']),
            'hex_code' => isset($data['hex_code']) ? $data['hex_code'] : null,
            'status' => $data['status'] ?? self::STATUS_ACTIVE
        ];

        if ($this->update($id, $updateData)) {
            $color = $this->find($id);
            return ['success' => true, 'color' => $color];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to update color']]];
    }

    /**
     * Delete color (check for product variants first)
     */
    public function deleteColor($id)
    {
        try {
            // Check if color is used in product variants
            $variantCount = $this->getVariantCount($id);
            if ($variantCount > 0) {
                return ['success' => false, 'errors' => ['general' => ['Cannot delete color that is used in product variants']]];
            }

            if ($this->delete($id)) {
                return ['success' => true, 'message' => 'Color deleted successfully'];
            }

            return ['success' => false, 'errors' => ['general' => ['Failed to delete color']]];
        } catch (PDOException $e) {
            $this->logError("Error deleting color: " . $e->getMessage());
            return ['success' => false, 'errors' => ['general' => ['Failed to delete color']]];
        }
    }

    /**
     * Get variant count for a color
     */
    private function getVariantCount($colorId)
    {
        try {
            $query = "SELECT COUNT(*) as count FROM products_variants WHERE color_id = :color_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':color_id', $colorId);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['count'];
        } catch (PDOException $e) {
            $this->logError("Error getting variant count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get colors with usage count
     */
    public function getColorsWithUsageCount()
    {
        try {
            $query = "SELECT c.*, COUNT(pv.id) as usage_count
                      FROM {$this->table} c
                      LEFT JOIN products_variants pv ON c.id = pv.color_id
                      GROUP BY c.id
                      ORDER BY c.name ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting colors with usage count: " . $e->getMessage());
            return [];
        }
    }
}
?>