<?php
require_once "BaseController.php";
require_once "./env.php";
require_once "./model/OrderModel.php";
require_once './model/CartModel.php';
require_once "./model/UserModel.php";
require_once "./mail/mailler.php";
require_once "helpers/mail_helper.php";

/**
 * VNPay Payment Controller
 * Handles VNPay payment integration
 */
class VnPayController extends BaseController
{
    private $vnp_TmnCode;
    private $vnp_HashSecret;
    private $vnp_Url;
    private $vnp_Returnurl;
    private $orderModel;
    private $cartModel;

    public function __construct()
    {
        parent::__construct();
        $this->vnp_TmnCode = $_ENV['VNPAY_TMN_CODE'];
        $this->vnp_HashSecret = $_ENV['VNPAY_HASH_SECRET'];
        $this->vnp_Url = $_ENV['VNPAY_URL'];
        $this->vnp_Returnurl = $_ENV['VNPAY_RETURN_URL'];
        $this->orderModel = new OrderModel();
        $this->cartModel = new CartModel();
    }

    /**
     * Create VNPay payment URL
     */
    public function createPayment($orderId)
    {
        try {
            $order = $this->orderModel->find($orderId);
            if (!$order) {
                $this->setFlashMessage('Order not found', 'error');
                $this->redirect('/');
            }

            // Check if user owns this order (if not admin)
            if (!$this->isAdmin()) {
                $userId = $this->getCurrentUserId();
                if (!$userId || $order['user_id'] != $userId) {
                    $this->render('unauthorized', [], 'Unauthorized');
                    return;
                }
            }

            // Check if order is already paid
            if ($order['payment_status'] === OrderModel::PAYMENT_COMPLETED) {
                $this->setFlashMessage('Order is already paid', 'info');
                $this->redirect('/orders');
            }

            $vnp_TxnRef = $orderId . '_' . time();
            $vnp_OrderInfo = "Payment for order #" . $orderId;
            $vnp_OrderType = 'billpayment';
            $vnp_Amount = $order['total_price'] * 100; // VNPay uses VND * 100
            $vnp_Locale = 'vn';
            $vnp_BankCode = '';
            $vnp_IpAddr = $_SERVER['REMOTE_ADDR'];

            $inputData = array(
                "vnp_Version" => "2.1.0",
                "vnp_TmnCode" => $this->vnp_TmnCode,
                "vnp_Amount" => $vnp_Amount,
                "vnp_Command" => "pay",
                "vnp_CreateDate" => date('YmdHis'),
                "vnp_CurrCode" => "VND",
                "vnp_IpAddr" => $vnp_IpAddr,
                "vnp_Locale" => $vnp_Locale,
                "vnp_OrderInfo" => $vnp_OrderInfo,
                "vnp_OrderType" => $vnp_OrderType,
                "vnp_ReturnUrl" => $this->vnp_Returnurl,
                "vnp_TxnRef" => $vnp_TxnRef,
            );

            if (isset($vnp_BankCode) && $vnp_BankCode != "") {
                $inputData['vnp_BankCode'] = $vnp_BankCode;
            }

            ksort($inputData);
            $query = "";
            $i = 0;
            $hashdata = "";
            
            foreach ($inputData as $key => $value) {
                if ($i == 1) {
                    $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
                } else {
                    $hashdata .= urlencode($key) . "=" . urlencode($value);
                    $i = 1;
                }
                $query .= urlencode($key) . "=" . urlencode($value) . '&';
            }

            $vnp_Url = $this->vnp_Url . "?" . $query;
            if (isset($this->vnp_HashSecret)) {
                $vnpSecureHash = hash_hmac('sha512', $hashdata, $this->vnp_HashSecret);
                $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
            }

            $this->logActivity('vnpay_payment_create', "Created VNPay payment for order {$orderId}");
            $this->redirect($vnp_Url);
        } catch (Exception $e) {
            $this->logActivity('vnpay_payment_error', $e->getMessage());
            $this->setFlashMessage('Failed to create payment', 'error');
            $this->redirect('/orders');
        }
    }

