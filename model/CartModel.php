<?php
require_once "BaseModel.php";

/**
 * Cart Model
 * Handles all shopping cart related database operations
 */
class CartModel extends BaseModel
{
    protected $table = 'carts';
    protected $fillable = ['user_id', 'cart_session', 'sku', 'quantity', 'price'];

    /**
     * Get cart items for user or session
     */
    public function getCart($userId = null, $sessionId = null)
    {
        try {
            if ($userId) {
                $condition = "carts.user_id = :user_id";
                $param = ':user_id';
                $value = $userId;
            } else {
                $condition = "carts.cart_session = :cart_session";
                $param = ':cart_session';
                $value = $sessionId;
            }

            $query = "SELECT carts.*, products.name, products.image,
                             products_variants.id AS product_variant_id,
                             sizes.name AS size_name, colors.name AS color_name,
                             products_variants.quantity as stock_quantity
                      FROM carts
                      INNER JOIN products_variants ON carts.sku = products_variants.sku
                      INNER JOIN products ON products_variants.product_id = products.id
                      INNER JOIN sizes ON products_variants.size_id = sizes.id
                      INNER JOIN colors ON products_variants.color_id = colors.id
                      WHERE {$condition}";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam($param, $value);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error getting cart: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Add item to cart
     */
    public function addToCart($data)
    {
        try {
            // Check if item already exists in cart
            $existingItem = $this->getExistingCartItem($data);
            
            if ($existingItem) {
                // Update quantity
                return $this->updateCartQuantity(
                    $existingItem['id'], 
                    $existingItem['quantity'] + $data['quantity']
                );
            } else {
                // Add new item
                return $this->create($data);
            }
        } catch (PDOException $e) {
            $this->logError("Error adding to cart: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get existing cart item
     */
    private function getExistingCartItem($data)
    {
        $conditions = ['sku' => $data['sku']];
        
        if (!empty($data['user_id'])) {
            $conditions['user_id'] = $data['user_id'];
        } else {
            $conditions['cart_session'] = $data['cart_session'];
        }
        
        return $this->first($conditions);
    }

    /**
     * Update cart item quantity
     */
    public function updateCartQuantity($cartId, $quantity)
    {
        if ($quantity <= 0) {
            return $this->delete($cartId);
        }
        
        return $this->update($cartId, ['quantity' => $quantity]);
    }

    /**
     * Remove item from cart
     */
    public function removeFromCart($cartId, $userId = null, $sessionId = null)
    {
        try {
            $conditions = ['id' => $cartId];
            
            if ($userId) {
                $conditions['user_id'] = $userId;
            } else {
                $conditions['cart_session'] = $sessionId;
            }
            
            $item = $this->first($conditions);
            if ($item) {
                return $this->delete($cartId);
            }
            
            return false;
        } catch (PDOException $e) {
            $this->logError("Error removing from cart: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Merge session cart to user cart when user logs in
     */
    public function mergeCart($userId, $sessionId)
    {
        try {
            $this->beginTransaction();
            
            // Get session cart items
            $sessionItems = $this->where(['cart_session' => $sessionId]);
            
            foreach ($sessionItems as $item) {
                // Check if user already has this item
                $existingItem = $this->first([
                    'user_id' => $userId,
                    'sku' => $item['sku']
                ]);
                
                if ($existingItem) {
                    // Update quantity
                    $newQuantity = $existingItem['quantity'] + $item['quantity'];
                    $this->update($existingItem['id'], ['quantity' => $newQuantity]);
                    
                    // Remove session item
                    $this->delete($item['id']);
                } else {
                    // Transfer to user
                    $this->update($item['id'], [
                        'user_id' => $userId,
                        'cart_session' => null
                    ]);
                }
            }
            
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            $this->logError("Error merging cart: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Clear entire cart
     */
    public function clearCart($userId = null, $sessionId = null)
    {
        try {
            if ($userId) {
                $conditions = ['user_id' => $userId];
            } else {
                $conditions = ['cart_session' => $sessionId];
            }
            
            $items = $this->where($conditions);
            foreach ($items as $item) {
                $this->delete($item['id']);
            }
            
            return true;
        } catch (PDOException $e) {
            $this->logError("Error clearing cart: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get cart total
     */
    public function getCartTotal($userId = null, $sessionId = null)
    {
        $cartItems = $this->getCart($userId, $sessionId);
        $total = 0;
        
        foreach ($cartItems as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        return $total;
    }

    /**
     * Get cart item count
     */
    public function getCartItemCount($userId = null, $sessionId = null)
    {
        $cartItems = $this->getCart($userId, $sessionId);
        $count = 0;
        
        foreach ($cartItems as $item) {
            $count += $item['quantity'];
        }
        
        return $count;
    }

    /**
     * Validate cart items (check stock, prices, etc.)
     */
    public function validateCart($userId = null, $sessionId = null)
    {
        $cartItems = $this->getCart($userId, $sessionId);
        $errors = [];
        
        foreach ($cartItems as $item) {
            // Check stock availability
            if ($item['quantity'] > $item['stock_quantity']) {
                $errors[] = "Insufficient stock for {$item['name']} ({$item['size_name']}, {$item['color_name']})";
            }
            
            // You can add more validations here (price changes, product availability, etc.)
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'items' => $cartItems
        ];
    }
}
?>