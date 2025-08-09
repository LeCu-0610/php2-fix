<?php
require_once "BaseController.php";
require_once "model/UserModel.php";
require_once "mail/mailler.php";
require_once "helpers/mail_helper.php";
require_once './vendor/autoload.php';
require_once './env.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

/**
 * Authentication Controller
 * Handles user authentication, registration, and account management
 */
class AuthController extends BaseController
{
    private $userModel;
    private $googleClient;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
        $this->initializeGoogleClient();
    }

    /**
     * Initialize Google OAuth client
     */
    private function initializeGoogleClient()
    {
        $this->googleClient = new Google_Client();
        $this->googleClient->setClientId($_ENV['GOOGLE_CLIENT_ID']);
        $this->googleClient->setClientSecret($_ENV['GOOGLE_CLIENT_SECRET']);
        $this->googleClient->setRedirectUri($_ENV['GOOGLE_REDIRECT_URL']);
        $this->googleClient->addScope("email");
        $this->googleClient->addScope("profile");
    }

    /**
     * Show login form
     */
    public function showLogin()
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/');
        }
        
        $this->render('auth/login', [], 'Login');
    }

    /**
     * Handle login
     */
    public function login()
    {
        if ($this->request['method'] !== 'POST') {
            $this->redirect('/login');
        }

        try {
            $data = $this->sanitizeInput($this->getPostData(['email', 'password']));
            
            // Validate required fields
            $errors = $this->validateRequired($data, ['email', 'password']);
            if (!empty($errors)) {
                $this->setFlashMessage('Please fill in all required fields', 'error');
                $this->redirectBack();
            }

            // Validate email format
            if (!$this->validateEmail($data['email'])) {
                $this->setFlashMessage('Please enter a valid email address', 'error');
                $this->redirectBack();
            }

            // Attempt login
            $user = $this->userModel->login($data['email'], $data['password']);
            
            if ($user) {
                $_SESSION['user'] = $user;
                $_SESSION['users'] = $user; // For backward compatibility
                
                $this->logActivity('user_login', "User {$user['email']} logged in");
                
                // Redirect based on user role
                if ($user['role'] === 'admin') {
                    $this->redirect('/admin');
                } else {
                    $this->redirect('/');
                }
            } else {
                $this->setFlashMessage('Invalid email or password', 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('login_error', $e->getMessage());
            $this->setFlashMessage('Login failed. Please try again.', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Show registration form
     */
    public function showRegister()
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/');
        }
        
        $this->render('auth/register', [], 'Register');
    }

    /**
     * Handle registration
     */
    public function register()
    {
        if ($this->request['method'] !== 'POST') {
            $this->redirect('/register');
        }

        try {
            $data = $this->sanitizeInput($this->getPostData(['name', 'email', 'password', 'phone']));
            
            // Validate required fields
            $errors = $this->validateRequired($data, ['name', 'email', 'password', 'phone']);
            if (!empty($errors)) {
                $this->setFlashMessage('Please fill in all required fields', 'error');
                $this->redirectBack();
            }

            // Additional validations
            if (!$this->validateEmail($data['email'])) {
                $this->setFlashMessage('Please enter a valid email address', 'error');
                $this->redirectBack();
            }

            if (strlen($data['password']) < 6) {
                $this->setFlashMessage('Password must be at least 6 characters long', 'error');
                $this->redirectBack();
            }

            // Attempt registration
            $result = $this->userModel->register($data);
            
            if ($result['success']) {
                $_SESSION['user'] = $result['user'];
                $_SESSION['users'] = $result['user']; // For backward compatibility
                
                $this->logActivity('user_register', "New user registered: {$result['user']['email']}");
                $this->setFlashMessage('Registration successful! Welcome!', 'success');
                $this->redirect('/');
            } else {
                $errorMessage = 'Registration failed: ';
                if (isset($result['errors']['email'])) {
                    $errorMessage .= implode(', ', $result['errors']['email']);
                } else {
                    $errorMessage .= 'Please check your information and try again.';
                }
                
                $this->setFlashMessage($errorMessage, 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('register_error', $e->getMessage());
            $this->setFlashMessage('Registration failed. Please try again.', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Handle logout
     */
    public function logout()
    {
        $user = $this->getCurrentUser();
        if ($user) {
            $this->logActivity('user_logout', "User {$user['email']} logged out");
        }
        
        session_destroy();
        $this->redirect('/login');
    }

    /**
     * Google OAuth redirect
     */
    public function redirectToGoogle()
    {
        $authUrl = $this->googleClient->createAuthUrl();
        $this->redirect($authUrl);
    }

    /**
     * Google OAuth callback
     */
    public function googleCallback()
    {
        if (!isset($_GET['code'])) {
            $this->setFlashMessage('Google authentication failed', 'error');
            $this->redirect('/login');
        }

        try {
            $token = $this->googleClient->fetchAccessTokenWithAuthCode($_GET['code']);
            $this->googleClient->setAccessToken($token);

            $googleService = new \Google\Service\Oauth2($this->googleClient);
            $googleUser = $googleService->userinfo->get();

            $email = $googleUser->email;
            $name = $googleUser->name;

            // Check if user exists
            $existingUser = $this->userModel->getUserByEmail($email);
            
            if ($existingUser) {
                $_SESSION['user'] = $existingUser;
                $_SESSION['users'] = $existingUser;
                $this->logActivity('google_login', "User {$email} logged in via Google");
            } else {
                // Register new user
                $userData = [
                    'name' => $name,
                    'email' => $email,
                    'auth_provider' => 'google'
                ];
                
                $newUser = $this->userModel->registerOAuth($userData);
                if ($newUser) {
                    $_SESSION['user'] = $newUser;
                    $_SESSION['users'] = $newUser;
                    $this->logActivity('google_register', "New user registered via Google: {$email}");
                } else {
                    throw new Exception('Failed to create user account');
                }
            }

            $this->redirect('/');
        } catch (Exception $e) {
            $this->logActivity('google_auth_error', $e->getMessage());
            $this->setFlashMessage('Google authentication failed', 'error');
            $this->redirect('/login');
        }
    }

    /**
     * Show forgot password form
     */
    public function showForgotPassword()
    {
        $this->render('auth/forgot', [], 'Forgot Password');
    }

    /**
     * Handle forgot password
     */
    public function forgotPassword()
    {
        if ($this->request['method'] !== 'POST') {
            $this->redirect('/forgot-password');
        }

        try {
            $email = $this->sanitizeInput($_POST['email'] ?? '');
            
            if (empty($email) || !$this->validateEmail($email)) {
                $this->setFlashMessage('Please enter a valid email address', 'error');
                $this->redirectBack();
            }

            // Check if user exists
            $user = $this->userModel->getUserByEmail($email);
            if (!$user) {
                // Don't reveal if email exists or not for security
                $this->setFlashMessage('If an account with that email exists, a password reset link has been sent.', 'info');
                $this->redirectBack();
            }

            // Generate reset token
            $token = bin2hex(random_bytes(32));
            
            if ($this->userModel->savePasswordResetToken($email, $token)) {
                // Send reset email
                $resetLink = $_SERVER['HTTP_HOST'] . "/reset-password?token=" . $token;
                $subject = "Password Reset Request";
                $message = "Click the following link to reset your password: " . $resetLink;
                
                if (sendMailSafe($email, $user['name'], $subject, $message)) {
                    $this->logActivity('password_reset_sent', "Password reset email sent to {$email}");
                    $this->setFlashMessage('Password reset link has been sent to your email', 'success');
                } else {
                    // For security, don't reveal if email failed - always show success message
                    $this->logActivity('password_reset_attempted', "Password reset attempted for {$email}");
                    $this->setFlashMessage('If an account with that email exists, a password reset link has been sent.', 'info');
                }
            } else {
                $this->setFlashMessage('Failed to process reset request. Please try again.', 'error');
            }
            
            $this->redirectBack();
        } catch (Exception $e) {
            $this->logActivity('forgot_password_error', $e->getMessage());
            $this->setFlashMessage('Failed to process request. Please try again.', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Show reset password form
     */
    public function showResetPassword()
    {
        $token = $_GET['token'] ?? '';
        
        if (empty($token)) {
            $this->setFlashMessage('Invalid reset link', 'error');
            $this->redirect('/login');
        }

        // Verify token is valid
        $user = $this->userModel->getUserByResetToken($token);
        if (!$user) {
            $this->setFlashMessage('Invalid or expired reset link', 'error');
            $this->redirect('/login');
        }

        $this->render('auth/resetpass', ['token' => $token], 'Reset Password');
    }

    /**
     * Handle reset password
     */
    public function resetPassword()
    {
        if ($this->request['method'] !== 'POST') {
            $this->redirect('/login');
        }

        try {
            $data = $this->sanitizeInput($this->getPostData(['token', 'password', 'password_confirmation']));
            
            // Validate required fields
            if (empty($data['token']) || empty($data['password'])) {
                $this->setFlashMessage('Please fill in all required fields', 'error');
                $this->redirectBack();
            }

            // Validate password
            if (strlen($data['password']) < 6) {
                $this->setFlashMessage('Password must be at least 6 characters long', 'error');
                $this->redirectBack();
            }

            if ($data['password'] !== $data['password_confirmation']) {
                $this->setFlashMessage('Passwords do not match', 'error');
                $this->redirectBack();
            }

            // Reset password
            $result = $this->userModel->resetPassword($data['token'], $data['password']);
            
            if ($result['success']) {
                $this->logActivity('password_reset', 'Password reset successfully');
                $this->setFlashMessage('Password reset successfully. Please login with your new password.', 'success');
                $this->redirect('/login');
            } else {
                $errorMessage = isset($result['errors']['token']) ? 'Invalid or expired reset token' : 'Failed to reset password';
                $this->setFlashMessage($errorMessage, 'error');
                $this->redirectBack();
            }
        } catch (Exception $e) {
            $this->logActivity('reset_password_error', $e->getMessage());
            $this->setFlashMessage('Failed to reset password. Please try again.', 'error');
            $this->redirectBack();
        }
    }

    /**
     * Show user profile
     */
    public function showProfile()
    {
        $this->requireAuth();
        
        $user = $this->getCurrentUser();
        $this->render('profile/index', ['user' => $user], 'My Profile');
    }

    /**
     * Update user profile
     */
    public function updateProfile()
    {
        $this->requireAuth();
        
        if ($this->request['method'] !== 'POST') {
            $this->redirect('/profile');
        }

        try {
            $data = $this->sanitizeInput($this->getPostData(['name', 'phone']));
            $userId = $this->getCurrentUserId();
            
            $result = $this->userModel->updateProfile($userId, $data);
            
            if ($result['success']) {
                $_SESSION['user'] = $result['user'];
                $_SESSION['users'] = $result['user'];
                
                $this->logActivity('profile_update', 'Profile updated successfully');
                $this->setFlashMessage('Profile updated successfully', 'success');
            } else {
                $errorMessage = 'Failed to update profile: ';
                if (isset($result['errors'])) {
                    $errorMessage .= implode(', ', array_values($result['errors'])[0]);
                }
                $this->setFlashMessage($errorMessage, 'error');
            }
            
            $this->redirect('/profile');
        } catch (Exception $e) {
            $this->logActivity('profile_update_error', $e->getMessage());
            $this->setFlashMessage('Failed to update profile', 'error');
            $this->redirect('/profile');
        }
    }

    /**
     * Admin: List all users
     */
    public function adminUsers()
    {
        $this->requireAdmin();
        
        try {
            $pagination = $this->getPaginationParams(20);
            $search = $_GET['search'] ?? '';
            
            $result = $this->userModel->getUsersPaginated($pagination['page'], $pagination['per_page'], $search);
            
            $this->render("admin/user/index", [
                'users' => $result['users'],
                'pagination' => $result,
                'search' => $search
            ], "User Management", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_users_error', $e->getMessage());
            $this->handleError('Failed to load users');
        }
    }

    /**
     * Admin: Edit user
     */
    public function adminEditUser($id)
    {
        $this->requireAdmin();
        
        try {
            $user = $this->userModel->getUserById($id);
            if (!$user) {
                $this->setFlashMessage('User not found', 'error');
                $this->redirect('/admin/users');
            }

            if ($this->request['method'] === 'POST') {
                $data = $this->sanitizeInput($this->getPostData(['name', 'phone', 'role']));
                
                if ($this->userModel->updateRole($id, $data['role'], $data['name'], $data['phone'])) {
                    $this->logActivity('admin_user_update', "Updated user {$user['email']}");
                    $this->setSweetAlert('User updated successfully', 'success');
                    $this->redirect('/admin/users');
                } else {
                    $this->setSweetAlert('Failed to update user', 'error');
                }
            }

            $this->render("admin/user/edit", ['user' => $user], "Edit User", 'admin');
        } catch (Exception $e) {
            $this->logActivity('admin_edit_user_error', $e->getMessage());
            $this->handleError('Failed to edit user');
        }
    }

    /**
     * Admin: Delete user
     */
    public function adminDeleteUser($id)
    {
        $this->requireAdmin();
        
        try {
            $user = $this->userModel->getUserById($id);
            if (!$user) {
                $this->setSweetAlert('User not found', 'error');
                $this->redirect('/admin/users');
            }

            // Prevent deleting self
            if ($id == $this->getCurrentUserId()) {
                $this->setSweetAlert('Cannot delete your own account', 'error');
                $this->redirect('/admin/users');
            }

            if ($this->userModel->delete($id)) {
                $this->logActivity('admin_user_delete', "Deleted user {$user['email']}");
                $this->setSweetAlert('User deleted successfully', 'success');
            } else {
                $this->setSweetAlert('Failed to delete user', 'error');
            }
            
            $this->redirect('/admin/users');
        } catch (Exception $e) {
            $this->logActivity('admin_delete_user_error', $e->getMessage());
            $this->setSweetAlert('Failed to delete user', 'error');
            $this->redirect('/admin/users');
        }
    }

    /**
     * Legacy method: indexUser (alias for adminUsers)
     */
    public function indexUser()
    {
        return $this->adminUsers();
    }

    /**
     * Legacy method: editRole (alias for adminEditUser)
     */
    public function editRole($id)
    {
        return $this->adminEditUser($id);
    }

    /**
     * Legacy method: delete (alias for adminDeleteUser)
     */
    public function delete($id)
    {
        return $this->adminDeleteUser($id);
    }

    /**
     * Show user profile by ID (for legacy compatibility)
     */
    public function show($id)
    {
        $this->requireAuth();
        
        // Check if user can view this profile
        $currentUser = $this->getCurrentUser();
        if ($currentUser['id'] != $id && $currentUser['role'] !== 'admin') {
            $this->setSweetAlert('Access denied', 'error');
            $this->redirect('/profile');
        }
        
        try {
            $user = $this->userModel->getUserById($id);
            if (!$user) {
                $this->setSweetAlert('User not found', 'error');
                $this->redirect('/profile');
            }
            
            $this->render('profile/index', ['user' => $user], 'User Profile');
        } catch (Exception $e) {
            $this->logActivity('show_profile_error', $e->getMessage());
            $this->handleError('Failed to load profile');
        }
    }

    /**
     * Handle unauthorized access
     */
    public function unauthorized()
    {
        http_response_code(401);
        $this->render('errors/unauthorized', [], 'Unauthorized');
    }
}
?>