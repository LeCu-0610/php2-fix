<?php
require_once "BaseModel.php";

/**
 * Product Model
 * Handles all product-related database operations
 */
class ProductModel extends BaseModel
{
    protected $table = 'products';
    protected $fillable = [
        'name', 'description', 'price', 'image', 'quantity', 'category_id', 'status', 'featured'
    ];

    // Product status constants
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_OUT_OF_STOCK = 'out_of_stock';

    /**
     * Get all products with category information
     */
    public function getAllProducts()
    {
        try {
            $query = "SELECT p.*, c.name as category_name 
                      FROM {$this->table} p 
                      LEFT JOIN categories c ON p.category_id = c.id 
                      ORDER BY p.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting all products: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get product by ID with category information
     */
    public function getProductById($id)
    {
        try {
            $query = "SELECT p.*, c.name as category_name 
                      FROM {$this->table} p 
                      LEFT JOIN categories c ON p.category_id = c.id 
                      WHERE p.id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting product by ID: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a new product with validation
     */
    public function createProduct($data)
    {
        // Validate input data
        $rules = [
            'name' => 'required|min:2|max:255',
            'description' => 'required|min:10',
            'price' => 'required|numeric',
            'quantity' => 'required|numeric',
            'category_id' => 'required|numeric'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Prepare product data
        $productData = [
            'name' => trim($data['name']),
            'description' => trim($data['description']),
            'price' => (float)$data['price'],
            'image' => isset($data['image']) ? $data['image'] : null,
            'quantity' => (int)$data['quantity'],
            'category_id' => (int)$data['category_id'],
            'status' => $data['status'] ?? self::STATUS_ACTIVE,
            'featured' => isset($data['featured']) ? (bool)$data['featured'] : false
        ];

        $product = $this->create($productData);
        if ($product) {
            return ['success' => true, 'product' => $product, 'id' => $product['id']];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to create product']]];
    }

    /**
     * Update product with validation
     */
    public function updateProduct($id, $data)
    {
        // Validate input data
        $rules = [
            'name' => 'required|min:2|max:255',
            'description' => 'required|min:10',
            'price' => 'required|numeric',
            'quantity' => 'required|numeric',
            'category_id' => 'required|numeric'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Prepare update data
        $updateData = [
            'name' => trim($data['name']),
            'description' => trim($data['description']),
            'price' => (float)$data['price'],
            'quantity' => (int)$data['quantity'],
            'category_id' => (int)$data['category_id'],
        ];

        // Add image if provided
        if (isset($data['image'])) {
            $updateData['image'] = $data['image'];
        }

        // Add status if provided
        if (isset($data['status'])) {
            $updateData['status'] = $data['status'];
        }

        // Add featured flag if provided
        if (isset($data['featured'])) {
            $updateData['featured'] = (bool)$data['featured'];
        }

        if ($this->update($id, $updateData)) {
            $product = $this->getProductById($id);
            return ['success' => true, 'product' => $product];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to update product']]];
    }

    /**
     * Get products by category
     */
    public function getProductsByCategory($categoryId)
    {
        try {
            $query = "SELECT p.*, c.name as category_name 
                      FROM {$this->table} p 
                      LEFT JOIN categories c ON p.category_id = c.id 
                      WHERE p.category_id = :category_id AND p.status = :status 
                      ORDER BY p.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $categoryId);
            $stmt->bindValue(':status', self::STATUS_ACTIVE);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting products by category: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get filtered products with advanced filtering
     */
    public function getProductsFiltered($filters = [])
    {
        try {
            $query = "SELECT p.*, c.name as category_name 
                      FROM {$this->table} p 
                      LEFT JOIN categories c ON p.category_id = c.id 
                      WHERE p.status = :status";
            
            $params = [':status' => self::STATUS_ACTIVE];

            // Category filter
            if (!empty($filters['category_id'])) {
                $query .= " AND p.category_id = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }

            // Price range filter
            if (!empty($filters['price_range'])) {
                $priceParts = explode('-', $filters['price_range']);
                if (count($priceParts) == 2) {
                    $query .= " AND p.price BETWEEN :price_min AND :price_max";
                    $params[':price_min'] = (float)$priceParts[0];
                    $params[':price_max'] = (float)$priceParts[1];
                } elseif (count($priceParts) == 1) {
                    $query .= " AND p.price >= :price_min";
                    $params[':price_min'] = (float)$priceParts[0];
                }
            }

            // Search filter
            if (!empty($filters['search'])) {
                $query .= " AND (p.name LIKE :search OR p.description LIKE :search)";
                $params[':search'] = "%{$filters['search']}%";
            }

            // In stock filter
            if (isset($filters['in_stock']) && $filters['in_stock']) {
                $query .= " AND p.quantity > 0";
            }

            // Featured filter
            if (isset($filters['featured']) && $filters['featured']) {
                $query .= " AND p.featured = 1";
            }

            // Sorting
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'DESC';
            $allowedSorts = ['name', 'price', 'created_at', 'quantity'];
            
            if (in_array($sortBy, $allowedSorts)) {
                $query .= " ORDER BY p.{$sortBy} {$sortOrder}";
            } else {
                $query .= " ORDER BY p.created_at DESC";
            }

            // Pagination
            if (isset($filters['limit'])) {
                $query .= " LIMIT :limit";
                $params[':limit'] = (int)$filters['limit'];
                
                if (isset($filters['offset'])) {
                    $query .= " OFFSET :offset";
                    $params[':offset'] = (int)$filters['offset'];
                }
            }

            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                if ($key === ':limit' || $key === ':offset') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting filtered products: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get featured products
     */
    public function getFeaturedProducts($limit = 6)
    {
        try {
            $query = "SELECT p.*, c.name as category_name 
                      FROM {$this->table} p 
                      LEFT JOIN categories c ON p.category_id = c.id 
                      WHERE p.featured = 1 AND p.status = :status 
                      ORDER BY p.created_at DESC 
                      LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':status', self::STATUS_ACTIVE);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting featured products: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get related products (same category, excluding current product)
     */
    public function getRelatedProducts($productId, $categoryId, $limit = 4)
    {
        try {
            $query = "SELECT p.*, c.name as category_name 
                      FROM {$this->table} p 
                      LEFT JOIN categories c ON p.category_id = c.id 
                      WHERE p.category_id = :category_id 
                      AND p.id != :product_id 
                      AND p.status = :status 
                      ORDER BY RAND() 
                      LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $categoryId);
            $stmt->bindParam(':product_id', $productId);
            $stmt->bindValue(':status', self::STATUS_ACTIVE);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting related products: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Update product stock
     */
    public function updateStock($id, $quantity, $operation = 'set')
    {
        try {
            if ($operation === 'decrease') {
                $query = "UPDATE {$this->table} SET quantity = quantity - :quantity WHERE id = :id AND quantity >= :quantity";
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
            $this->logError("Error updating stock: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update product status based on stock
     */
    private function updateStockStatus($id)
    {
        try {
            $product = $this->find($id);
            if ($product) {
                $newStatus = $product['quantity'] > 0 ? self::STATUS_ACTIVE : self::STATUS_OUT_OF_STOCK;
                
                if ($product['status'] !== $newStatus) {
                    $this->update($id, ['status' => $newStatus]);
                }
            }
        } catch (PDOException $e) {
            $this->logError("Error updating stock status: " . $e->getMessage());
        }
    }

    /**
     * Get product statistics
     */
    public function getProductStats()
    {
        try {
            $stats = [];
            
            // Total products
            $stats['total_products'] = $this->count();
            
            // Products by status
            $statusQuery = "SELECT status, COUNT(*) as count FROM {$this->table} GROUP BY status";
            $statusStmt = $this->conn->prepare($statusQuery);
            $statusStmt->execute();
            $stats['by_status'] = $statusStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Low stock products (quantity < 10)
            $lowStockQuery = "SELECT COUNT(*) as count FROM {$this->table} WHERE quantity < 10 AND quantity > 0";
            $lowStockStmt = $this->conn->prepare($lowStockQuery);
            $lowStockStmt->execute();
            $stats['low_stock'] = $lowStockStmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Out of stock products
            $outOfStockQuery = "SELECT COUNT(*) as count FROM {$this->table} WHERE quantity = 0";
            $outOfStockStmt = $this->conn->prepare($outOfStockQuery);
            $outOfStockStmt->execute();
            $stats['out_of_stock'] = $outOfStockStmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Featured products
            $featuredQuery = "SELECT COUNT(*) as count FROM {$this->table} WHERE featured = 1";
            $featuredStmt = $this->conn->prepare($featuredQuery);
            $featuredStmt->execute();
            $stats['featured'] = $featuredStmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            return $stats;
        } catch (PDOException $e) {
            $this->logError("Error getting product stats: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get low stock products
     */
    public function getLowStockProducts($threshold = 10)
    {
        try {
            $query = "SELECT p.*, c.name as category_name 
                      FROM {$this->table} p 
                      LEFT JOIN categories c ON p.category_id = c.id 
                      WHERE p.quantity < :threshold AND p.quantity > 0 
                      ORDER BY p.quantity ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':threshold', $threshold);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting low stock products: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Search products
     */
    public function searchProducts($searchTerm, $limit = 20)
    {
        try {
            $query = "SELECT p.*, c.name as category_name 
                      FROM {$this->table} p 
                      LEFT JOIN categories c ON p.category_id = c.id 
                      WHERE (p.name LIKE :search OR p.description LIKE :search) 
                      AND p.status = :status 
                      ORDER BY p.name ASC 
                      LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':search', "%{$searchTerm}%");
            $stmt->bindValue(':status', self::STATUS_ACTIVE);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error searching products: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get products with pagination
     */
    public function getProductsPaginated($page = 1, $perPage = 12, $filters = [])
    {
        try {
            $offset = ($page - 1) * $perPage;
            
            // Build base query
            $baseQuery = "FROM {$this->table} p 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          WHERE p.status = :status";
            
            $params = [':status' => self::STATUS_ACTIVE];

            // Apply filters
            if (!empty($filters['category_id'])) {
                $baseQuery .= " AND p.category_id = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }

            if (!empty($filters['search'])) {
                $baseQuery .= " AND (p.name LIKE :search OR p.description LIKE :search)";
                $params[':search'] = "%{$filters['search']}%";
            }

            // Get total count
            $countQuery = "SELECT COUNT(*) as total " . $baseQuery;
            $countStmt = $this->conn->prepare($countQuery);
            $countStmt->execute($params);
            $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Get products
            $query = "SELECT p.*, c.name as category_name " . $baseQuery . 
                     " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'products' => $products,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage)
            ];
        } catch (PDOException $e) {
            $this->logError("Error getting products paginated: " . $e->getMessage());
            return [
                'products' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => 0
            ];
        }
    }

    /**
     * Bulk update product status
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
            $this->logError("Error bulk updating status: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get categories for products
     */
    public function getAllCategories()
    {
        try {
            $query = "SELECT * FROM categories ORDER BY name ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting categories: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Soft delete product
     */
    public function softDelete($id)
    {
        return $this->update($id, [
            'status' => 'deleted',
            'deleted_at' => date('Y-m-d H:i:s')
        ]);
    }
}
?>