<?php

/**
 * Middleware Functions
 * Authentication and authorization middleware for the application
 */

/**
 * Check if user is logged in
 */
function checkLogin()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['users']) && !isset($_SESSION['user'])) {
        // Store intended URL for redirect after login
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
        
        header("Location: /login");
        exit;
    }
    
    return true;
}

/**
 * Check if user has admin role
 */
function checkAdmin()
{
    checkLogin();
    
    $user = $_SESSION['users'] ?? $_SESSION['user'] ?? null;
    
    if (!$user || !isset($user['role']) || $user['role'] !== 'admin') {
        header("Location: /unauthorized");
        exit;
    }
    
    return true;
}

/**
 * Check if user is either regular user or admin
 */
function checkUserOrAdmin()
{
    checkLogin();
    
    $user = $_SESSION['users'] ?? $_SESSION['user'] ?? null;
    $role = $user['role'] ?? 'guest';
    
    if (!in_array($role, ['user', 'admin'])) {
        header("Location: /unauthorized");
        exit;
    }
    
    return true;
}

/**
 * Check if user owns the resource or is admin
 */
function checkOwnerOrAdmin($resourceUserId = null)
{
    checkLogin();
    
    $user = $_SESSION['users'] ?? $_SESSION['user'] ?? null;
    $userId = $user['id'] ?? null;
    $role = $user['role'] ?? 'guest';
    
    // Admin can access anything
    if ($role === 'admin') {
        return true;
    }
    
    // If resource user ID is provided, check ownership
    if ($resourceUserId && $userId != $resourceUserId) {
        header("Location: /unauthorized");
        exit;
    }
    
    return true;
}

/**
 * Log incoming requests
 */
function logRequest()
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $timestamp = date('Y-m-d H:i:s');
    
    $logMessage = "[{$timestamp}] {$method} {$uri} - IP: {$ip} - User-Agent: {$userAgent}";
    error_log($logMessage);
    
    return true;
}

/**
 * CSRF Protection Middleware
 */
function csrfProtection()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    
    // Only check CSRF for state-changing requests
    if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'])) {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        
        if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
            http_response_code(419);
            echo json_encode(['error' => 'CSRF token mismatch']);
            exit;
        }
    }
    
    return true;
}

/**
 * Content Type Validation Middleware
 */
function validateContentType($allowedTypes = ['application/json', 'application/x-www-form-urlencoded', 'multipart/form-data'])
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    
    // Only check for methods that typically have content
    if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
        $contentType = explode(';', $contentType)[0]; // Remove charset info
        
        if (!in_array($contentType, $allowedTypes)) {
            http_response_code(415);
            echo json_encode(['error' => 'Unsupported content type']);
            exit;
        }
    }
    
    return true;
}

/**
 * API Authentication Middleware
 */
function apiAuth()
{
    $token = $_SERVER['HTTP_AUTHORIZATION'] ?? $_GET['api_token'] ?? null;
    
    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'API token required']);
        exit;
    }
    
    // Remove "Bearer " prefix if present
    $token = str_replace('Bearer ', '', $token);
    
    // Here you would validate the token against your API keys
    // For now, we'll use a simple check
    $validTokens = [
        'your-api-key-here',
        // Add more API keys as needed
    ];
    
    if (!in_array($token, $validTokens)) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid API token']);
        exit;
    }
    
    return true;
}

/**
 * Maintenance Mode Middleware
 */
function maintenanceMode()
{
    $maintenanceFile = __DIR__ . '/maintenance.flag';
    
    if (file_exists($maintenanceFile)) {
        // Allow admin access during maintenance
        if (isset($_SESSION['users']['role']) && $_SESSION['users']['role'] === 'admin') {
            return true;
        }
        
        http_response_code(503);
        header('Retry-After: 3600'); // Retry after 1 hour
        
        // Try to render maintenance page
        if (class_exists('BladeServiceProvider')) {
            try {
                BladeServiceProvider::render('maintenance', [], 'Site Maintenance');
                exit;
            } catch (Exception $e) {
                // Fall back to simple message
            }
        }
        
        echo "<h1>Site Under Maintenance</h1>";
        echo "<p>We're currently performing maintenance. Please check back later.</p>";
        exit;
    }
    
    return true;
}

/**
 * IP Whitelist Middleware
 */
function ipWhitelist($allowedIps = [])
{
    if (empty($allowedIps)) {
        return true; // No restriction if no IPs specified
    }
    
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Handle proxies
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $clientIp = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } elseif (isset($_SERVER['HTTP_X_REAL_IP'])) {
        $clientIp = $_SERVER['HTTP_X_REAL_IP'];
    }
    
    $clientIp = trim($clientIp);
    
    if (!in_array($clientIp, $allowedIps)) {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }
    
    return true;
}

/**
 * Request Size Limit Middleware
 */
function requestSizeLimit($maxSizeMB = 10)
{
    $contentLength = $_SERVER['CONTENT_LENGTH'] ?? 0;
    $maxSize = $maxSizeMB * 1024 * 1024; // Convert to bytes
    
    if ($contentLength > $maxSize) {
        http_response_code(413);
        echo json_encode(['error' => 'Request too large']);
        exit;
    }
    
    return true;
}

/**
 * Guest Only Middleware (for login/register pages)
 */
function guestOnly()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (isset($_SESSION['users']) || isset($_SESSION['user'])) {
        header("Location: /");
        exit;
    }
    
    return true;
}

/**
 * HTTPS Only Middleware
 */
function httpsOnly()
{
    if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
        $httpsUrl = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        header("Location: {$httpsUrl}", true, 301);
        exit;
    }
    
    return true;
}

/**
 * Cache Headers Middleware
 */
function cacheHeaders($maxAge = 3600, $public = true)
{
    $cacheControl = $public ? 'public' : 'private';
    $cacheControl .= ", max-age={$maxAge}";
    
    header("Cache-Control: {$cacheControl}");
    header("Expires: " . gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT');
    
    return true;
}

/**
 * No Cache Headers Middleware
 */
function noCache()
{
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
    
    return true;
}

/**
 * Security Headers Middleware
 */
function securityHeaders()
{
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com;");
    
    return true;
}

/**
 * JSON Response Middleware
 */
function jsonResponse()
{
    header('Content-Type: application/json; charset=utf-8');
    return true;
}

/**
 * Development Only Middleware
 */
function devOnly()
{
    if (!defined('APP_ENV') || APP_ENV !== 'development') {
        http_response_code(404);
        echo "Not Found";
        exit;
    }
    
    return true;
}
?>