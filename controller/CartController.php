<?php
require_once "BaseController.php";
require_once "model/CartModel.php";
require_once "model/ProductVariantModel.php";

/**
 * Cart Controller
 * Handles shopping cart operations
 */
class CartController extends BaseController
{
    private $cartModel;
    private $productVariantModel;

    public function __construct()
    {
        parent::__construct();
        $this->cartModel = new CartModel();
        $this->productVariantModel = new ProductVariantModel();
    }

    /**
     * Show cart page
     */
    public function index()
    {
        try {
            $userId = $this->getCurrentUserId();
            $sessionId = $this->getCartSessionId();

            // Merge cart if user is logged in
            if ($userId) {
                $this->cartModel->mergeCart($userId, $sessionId);
            }

            $cartItems = $this->cartModel->getCart($userId, $sessionId);
            $total = $this->cartModel->getCartTotal($userId, $sessionId);
            $itemCount = $this->cartModel->getCartItemCount($userId, $sessionId);

            $data = [
                'cartItems' => $cartItems,
                'total' => $total,
                'itemCount' => $itemCount
            ];

            $this->render("cart/list", $data, "Shopping Cart");
        } catch (Exception $e) {
            $this->logActivity('cart_index_error', $e->getMessage());
            $this->handleError('Failed to load cart');
        }
    }

    /**
     * Add item to cart
     */
    public function addToCart()
    {
        if ($this->request['method'] !== 'POST') {
            $this->jsonResponse(['error' => 'Invalid request method'], 405);
        }

        try {
            $data = $this->sanitizeInput($this->getPostData(['sku', 'quantity', 'price']));
            
            // Validate required fields
            $errors = $this->validateRequired($data, ['sku', 'quantity', 'price']);
            if (!empty($errors)) {
                $this->jsonResponse(['error' => 'Missing required fields'], 400);
            }

            // Validate quantity
            $quantity = (int)$data['quantity'];
            if ($quantity <= 0) {
                $this->jsonResponse(['error' => 'Invalid quantity'], 400);
            }

            // Check if variant exists and has enough stock
            $variant = $this->productVariantModel->getVariantBySku($data['sku']);
            if (!$variant) {
                $this->jsonResponse(['error' => 'Product variant not found'], 404);
            }

            if ($variant['quantity'] < $quantity) {
                $this->jsonResponse(['error' => 'Insufficient stock'], 400);
            }

            // Prepare cart data
            $userId = $this->getCurrentUserId();
            $sessionId = $this->getCartSessionId();

            $cartData = [
                'user_id' => $userId,
                'cart_session' => $userId ? null : $sessionId,
                'sku' => $data['sku'],
                'quantity' => $quantity,
                'price' => (float)$data['price']
            ];

            if ($this->cartModel->addToCart($cartData)) {
                $this->logActivity('cart_add_item', "Added {$quantity} x {$data['sku']} to cart");
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Item added to cart successfully',
                    'cart_count' => $this->cartModel->getCartItemCount($userId, $sessionId)
                ]);
            } else {
                $this->jsonResponse(['error' => 'Failed to add item to cart'], 500);
            }
        } catch (Exception $e) {
            $this->logActivity('cart_add_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to add item to cart'], 500);
        }
    }

    /**
     * Update cart item quantity
     */
    public function updateCart()
    {
        if ($this->request['method'] !== 'POST') {
            $this->jsonResponse(['error' => 'Invalid request method'], 405);
        }

        try {
            $cartId = (int)($_POST['cart_id'] ?? 0);
            $quantity = (int)($_POST['quantity'] ?? 0);

            if ($cartId <= 0) {
                $this->jsonResponse(['error' => 'Invalid cart item ID'], 400);
            }

            $userId = $this->getCurrentUserId();
            $sessionId = $this->getCartSessionId();

            if ($this->cartModel->updateCartQuantity($cartId, $quantity)) {
                $this->logActivity('cart_update', "Updated cart item {$cartId} quantity to {$quantity}");
                
                $total = $this->cartModel->getCartTotal($userId, $sessionId);
                $itemCount = $this->cartModel->getCartItemCount($userId, $sessionId);
                
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Cart updated successfully',
                    'total' => $total,
                    'cart_count' => $itemCount
                ]);
            } else {
                $this->jsonResponse(['error' => 'Failed to update cart'], 500);
            }
        } catch (Exception $e) {
            $this->logActivity('cart_update_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to update cart'], 500);
        }
    }

    /**
     * Remove item from cart
     */
    public function removeFromCart($cartId)
    {
        try {
            $cartId = (int)$cartId;
            if ($cartId <= 0) {
                $this->setSweetAlert('Invalid cart item', 'error');
                $this->redirectBack();
            }

            $userId = $this->getCurrentUserId();
            $sessionId = $this->getCartSessionId();

            if ($this->cartModel->removeFromCart($cartId, $userId, $sessionId)) {
                $this->logActivity('cart_remove', "Removed cart item {$cartId}");
                $this->setSweetAlert('Item removed from cart', 'success');
            } else {
                $this->setSweetAlert('Failed to remove item', 'error');
            }

            $this->redirect('/cart');
        } catch (Exception $e) {
            $this->logActivity('cart_remove_error', $e->getMessage());
            $this->setSweetAlert('Failed to remove item', 'error');
            $this->redirect('/cart');
        }
    }

    /**
     * Clear entire cart
     */
    public function clearCart()
    {
        try {
            $userId = $this->getCurrentUserId();
            $sessionId = $this->getCartSessionId();

            if ($this->cartModel->clearCart($userId, $sessionId)) {
                $this->logActivity('cart_clear', 'Cleared entire cart');
                $this->setSweetAlert('Cart cleared successfully', 'success');
            } else {
                $this->setSweetAlert('Failed to clear cart', 'error');
            }

            $this->redirect('/cart');
        } catch (Exception $e) {
            $this->logActivity('cart_clear_error', $e->getMessage());
            $this->setSweetAlert('Failed to clear cart', 'error');
            $this->redirect('/cart');
        }
    }

    /**
     * Get cart count (AJAX)
     */
    public function getCartCount()
    {
        try {
            $userId = $this->getCurrentUserId();
            $sessionId = $this->getCartSessionId();

            $count = $this->cartModel->getCartItemCount($userId, $sessionId);
            $this->jsonResponse(['count' => $count]);
        } catch (Exception $e) {
            $this->logActivity('cart_count_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get cart count'], 500);
        }
    }

    /**
     * Validate cart before checkout
     */
    public function validateCart()
    {
        try {
            $userId = $this->getCurrentUserId();
            $sessionId = $this->getCartSessionId();

            $validation = $this->cartModel->validateCart($userId, $sessionId);
            $this->jsonResponse($validation);
        } catch (Exception $e) {
            $this->logActivity('cart_validate_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to validate cart'], 500);
        }
    }

    /**
     * Legacy method: addCart (alias for addToCart)
     */
    public function addCart()
    {
        return $this->addToCart();
    }

    /**
     * Legacy method: delete (alias for removeFromCart)
     */
    public function delete($cartId)
    {
        return $this->removeFromCart($cartId);
    }

    /**
     * Legacy method: deleteAll (alias for clearCart)
     */
    public function deleteAll()
    {
        return $this->clearCart();
    }

    /**
     * Legacy method: update (alias for updateCart)
     */
    public function update()
    {
        return $this->updateCart();
    }
}
?>