    /**
     * Handle VNPay return callback
     */
    public function vnpayReturn()
    {
        try {
            $vnp_SecureHash = $_GET['vnp_SecureHash'] ?? '';
            $inputData = array();
            
            foreach ($_GET as $key => $value) {
                if (substr($key, 0, 4) == "vnp_") {
                    $inputData[$key] = $value;
                }
            }
            
            unset($inputData['vnp_SecureHash']);
            ksort($inputData);
            
            $hashData = "";
            $i = 0;
            foreach ($inputData as $key => $value) {
                if ($i == 1) {
                    $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
                } else {
                    $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
                    $i = 1;
                }
            }

            $secureHash = hash_hmac('sha512', $hashData, $this->vnp_HashSecret);
            
            $vnp_TxnRef = $_GET['vnp_TxnRef'] ?? '';
            $vnp_Amount = $_GET['vnp_Amount'] ?? 0;
            $vnp_OrderInfo = $_GET['vnp_OrderInfo'] ?? '';
            $vnp_ResponseCode = $_GET['vnp_ResponseCode'] ?? '';
            $vnp_TransactionNo = $_GET['vnp_TransactionNo'] ?? '';
            $vnp_BankCode = $_GET['vnp_BankCode'] ?? '';
            $vnp_PayDate = $_GET['vnp_PayDate'] ?? '';

            // Extract order ID from transaction reference
            $orderIdParts = explode('_', $vnp_TxnRef);
            $orderId = $orderIdParts[0] ?? 0;

            if ($secureHash == $vnp_SecureHash) {
                $order = $this->orderModel->find($orderId);
                
                if ($order) {
                    if ($vnp_ResponseCode == '00') {
                        // Payment successful
                        $updateResult = $this->orderModel->updatePaymentStatus($orderId, OrderModel::PAYMENT_COMPLETED);
                        
                        if ($updateResult['success']) {
                            $this->logActivity('vnpay_payment_success', "VNPay payment successful for order {$orderId}");
                            
                            // Send confirmation email
                            $this->sendPaymentConfirmationEmail($order);
                            
                            $this->render('order_success', [], 'Payment Successful');
                        } else {
                            $this->logActivity('vnpay_update_error', "Failed to update payment status for order {$orderId}");
                            $this->render('order_errors', ['message' => 'Payment successful but failed to update order status'], 'Payment Error');
                        }
                    } else {
                        // Payment failed
                        $this->orderModel->updatePaymentStatus($orderId, OrderModel::PAYMENT_FAILED);
                        $this->logActivity('vnpay_payment_failed', "VNPay payment failed for order {$orderId}, code: {$vnp_ResponseCode}");
                        
                        $errorMessage = $this->getVnpayErrorMessage($vnp_ResponseCode);
                        $this->render('order_errors', ['message' => $errorMessage], 'Payment Failed');
                    }
                } else {
                    $this->logActivity('vnpay_order_not_found', "Order {$orderId} not found in VNPay callback");
                    $this->render('order_errors', ['message' => 'Order not found'], 'Payment Error');
                }
            } else {
                $this->logActivity('vnpay_hash_invalid', "Invalid hash in VNPay callback for order {$orderId}");
                $this->render('order_errors', ['message' => 'Invalid payment signature'], 'Payment Error');
            }
        } catch (Exception $e) {
            $this->logActivity('vnpay_return_error', $e->getMessage());
            $this->render('order_errors', ['message' => 'Payment processing error'], 'Payment Error');
        }
    }

