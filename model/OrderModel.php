<?php
require_once "BaseModel.php";

/**
 * Order Model
 * Handles all order-related database operations
 */
class OrderModel extends BaseModel
{
    protected $table = 'orders';
    protected $fillable = [
        'user_id', 'payment_status', 'payment_method', 'shipping_address', 
        'total_price', 'notes', 'status'
    ];

    // Order status constants
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_SHIPPED = 'shipped';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REFUNDED = 'refunded';

    // Payment status constants
    const PAYMENT_PENDING = 'pending';
    const PAYMENT_COMPLETED = 'completed';
    const PAYMENT_FAILED = 'failed';
    const PAYMENT_REFUNDED = 'refunded';

    // Payment methods
    const PAYMENT_COD = 'cod';
    const PAYMENT_VNPAY = 'vnpay';
    const PAYMENT_MOMO = 'momo';
    const PAYMENT_BANK_TRANSFER = 'bank_transfer';

    /**
     * Get orders for a specific user
     */
    public function getUserOrders($userId, $limit = null)
    {
        try {
            $query = "SELECT oi.id, oi.price, oi.quantity, oi.total_price, 
                             pv.sku, p.name AS product_name, s.name AS size_name, 
                             c.name AS color_name, o.payment_status, o.payment_method, 
                             o.shipping_address, o.created_at, o.updated_at, o.status,
                             p.image AS product_image, o.id as order_id
                      FROM order_items oi
                      INNER JOIN products_variants pv ON oi.product_variant_id = pv.id
                      INNER JOIN products p ON pv.product_id = p.id
                      INNER JOIN sizes s ON pv.size_id = s.id
                      INNER JOIN colors c ON pv.color_id = c.id
                      INNER JOIN {$this->table} o ON oi.order_id = o.id
                      WHERE o.user_id = :user_id
                      ORDER BY o.created_at DESC";

            if ($limit) {
                $query .= " LIMIT :limit";
            }

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            
            if ($limit) {
                $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting user orders: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all orders (admin)
     */
    public function getAllOrders($filters = [])
    {
        try {
            $query = "SELECT o.id AS order_id, o.payment_status, o.payment_method, 
                             o.shipping_address, o.total_price, o.created_at, o.updated_at, 
                             o.status, u.name as customer_name, u.email as customer_email,
                             oi.id AS order_item_id, oi.price, oi.quantity, 
                             oi.total_price AS item_total_price, pv.sku, 
                             p.name AS product_name, s.name AS size_name, 
                             c.name AS color_name, p.image AS product_image
                      FROM {$this->table} o
                      LEFT JOIN users u ON o.user_id = u.id
                      INNER JOIN order_items oi ON o.id = oi.order_id
                      INNER JOIN products_variants pv ON oi.product_variant_id = pv.id
                      INNER JOIN products p ON pv.product_id = p.id
                      INNER JOIN sizes s ON pv.size_id = s.id
                      INNER JOIN colors c ON pv.color_id = c.id
                      WHERE 1=1";

            $params = [];

            // Apply filters
            if (!empty($filters['status'])) {
                $query .= " AND o.status = :status";
                $params[':status'] = $filters['status'];
            }

            if (!empty($filters['payment_status'])) {
                $query .= " AND o.payment_status = :payment_status";
                $params[':payment_status'] = $filters['payment_status'];
            }

            if (!empty($filters['payment_method'])) {
                $query .= " AND o.payment_method = :payment_method";
                $params[':payment_method'] = $filters['payment_method'];
            }

            if (!empty($filters['date_from'])) {
                $query .= " AND DATE(o.created_at) >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $query .= " AND DATE(o.created_at) <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            $query .= " ORDER BY o.created_at DESC";

            if (!empty($filters['limit'])) {
                $query .= " LIMIT :limit";
                $params[':limit'] = (int)$filters['limit'];
            }

            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                if ($key === ':limit') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting all orders: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create a new order with order items
     */
    public function createOrder($orderData, $orderItems)
    {
        $this->beginTransaction();
        try {
            // Validate order data
            $rules = [
                'user_id' => 'numeric',
                'payment_method' => 'required',
                'shipping_address' => 'required|min:10',
                'total_price' => 'required|numeric'
            ];

            $errors = $this->validate($orderData, $rules);
            if (!empty($errors)) {
                $this->rollback();
                return ['success' => false, 'errors' => $errors];
            }

            // Create order
            $orderData['status'] = $orderData['status'] ?? self::STATUS_PENDING;
            $orderData['payment_status'] = $orderData['payment_status'] ?? self::PAYMENT_PENDING;
            
            $order = $this->create($orderData);
            if (!$order) {
                $this->rollback();
                return ['success' => false, 'errors' => ['general' => ['Failed to create order']]];
            }

            // Create order items
            foreach ($orderItems as $item) {
                $itemData = [
                    'order_id' => $order['id'],
                    'product_variant_id' => $item['product_variant_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total_price' => $item['quantity'] * $item['price']
                ];

                $orderItemQuery = "INSERT INTO order_items (order_id, product_variant_id, quantity, price, total_price) 
                                   VALUES (:order_id, :product_variant_id, :quantity, :price, :total_price)";
                $stmt = $this->conn->prepare($orderItemQuery);
                
                foreach ($itemData as $key => $value) {
                    $stmt->bindValue(":{$key}", $value);
                }
                
                if (!$stmt->execute()) {
                    $this->rollback();
                    return ['success' => false, 'errors' => ['general' => ['Failed to create order items']]];
                }

                // Update product variant stock
                $this->updateVariantStock($item['product_variant_id'], $item['quantity']);
            }

            $this->commit();
            return ['success' => true, 'order' => $order, 'order_id' => $order['id']];
        } catch (Exception $e) {
            $this->rollback();
            $this->logError("Error creating order: " . $e->getMessage());
            return ['success' => false, 'errors' => ['general' => ['Failed to create order']]];
        }
    }

    /**
     * Update order status
     */
    public function updateOrderStatus($orderId, $status, $notes = null)
    {
        $allowedStatuses = [
            self::STATUS_PENDING, self::STATUS_PROCESSING, self::STATUS_SHIPPED,
            self::STATUS_DELIVERED, self::STATUS_CANCELLED, self::STATUS_REFUNDED
        ];

        if (!in_array($status, $allowedStatuses)) {
            return ['success' => false, 'errors' => ['status' => ['Invalid order status']]];
        }

        $updateData = ['status' => $status];
        if ($notes) {
            $updateData['notes'] = $notes;
        }

        if ($this->update($orderId, $updateData)) {
            // Handle stock restoration for cancelled orders
            if ($status === self::STATUS_CANCELLED) {
                $this->restoreOrderStock($orderId);
            }
            
            return ['success' => true, 'message' => 'Order status updated successfully'];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to update order status']]];
    }

    /**
     * Update payment status
     */
    public function updatePaymentStatus($orderId, $paymentStatus)
    {
        $allowedStatuses = [
            self::PAYMENT_PENDING, self::PAYMENT_COMPLETED, 
            self::PAYMENT_FAILED, self::PAYMENT_REFUNDED
        ];

        if (!in_array($paymentStatus, $allowedStatuses)) {
            return ['success' => false, 'errors' => ['payment_status' => ['Invalid payment status']]];
        }

        $updateData = ['payment_status' => $paymentStatus];
        
        // Auto-update order status based on payment status
        if ($paymentStatus === self::PAYMENT_COMPLETED) {
            $updateData['status'] = self::STATUS_PROCESSING;
        } elseif ($paymentStatus === self::PAYMENT_FAILED) {
            $updateData['status'] = self::STATUS_CANCELLED;
        }

        if ($this->update($orderId, $updateData)) {
            // Restore stock if payment failed
            if ($paymentStatus === self::PAYMENT_FAILED) {
                $this->restoreOrderStock($orderId);
            }
            
            return ['success' => true, 'message' => 'Payment status updated successfully'];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to update payment status']]];
    }

    /**
     * Get order by tracking ID
     */
    public function getOrderByTrackingId($orderId)
    {
        try {
            $query = "SELECT oi.id, oi.price, oi.quantity, oi.total_price, 
                             pv.sku, p.name AS product_name, s.name AS size_name, 
                             c.name AS color_name, o.payment_status, o.payment_method, 
                             o.shipping_address, o.created_at, o.updated_at, o.status,
                             p.image AS product_image, o.id as order_id, o.notes
                      FROM order_items oi
                      INNER JOIN products_variants pv ON oi.product_variant_id = pv.id
                      INNER JOIN products p ON pv.product_id = p.id
                      INNER JOIN sizes s ON pv.size_id = s.id
                      INNER JOIN colors c ON pv.color_id = c.id
                      INNER JOIN {$this->table} o ON oi.order_id = o.id
                      WHERE o.id = :order_id
                      LIMIT 1";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting order by tracking ID: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get order statistics
     */
    public function getOrderStats($dateRange = null)
    {
        try {
            $stats = [];
            $whereClause = '';
            $params = [];

            if ($dateRange) {
                $whereClause = "WHERE DATE(created_at) >= :date_from AND DATE(created_at) <= :date_to";
                $params[':date_from'] = $dateRange['from'];
                $params[':date_to'] = $dateRange['to'];
            }

            // Total orders
            $totalQuery = "SELECT COUNT(*) as count FROM {$this->table} {$whereClause}";
            $totalStmt = $this->conn->prepare($totalQuery);
            $totalStmt->execute($params);
            $stats['total_orders'] = $totalStmt->fetch(PDO::FETCH_ASSOC)['count'];

            // Orders by status
            $statusQuery = "SELECT status, COUNT(*) as count FROM {$this->table} {$whereClause} GROUP BY status";
            $statusStmt = $this->conn->prepare($statusQuery);
            $statusStmt->execute($params);
            $stats['by_status'] = $statusStmt->fetchAll(PDO::FETCH_ASSOC);

            // Total revenue
            $revenueQuery = "SELECT SUM(total_price) as total FROM {$this->table} 
                            WHERE payment_status = :payment_status {$whereClause}";
            if ($whereClause) {
                $revenueQuery = str_replace($whereClause, "AND " . str_replace("WHERE ", "", $whereClause), $revenueQuery);
            }
            $revenueParams = array_merge([':payment_status' => self::PAYMENT_COMPLETED], $params);
            $revenueStmt = $this->conn->prepare($revenueQuery);
            $revenueStmt->execute($revenueParams);
            $stats['total_revenue'] = $revenueStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

            // Orders by payment method
            $paymentQuery = "SELECT payment_method, COUNT(*) as count FROM {$this->table} {$whereClause} GROUP BY payment_method";
            $paymentStmt = $this->conn->prepare($paymentQuery);
            $paymentStmt->execute($params);
            $stats['by_payment_method'] = $paymentStmt->fetchAll(PDO::FETCH_ASSOC);

            return $stats;
        } catch (PDOException $e) {
            $this->logError("Error getting order stats: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent orders
     */
    public function getRecentOrders($limit = 10)
    {
        try {
            $query = "SELECT o.*, u.name as customer_name, u.email as customer_email
                      FROM {$this->table} o
                      LEFT JOIN users u ON o.user_id = u.id
                      ORDER BY o.created_at DESC
                      LIMIT :limit";

            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting recent orders: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Cancel order
     */
    public function cancelOrder($orderId, $reason = null)
    {
        $this->beginTransaction();
        try {
            // Update order status
            $updateData = [
                'status' => self::STATUS_CANCELLED,
                'notes' => $reason
            ];

            if (!$this->update($orderId, $updateData)) {
                $this->rollback();
                return ['success' => false, 'errors' => ['general' => ['Failed to cancel order']]];
            }

            // Restore stock
            $this->restoreOrderStock($orderId);

            $this->commit();
            return ['success' => true, 'message' => 'Order cancelled successfully'];
        } catch (Exception $e) {
            $this->rollback();
            $this->logError("Error cancelling order: " . $e->getMessage());
            return ['success' => false, 'errors' => ['general' => ['Failed to cancel order']]];
        }
    }

    /**
     * Update product variant stock
     */
    private function updateVariantStock($variantId, $quantity)
    {
        try {
            $query = "UPDATE products_variants SET quantity = quantity - :quantity 
                      WHERE id = :id AND quantity >= :quantity";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $variantId);
            $stmt->bindParam(':quantity', $quantity);
            return $stmt->execute();
        } catch (PDOException $e) {
            $this->logError("Error updating variant stock: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Restore stock for cancelled orders
     */
    private function restoreOrderStock($orderId)
    {
        try {
            $query = "SELECT product_variant_id, quantity FROM order_items WHERE order_id = :order_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':order_id', $orderId);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $updateQuery = "UPDATE products_variants SET quantity = quantity + :quantity WHERE id = :id";
                $updateStmt = $this->conn->prepare($updateQuery);
                $updateStmt->bindParam(':quantity', $item['quantity']);
                $updateStmt->bindParam(':id', $item['product_variant_id']);
                $updateStmt->execute();
            }
        } catch (PDOException $e) {
            $this->logError("Error restoring order stock: " . $e->getMessage());
        }
    }

    /**
     * Get orders with pagination
     */
    public function getOrdersPaginated($page = 1, $perPage = 20, $filters = [])
    {
        try {
            $offset = ($page - 1) * $perPage;
            
            $baseQuery = "FROM {$this->table} o 
                          LEFT JOIN users u ON o.user_id = u.id 
                          WHERE 1=1";
            
            $params = [];

            // Apply filters
            if (!empty($filters['status'])) {
                $baseQuery .= " AND o.status = :status";
                $params[':status'] = $filters['status'];
            }

            if (!empty($filters['search'])) {
                $baseQuery .= " AND (u.name LIKE :search OR u.email LIKE :search OR o.id LIKE :search)";
                $params[':search'] = "%{$filters['search']}%";
            }

            // Get total count
            $countQuery = "SELECT COUNT(*) as total " . $baseQuery;
            $countStmt = $this->conn->prepare($countQuery);
            $countStmt->execute($params);
            $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Get orders
            $query = "SELECT o.*, u.name as customer_name, u.email as customer_email " . 
                     $baseQuery . " ORDER BY o.created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'orders' => $orders,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage)
            ];
        } catch (PDOException $e) {
            $this->logError("Error getting orders paginated: " . $e->getMessage());
            return [
                'orders' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => 0
            ];
        }
    }
}
?>