<?php
require_once "BaseModel.php";

/**
 * Product Variant Model
 * Handles all product variant related database operations
 */
class ProductVariantModel extends BaseModel
{
    protected $table = 'products_variants';
    protected $fillable = [
        'product_id', 'color_id', 'size_id', 'sku', 'price', 'quantity', 
        'image', 'status', 'weight', 'dimensions'
    ];

    // Variant status constants
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_OUT_OF_STOCK = 'out_of_stock';

    /**
     * Get all product variants with related data
     */
    public function getAllProductVariants()
    {
        try {
            $query = "SELECT pv.*, p.name as product_name, c.name as color_name, 
                             s.name as size_name
                      FROM {$this->table} pv
                      JOIN products p ON pv.product_id = p.id
                      JOIN colors c ON pv.color_id = c.id
                      JOIN sizes s ON pv.size_id = s.id
                      ORDER BY p.name, c.name, s.name";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting all product variants: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get product variants by product ID
     */
    public function getProductVariantsByProductId($productId)
    {
        try {
            $query = "SELECT pv.*, c.name as color_name, s.name as size_name
                      FROM {$this->table} pv
                      JOIN colors c ON pv.color_id = c.id
                      JOIN sizes s ON pv.size_id = s.id
                      WHERE pv.product_id = :product_id
                      ORDER BY c.name, s.name";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':product_id', $productId);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting product variants by product ID: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get variant by SKU
     */
    public function getVariantBySku($sku)
    {
        try {
            $query = "SELECT pv.*, p.name as product_name, c.name as color_name, 
                             s.name as size_name
                      FROM {$this->table} pv
                      JOIN products p ON pv.product_id = p.id
                      JOIN colors c ON pv.color_id = c.id
                      JOIN sizes s ON pv.size_id = s.id
                      WHERE pv.sku = :sku";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':sku', $sku);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting variant by SKU: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create product variant with validation
     */
    public function createProductVariant($data)
    {
        // Validate input data
        $rules = [
            'product_id' => 'required|numeric',
            'color_id' => 'required|numeric',
            'size_id' => 'required|numeric',
            'sku' => 'required|min:3|max:50',
            'price' => 'required|numeric',
            'quantity' => 'required|numeric'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check for duplicate variant (same product, color, size)
        if ($this->checkDuplicateVariant($data['product_id'], $data['color_id'], $data['size_id'])) {
            return ['success' => false, 'errors' => ['general' => ['Variant with this color and size already exists for this product']]];
        }

        // Check for duplicate SKU
        if ($this->first(['sku' => $data['sku']])) {
            return ['success' => false, 'errors' => ['sku' => ['SKU already exists']]];
        }

        // Generate SKU if not provided or invalid
        if (empty($data['sku']) || $this->first(['sku' => $data['sku']])) {
            $data['sku'] = $this->generateSku($data['product_id'], $data['color_id'], $data['size_id']);
        }

        $variantData = [
            'product_id' => (int)$data['product_id'],
            'color_id' => (int)$data['color_id'],
            'size_id' => (int)$data['size_id'],
            'sku' => $data['sku'],
            'price' => (float)$data['price'],
            'quantity' => (int)$data['quantity'],
            'image' => $data['image'] ?? null,
            'status' => $data['status'] ?? self::STATUS_ACTIVE,
            'weight' => isset($data['weight']) ? (float)$data['weight'] : null,
            'dimensions' => $data['dimensions'] ?? null
        ];

        $variant = $this->create($variantData);
        if ($variant) {
            return ['success' => true, 'variant' => $variant, 'id' => $variant['id']];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to create product variant']]];
    }

    /**
     * Update product variant with validation
     */
    public function updateProductVariant($id, $data)
    {
        // Validate input data
        $rules = [
            'product_id' => 'required|numeric',
            'color_id' => 'required|numeric',
            'size_id' => 'required|numeric',
            'sku' => 'required|min:3|max:50',
            'price' => 'required|numeric',
            'quantity' => 'required|numeric'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check for duplicate variant (excluding current variant)
        if ($this->checkDuplicateVariant($data['product_id'], $data['color_id'], $data['size_id'], $id)) {
            return ['success' => false, 'errors' => ['general' => ['Variant with this color and size already exists for this product']]];
        }

        // Check for duplicate SKU (excluding current variant)
        $existingSku = $this->first(['sku' => $data['sku']]);
        if ($existingSku && $existingSku['id'] != $id) {
            return ['success' => false, 'errors' => ['sku' => ['SKU already exists']]];
        }

        $updateData = [
            'product_id' => (int)$data['product_id'],
            'color_id' => (int)$data['color_id'],
            'size_id' => (int)$data['size_id'],
            'sku' => $data['sku'],
            'price' => (float)$data['price'],
            'quantity' => (int)$data['quantity']
        ];

        // Add optional fields if provided
        if (isset($data['image'])) {
            $updateData['image'] = $data['image'];
        }

        if (isset($data['status'])) {
            $updateData['status'] = $data['status'];
        }

        if (isset($data['weight'])) {
            $updateData['weight'] = (float)$data['weight'];
        }

        if (isset($data['dimensions'])) {
            $updateData['dimensions'] = $data['dimensions'];
        }

        if ($this->update($id, $updateData)) {
            $variant = $this->getVariantById($id);
            return ['success' => true, 'variant' => $variant];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to update product variant']]];
    }

    /**
     * Get variant by ID with related data
     */
    public function getVariantById($id)
    {
        try {
            $query = "SELECT pv.*, p.name as product_name, c.name as color_name, 
                             s.name as size_name
                      FROM {$this->table} pv
                      JOIN products p ON pv.product_id = p.id
                      JOIN colors c ON pv.color_id = c.id
                      JOIN sizes s ON pv.size_id = s.id
                      WHERE pv.id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting variant by ID: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check for duplicate variant
     */
    public function checkDuplicateVariant($productId, $colorId, $sizeId, $excludeId = null)
    {
        try {
            $query = "SELECT COUNT(*) as count FROM {$this->table} 
                      WHERE product_id = :product_id AND color_id = :color_id AND size_id = :size_id";
            
            $params = [
                ':product_id' => $productId,
                ':color_id' => $colorId,
                ':size_id' => $sizeId
            ];

            if ($excludeId) {
                $query .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludeId;
            }

            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['count'] > 0;
        } catch (PDOException $e) {
            $this->logError("Error checking duplicate variant: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate unique SKU
     */
    private function generateSku($productId, $colorId, $sizeId)
    {
        try {
            // Get product, color, and size info
            $productQuery = "SELECT name FROM products WHERE id = :id";
            $stmt = $this->conn->prepare($productQuery);
            $stmt->bindParam(':id', $productId);
            $stmt->execute();
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            $colorQuery = "SELECT name FROM colors WHERE id = :id";
            $stmt = $this->conn->prepare($colorQuery);
            $stmt->bindParam(':id', $colorId);
            $stmt->execute();
            $color = $stmt->fetch(PDO::FETCH_ASSOC);

            $sizeQuery = "SELECT name FROM sizes WHERE id = :id";
            $stmt = $this->conn->prepare($sizeQuery);
            $stmt->bindParam(':id', $sizeId);
            $stmt->execute();
            $size = $stmt->fetch(PDO::FETCH_ASSOC);

            // Generate SKU: PROD-COLOR-SIZE-ID
            $productCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $product['name']), 0, 4));
            $colorCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $color['name']), 0, 3));
            $sizeCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $size['name']));
            
            $baseSku = "{$productCode}-{$colorCode}-{$sizeCode}";
            $sku = $baseSku;
            $counter = 1;

            // Ensure uniqueness
            while ($this->first(['sku' => $sku])) {
                $sku = "{$baseSku}-{$counter}";
                $counter++;
            }

            return $sku;
        } catch (PDOException $e) {
            $this->logError("Error generating SKU: " . $e->getMessage());
            return 'SKU-' . time() . '-' . rand(100, 999);
        }
    }

    /**
     * Update variant stock
     */
    public function updateStock($id, $quantity, $operation = 'set')
    {
        try {
            if ($operation === 'decrease') {
                $query = "UPDATE {$this->table} SET quantity = quantity - :quantity 
                          WHERE id = :id AND quantity >= :quantity";
            } elseif ($operation === 'increase') {
                $query = "UPDATE {$this->table} SET quantity = quantity + :quantity WHERE id = :id";
            } else {
                $query = "UPDATE {$this->table} SET quantity = :quantity WHERE id = :id";
            }

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':quantity', $quantity);
            
            $result = $stmt->execute();
            
            // Update status based on stock
            if ($result) {
                $this->updateStockStatus($id);
            }
            
            return $result;
        } catch (PDOException $e) {
            $this->logError("Error updating variant stock: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update variant status based on stock
     */
    private function updateStockStatus($id)
    {
        try {
            $variant = $this->find($id);
            if ($variant) {
                $newStatus = $variant['quantity'] > 0 ? self::STATUS_ACTIVE : self::STATUS_OUT_OF_STOCK;
                
                if ($variant['status'] !== $newStatus) {
                    $this->update($id, ['status' => $newStatus]);
                }
            }
        } catch (PDOException $e) {
            $this->logError("Error updating variant stock status: " . $e->getMessage());
        }
    }

    /**
     * Get low stock variants
     */
    public function getLowStockVariants($threshold = 10)
    {
        try {
            $query = "SELECT pv.*, p.name as product_name, c.name as color_name, 
                             s.name as size_name
                      FROM {$this->table} pv
                      JOIN products p ON pv.product_id = p.id
                      JOIN colors c ON pv.color_id = c.id
                      JOIN sizes s ON pv.size_id = s.id
                      WHERE pv.quantity < :threshold AND pv.quantity > 0
                      ORDER BY pv.quantity ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':threshold', $threshold);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting low stock variants: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get variant statistics
     */
    public function getVariantStats()
    {
        try {
            $stats = [];
            
            // Total variants
            $stats['total_variants'] = $this->count();
            
            // Variants by status
            $statusQuery = "SELECT status, COUNT(*) as count FROM {$this->table} GROUP BY status";
            $statusStmt = $this->conn->prepare($statusQuery);
            $statusStmt->execute();
            $stats['by_status'] = $statusStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Low stock variants
            $stats['low_stock'] = count($this->getLowStockVariants());
            
            // Out of stock variants
            $outOfStockQuery = "SELECT COUNT(*) as count FROM {$this->table} WHERE quantity = 0";
            $outOfStockStmt = $this->conn->prepare($outOfStockQuery);
            $outOfStockStmt->execute();
            $stats['out_of_stock'] = $outOfStockStmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            return $stats;
        } catch (PDOException $e) {
            $this->logError("Error getting variant stats: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Bulk update variant status
     */
    public function bulkUpdateStatus($ids, $status)
    {
        try {
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            $query = "UPDATE {$this->table} SET status = ? WHERE id IN ({$placeholders})";
            
            $params = array_merge([$status], $ids);
            $stmt = $this->conn->prepare($query);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            $this->logError("Error bulk updating variant status: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get variants with pagination
     */
    public function getVariantsPaginated($page = 1, $perPage = 20, $filters = [])
    {
        try {
            $offset = ($page - 1) * $perPage;
            
            $baseQuery = "FROM {$this->table} pv
                          JOIN products p ON pv.product_id = p.id
                          JOIN colors c ON pv.color_id = c.id
                          JOIN sizes s ON pv.size_id = s.id
                          WHERE 1=1";
            
            $params = [];

            // Apply filters
            if (!empty($filters['product_id'])) {
                $baseQuery .= " AND pv.product_id = :product_id";
                $params[':product_id'] = $filters['product_id'];
            }

            if (!empty($filters['status'])) {
                $baseQuery .= " AND pv.status = :status";
                $params[':status'] = $filters['status'];
            }

            if (!empty($filters['search'])) {
                $baseQuery .= " AND (p.name LIKE :search OR pv.sku LIKE :search)";
                $params[':search'] = "%{$filters['search']}%";
            }

            // Get total count
            $countQuery = "SELECT COUNT(*) as total " . $baseQuery;
            $countStmt = $this->conn->prepare($countQuery);
            $countStmt->execute($params);
            $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Get variants
            $query = "SELECT pv.*, p.name as product_name, c.name as color_name, 
                             s.name as size_name " . $baseQuery . 
                     " ORDER BY p.name, c.name, s.name LIMIT :limit OFFSET :offset";
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $variants = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'variants' => $variants,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage)
            ];
        } catch (PDOException $e) {
            $this->logError("Error getting variants paginated: " . $e->getMessage());
            return [
                'variants' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => 0
            ];
        }
    }
}
?>