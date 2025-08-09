<?php
require_once "BaseController.php";
require_once "model/OrderModel.php";
require_once "model/CartModel.php";
require_once "model/ProductVariantModel.php";
require_once "model/UserModel.php";
require_once "mail/mailler.php";
require_once "helpers/mail_helper.php";

/**
 * Order Controller
 * Handles order management and processing
 */
class OrderController extends BaseController
{
    private $orderModel;
    private $cartModel;
    private $variantModel;
    private $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->orderModel = new OrderModel();
        $this->cartModel = new CartModel();
        $this->variantModel = new ProductVariantModel();
        $this->userModel = new UserModel();
    }

    /**
     * User: List user's orders
     */
    public function index()
    {
        $this->requireAuth();
        
        try {
            $userId = $this->getCurrentUserId();
            $orders = $this->orderModel->getUserOrders($userId);
            
            $this->render("order/list", ['orders' => $orders], "My Orders");
        } catch (Exception $e) {
            $this->logActivity('user_orders_error', $e->getMessage());
            $this->handleError('Failed to load orders');
        }
    }

    /**
     * Admin: List all orders
     */
    public function admin()
    {
        $this->requireAdmin();
        
        try {
            $pagination = $this->getPaginationParams(20);
            $filters = $this->getQueryData(['status', 'payment_status', 'payment_method', 'search']);
            
            $result = $this->orderModel->getOrdersPaginated($pagination['page'], $pagination['per_page'], $filters);
            
            $data = [
                'orders' => $result['orders'],
                'pagination' => $result,
                'filters' => $filters,
                'title' => 'Order Management'
            ];
            
            $this->render("order/admin", $data, 'Order Management', 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_orders_error', $e->getMessage());
            $this->handleError('Failed to load orders');
        }
    }

    /**
     * Show order details
     */
    public function show($id)
    {
        try {
            $order = $this->orderModel->getOrderByTrackingId($id);
            if (!$order) {
                $this->setFlashMessage('Order not found', 'error');
                $this->redirectBack();
            }

            // Check if user can view this order
            if (!$this->isAdmin()) {
                $userId = $this->getCurrentUserId();
                if (!$userId || $order['user_id'] != $userId) {
                    $this->render('unauthorized', [], 'Unauthorized');
                    return;
                }
            }

            $this->render("order/show", ['order' => $order], "Order Details");
        } catch (Exception $e) {
            $this->logActivity('order_show_error', $e->getMessage());
            $this->handleError('Failed to load order details');
        }
    }

    /**
     * Show checkout page
     */
    public function checkout()
    {
        $this->requireAuth();
        
        try {
            $userId = $this->getCurrentUserId();
            $sessionId = $this->getCartSessionId();
            
            // Get cart items
            $cartItems = $this->cartModel->getCart($userId, $sessionId);
            if (empty($cartItems)) {
                $this->setFlashMessage('Your cart is empty', 'error');
                $this->redirect('/cart');
            }

            // Validate cart
            $validation = $this->cartModel->validateCart($userId, $sessionId);
            if (!$validation['valid']) {
                $this->setFlashMessage('Cart validation failed: ' . implode(', ', $validation['errors']), 'error');
                $this->redirect('/cart');
            }

            $total = $this->cartModel->getCartTotal($userId, $sessionId);
            $user = $this->getCurrentUser();

            $data = [
                'cartItems' => $cartItems,
                'total' => $total,
                'user' => $user
            ];

            $this->render("checkout/check_out", $data, "Checkout");
        } catch (Exception $e) {
            $this->logActivity('checkout_show_error', $e->getMessage());
            $this->handleError('Failed to load checkout page');
        }
    }

    /**
     * Process checkout
     */
    public function processCheckout()
    {
        $this->requireAuth();
        
        if ($this->request['method'] !== 'POST') {
            $this->redirect('/checkout');
        }

        try {
            $userId = $this->getCurrentUserId();
            $sessionId = $this->getCartSessionId();
            
            // Get and validate form data
            $data = $this->sanitizeInput($this->getPostData([
                'shipping_address', 'payment_method', 'notes'
            ]));
            
            $errors = $this->validateRequired($data, ['shipping_address', 'payment_method']);
            if (!empty($errors)) {
                $this->setFlashMessage('Please fill in all required fields', 'error');
                $this->redirectBack();
            }

            // Get cart items
            $cartItems = $this->cartModel->getCart($userId, $sessionId);
            if (empty($cartItems)) {
                $this->setFlashMessage('Your cart is empty', 'error');
                $this->redirect('/cart');
            }

            // Validate cart again
            $validation = $this->cartModel->validateCart($userId, $sessionId);
            if (!$validation['valid']) {
                $this->setFlashMessage('Cart validation failed: ' . implode(', ', $validation['errors']), 'error');
                $this->redirect('/cart');
            }

            // Calculate total
            $total = $this->cartModel->getCartTotal($userId, $sessionId);

            // Prepare order data
            $orderData = [
                'user_id' => $userId,
                'payment_method' => $data['payment_method'],
                'shipping_address' => $data['shipping_address'],
                'total_price' => $total,
                'notes' => $data['notes'] ?? null,
                'status' => OrderModel::STATUS_PENDING,
                'payment_status' => ($data['payment_method'] === 'cod') ? 
                    OrderModel::PAYMENT_PENDING : OrderModel::PAYMENT_PENDING
            ];

            // Prepare order items
            $orderItems = [];
            foreach ($cartItems as $item) {
                $orderItems[] = [
                    'product_variant_id' => $item['product_variant_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price']
                ];
            }

            // Create order
            $result = $this->orderModel->createOrder($orderData, $orderItems);
            
            if ($result['success']) {
                // Clear cart
                $this->cartModel->clearCart($userId, $sessionId);
                
                $this->logActivity('order_created', "Order {$result['order_id']} created");
                
                // Redirect based on payment method
                if ($data['payment_method'] === 'vnpay') {
                    $this->redirect("/vnpay/payment/{$result['order_id']}");
                } else {
                    $this->setSweetAlert('Order placed successfully!', 'success');
                    $this->redirect('/order-success');
                }
            } else {
                $errorMessage = 'Failed to create order';
                if (isset($result['errors'])) {
                    $errorMessage .= ': ' . implode(', ', array_values($result['errors'])[0]);
                }
                $this->setFlashMessage($errorMessage, 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('checkout_process_error', $e->getMessage());
            $this->setFlashMessage('Failed to process checkout', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Show order success page
     */
    public function orderSuccess()
    {
        $this->render('order_success', [], 'Order Success');
    }

    /**
     * Show order error page
     */
    public function orderError($message = null)
    {
        $data = ['message' => $message ?? 'An error occurred while processing your order'];
        $this->render('order_errors', $data, 'Order Error');
    }

    /**
     * Track order by ID
     */
    public function track()
    {
        try {
            $orderId = $_GET['order_id'] ?? '';
            $order = null;
            
            if (!empty($orderId)) {
                $order = $this->orderModel->getOrderByTrackingId($orderId);
            }

            $this->render('tracking', ['order' => $order], 'Track Order');
        } catch (Exception $e) {
            $this->logActivity('order_track_error', $e->getMessage());
            $this->handleError('Failed to track order');
        }
    }

    /**
     * Legacy method: trackOrder (alias for track)
     */
    public function trackOrder()
    {
        return $this->track();
    }

    /**
     * Legacy method: createOrder (alias for processCheckout)
     */
    public function createOrder()
    {
        return $this->processCheckout();
    }

    /**
     * Admin: Update order status
     */
    public function updateStatus($id)
    {
        $this->requireAdmin();
        
        if ($this->request['method'] !== 'POST') {
            $this->jsonResponse(['error' => 'Invalid request method'], 405);
        }

        try {
            $status = $_POST['status'] ?? '';
            $notes = $_POST['notes'] ?? null;
            
            if (empty($status)) {
                $this->jsonResponse(['error' => 'Status is required'], 400);
            }

            $result = $this->orderModel->updateOrderStatus($id, $status, $notes);
            
            if ($result['success']) {
                $this->logActivity('order_status_update', "Updated order {$id} status to {$status}");
                $this->jsonResponse(['success' => true, 'message' => $result['message']]);
            } else {
                $this->jsonResponse(['error' => $result['errors']['general'][0] ?? 'Failed to update status'], 400);
            }
        } catch (Exception $e) {
            $this->logActivity('order_status_update_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to update order status'], 500);
        }
    }

    /**
     * Admin: Update payment status
     */
    public function updatePaymentStatus($id)
    {
        $this->requireAdmin();
        
        if ($this->request['method'] !== 'POST') {
            $this->jsonResponse(['error' => 'Invalid request method'], 405);
        }

        try {
            $paymentStatus = $_POST['payment_status'] ?? '';
            
            if (empty($paymentStatus)) {
                $this->jsonResponse(['error' => 'Payment status is required'], 400);
            }

            $result = $this->orderModel->updatePaymentStatus($id, $paymentStatus);
            
            if ($result['success']) {
                $this->logActivity('payment_status_update', "Updated order {$id} payment status to {$paymentStatus}");
                $this->jsonResponse(['success' => true, 'message' => $result['message']]);
            } else {
                $this->jsonResponse(['error' => $result['errors']['general'][0] ?? 'Failed to update payment status'], 400);
            }
        } catch (Exception $e) {
            $this->logActivity('payment_status_update_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to update payment status'], 500);
        }
    }

    /**
     * Cancel order
     */
    public function cancel($id)
    {
        try {
            $order = $this->orderModel->find($id);
            if (!$order) {
                $this->setSweetAlert('Order not found', 'error');
                $this->redirectBack();
            }

            // Check permissions
            if (!$this->isAdmin()) {
                $userId = $this->getCurrentUserId();
                if (!$userId || $order['user_id'] != $userId) {
                    $this->render('unauthorized', [], 'Unauthorized');
                    return;
                }
            }

            // Check if order can be cancelled
            if (in_array($order['status'], [OrderModel::STATUS_SHIPPED, OrderModel::STATUS_DELIVERED, OrderModel::STATUS_CANCELLED])) {
                $this->setSweetAlert('Order cannot be cancelled at this stage', 'error');
                $this->redirectBack();
            }

            $reason = $_POST['reason'] ?? 'Cancelled by ' . ($this->isAdmin() ? 'admin' : 'customer');
            $result = $this->orderModel->cancelOrder($id, $reason);
            
            if ($result['success']) {
                $this->logActivity('order_cancel', "Cancelled order {$id}");
                $this->setSweetAlert('Order cancelled successfully', 'success');
            } else {
                $this->setSweetAlert('Failed to cancel order', 'error');
            }
            
            $this->redirectBack();
        } catch (Exception $e) {
            $this->logActivity('order_cancel_error', $e->getMessage());
            $this->setSweetAlert('Failed to cancel order', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Admin: Get order statistics
     */
    public function getStats()
    {
        $this->requireAdmin();
        
        try {
            $dateRange = null;
            if (!empty($_GET['date_from']) && !empty($_GET['date_to'])) {
                $dateRange = [
                    'from' => $_GET['date_from'],
                    'to' => $_GET['date_to']
                ];
            }
            
            $stats = $this->orderModel->getOrderStats($dateRange);
            $this->jsonResponse($stats);
        } catch (Exception $e) {
            $this->logActivity('order_stats_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get order statistics'], 500);
        }
    }

    /**
     * Admin: Get recent orders
     */
    public function getRecentOrders()
    {
        $this->requireAdmin();
        
        try {
            $limit = min(50, max(1, (int)($_GET['limit'] ?? 10)));
            $orders = $this->orderModel->getRecentOrders($limit);
            $this->jsonResponse(['orders' => $orders]);
        } catch (Exception $e) {
            $this->logActivity('recent_orders_error', $e->getMessage());
            $this->jsonResponse(['error' => 'Failed to get recent orders'], 500);
        }
    }

    /**
     * Send order confirmation email
     */
    private function sendOrderConfirmationEmail($order, $user)
    {
        try {
            $subject = "Order Confirmation - Order #{$order['id']}";
            $message = "Dear {$user['name']},\n\n";
            $message .= "Thank you for your order. Your order #{$order['id']} has been received and is being processed.\n\n";
            $message .= "Order Details:\n";
            $message .= "Total: " . number_format($order['total_price'], 0, ',', '.') . " VND\n";
            $message .= "Payment Method: {$order['payment_method']}\n";
            $message .= "Shipping Address: {$order['shipping_address']}\n\n";
            $message .= "You can track your order at: " . $_SERVER['HTTP_HOST'] . "/tracking?order_id={$order['id']}\n\n";
            $message .= "Thank you for shopping with us!";
            
            return sendMailSafe($user['email'], $user['name'], $subject, $message);
        } catch (Exception $e) {
            $this->logActivity('order_email_error', $e->getMessage());
            return false;
        }
    }
}
?>