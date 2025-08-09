<?php
require_once "view/helpers.php";
require_once 'core/BladeServiceProvider.php';

/**
 * Base Controller Class
 * Provides common functionality for all controllers
 */
abstract class BaseController
{
    protected $request;
    protected $session;

    public function __construct()
    {
        $this->initializeSession();
        $this->initializeRequest();
    }

    /**
     * Initialize session
     */
    private function initializeSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->session = $_SESSION;
    }

    /**
     * Initialize request data
     */
    private function initializeRequest()
    {
        $this->request = [
            'method' => $_SERVER['REQUEST_METHOD'],
            'get' => $_GET,
            'post' => $_POST,
            'files' => $_FILES,
            'server' => $_SERVER,
            'headers' => getallheaders() ?: []
        ];
    }

    /**
     * Render view using BladeServiceProvider
     */
    protected function render($view, $data = [], $title = null, $layout = null)
    {
        BladeServiceProvider::render($view, $data, $title, $layout);
    }

    /**
     * Redirect to URL
     */
    protected function redirect($url, $statusCode = 302)
    {
        http_response_code($statusCode);
        header("Location: $url");
        exit();
    }

    /**
     * Redirect back with message
     */
    protected function redirectBack($message = null, $type = 'info')
    {
        if ($message) {
            $this->setFlashMessage($message, $type);
        }
        
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($referer);
    }

    /**
     * Set flash message
     */
    protected function setFlashMessage($message, $type = 'info')
    {
        $_SESSION['flash'] = [
            'message' => $message,
            'type' => $type
        ];
    }

    /**
     * Get and clear flash message
     */
    protected function getFlashMessage()
    {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    /**
     * Set SweetAlert message
     */
    protected function setSweetAlert($message, $type = 'success')
    {
        $_SESSION['swal'] = [
            'message' => $message,
            'type' => $type
        ];
    }

    /**
     * Get POST data with validation
     */
    protected function getPostData($fields = [])
    {
        $data = [];
        
        if (empty($fields)) {
            return $_POST;
        }
        
        foreach ($fields as $field) {
            $data[$field] = $_POST[$field] ?? null;
        }
        
        return $data;
    }

    /**
     * Get GET data with validation
     */
    protected function getQueryData($fields = [])
    {
        $data = [];
        
        if (empty($fields)) {
            return $_GET;
        }
        
        foreach ($fields as $field) {
            $data[$field] = $_GET[$field] ?? null;
        }
        
        return $data;
    }

    /**
     * Validate required fields
     */
    protected function validateRequired($data, $requiredFields)
    {
        $errors = [];
        
        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                $errors[$field] = ucfirst($field) . " is required";
            }
        }
        
        return $errors;
    }

    /**
     * Sanitize input data
     */
    protected function sanitizeInput($data)
    {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeInput'], $data);
        }
        
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Check if user is authenticated
     */
    protected function isAuthenticated()
    {
        return isset($_SESSION['user']) || isset($_SESSION['users']);
    }

    /**
     * Get current user
     */
    protected function getCurrentUser()
    {
        return $_SESSION['user'] ?? $_SESSION['users'] ?? null;
    }

    /**
     * Get current user ID
     */
    protected function getCurrentUserId()
    {
        $user = $this->getCurrentUser();
        return $user['id'] ?? null;
    }

    /**
     * Check if user is admin
     */
    protected function isAdmin()
    {
        $user = $this->getCurrentUser();
        return $user && ($user['role'] === 'admin');
    }

    /**
     * Require authentication
     */
    protected function requireAuth()
    {
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
        }
    }

    /**
     * Require admin privileges
     */
    protected function requireAdmin()
    {
        $this->requireAuth();
        
        if (!$this->isAdmin()) {
            $this->render('unauthorized', [], 'Unauthorized');
            exit();
        }
    }

    /**
     * Handle file upload
     */
    protected function handleFileUpload($fileKey, $uploadDir = 'uploads/', $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'])
    {
        if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'No file uploaded or upload error'];
        }

        $file = $_FILES[$fileKey];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];

        // Get file extension
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // Validate file type
        if (!in_array($fileExtension, $allowedTypes)) {
            return ['success' => false, 'message' => 'Invalid file type'];
        }

        // Validate file size (5MB max)
        if ($fileSize > 5 * 1024 * 1024) {
            return ['success' => false, 'message' => 'File too large (max 5MB)'];
        }

        // Generate unique filename
        $newFileName = time() . '_' . uniqid() . '.' . $fileExtension;
        $uploadPath = $uploadDir . $newFileName;

        // Create upload directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Move uploaded file
        if (move_uploaded_file($fileTmpName, $uploadPath)) {
            return ['success' => true, 'filename' => $newFileName, 'path' => $uploadPath];
        }

        return ['success' => false, 'message' => 'Failed to upload file'];
    }

    /**
     * Return JSON response
     */
    protected function jsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    /**
     * Validate email format
     */
    protected function validateEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Generate CSRF token
     */
    protected function generateCsrfToken()
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify CSRF token
     */
    protected function verifyCsrfToken($token)
    {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Get pagination parameters
     */
    protected function getPaginationParams($defaultPerPage = 10)
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(1, min(100, (int)($_GET['per_page'] ?? $defaultPerPage)));
        
        return ['page' => $page, 'per_page' => $perPage];
    }

    /**
     * Log activity
     */
    protected function logActivity($action, $details = null)
    {
        $user = $this->getCurrentUser();
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'user_id' => $user['id'] ?? null,
            'user_email' => $user['email'] ?? 'guest',
            'action' => $action,
            'details' => $details,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        error_log("Activity Log: " . json_encode($logEntry));
    }

    /**
     * Handle errors gracefully
     */
    protected function handleError($message, $statusCode = 500)
    {
        http_response_code($statusCode);
        
        if ($this->request['headers']['Accept'] ?? '' === 'application/json') {
            $this->jsonResponse(['error' => $message], $statusCode);
        } else {
            $this->setFlashMessage($message, 'error');
            $this->render('error', ['message' => $message], 'Error');
        }
    }

    /**
     * Get session cart ID
     */
    protected function getCartSessionId()
    {
        if (!isset($_SESSION['cart_session_id'])) {
            $_SESSION['cart_session_id'] = session_id();
        }
        return $_SESSION['cart_session_id'];
    }
}
?>