    /**
     * Handle VNPay IPN (Instant Payment Notification)
     */
    public function vnpayIPN()
    {
        try {
            $vnp_SecureHash = $_GET['vnp_SecureHash'] ?? '';
            $inputData = array();
            
            foreach ($_GET as $key => $value) {
                if (substr($key, 0, 4) == "vnp_") {
                    $inputData[$key] = $value;
                }
            }
            
            unset($inputData['vnp_SecureHash']);
            ksort($inputData);
            
            $hashData = "";
            $i = 0;
            foreach ($inputData as $key => $value) {
                if ($i == 1) {
                    $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
                } else {
                    $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
                    $i = 1;
                }
            }

            $secureHash = hash_hmac('sha512', $hashData, $this->vnp_HashSecret);
            
            $returnData = array();
            
            if ($secureHash == $vnp_SecureHash) {
                $vnp_TxnRef = $_GET['vnp_TxnRef'] ?? '';
                $vnp_ResponseCode = $_GET['vnp_ResponseCode'] ?? '';
                
                // Extract order ID
                $orderIdParts = explode('_', $vnp_TxnRef);
                $orderId = $orderIdParts[0] ?? 0;
                
                $order = $this->orderModel->find($orderId);
                
                if ($order) {
                    if ($order['payment_status'] == OrderModel::PAYMENT_PENDING) {
                        if ($vnp_ResponseCode == '00') {
                            $this->orderModel->updatePaymentStatus($orderId, OrderModel::PAYMENT_COMPLETED);
                            $returnData['RspCode'] = '00';
                            $returnData['Message'] = 'Confirm Success';
                        } else {
                            $this->orderModel->updatePaymentStatus($orderId, OrderModel::PAYMENT_FAILED);
                            $returnData['RspCode'] = '00';
                            $returnData['Message'] = 'Confirm Success';
                        }
                    } else {
                        $returnData['RspCode'] = '02';
                        $returnData['Message'] = 'Order already confirmed';
                    }
                } else {
                    $returnData['RspCode'] = '01';
                    $returnData['Message'] = 'Order not found';
                }
            } else {
                $returnData['RspCode'] = '97';
                $returnData['Message'] = 'Invalid signature';
            }
            
            $this->logActivity('vnpay_ipn', "VNPay IPN processed: " . json_encode($returnData));
            echo json_encode($returnData);
        } catch (Exception $e) {
            $this->logActivity('vnpay_ipn_error', $e->getMessage());
            echo json_encode(['RspCode' => '99', 'Message' => 'Unknown error']);
        }
    }

    /**
     * Get VNPay error message by response code
     */
    private function getVnpayErrorMessage($responseCode)
    {
        $errorMessages = [
            '07' => 'Transaction is being processed',
            '09' => 'Card/Account has not registered for InternetBanking service',
            '10' => 'Incorrect authentication information',
            '11' => 'Transaction timeout',
            '12' => 'Card/Account is locked',
            '13' => 'Wrong OTP',
            '24' => 'Transaction cancelled',
            '51' => 'Insufficient account balance',
            '65' => 'Daily transaction limit exceeded',
            '75' => 'Banking system maintenance',
            '79' => 'Wrong transaction password too many times',
            '99' => 'Unknown error'
        ];

        return $errorMessages[$responseCode] ?? 'Payment failed with unknown error';
    }

    /**
     * Send payment confirmation email
     */
    private function sendPaymentConfirmationEmail($order)
    {
        try {
            // Get user info (you might need to join with users table)
            $userModel = new UserModel();
            $user = $userModel->getUserById($order['user_id']);
            
            if ($user) {
                $subject = "Payment Confirmation - Order #{$order['id']}";
                $message = "Dear {$user['name']},\n\n";
                $message .= "Your payment for order #{$order['id']} has been confirmed.\n\n";
                $message .= "Payment Details:\n";
                $message .= "Amount: " . number_format($order['total_price'], 0, ',', '.') . " VND\n";
                $message .= "Payment Method: VNPay\n";
                $message .= "Payment Date: " . date('Y-m-d H:i:s') . "\n\n";
                $message .= "Your order is now being processed.\n\n";
                $message .= "Thank you for your purchase!";
                
                sendMailSafe($user['email'], $user['name'], $subject, $message);
            }
        } catch (Exception $e) {
            $this->logActivity('vnpay_email_error', $e->getMessage());
        }
    }
}
?>