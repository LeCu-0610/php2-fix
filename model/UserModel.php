<?php
require_once "BaseModel.php";

/**
 * User Model
 * Handles all user-related database operations
 */
class UserModel extends BaseModel
{
    protected $table = 'users';
    protected $fillable = [
        'name', 'email', 'password', 'phone', 'role', 'auth_provider', 'email_verified_at'
    ];
    protected $hidden = ['password'];

    // User roles constants
    const ROLE_USER = 'user';
    const ROLE_ADMIN = 'admin';

    // Auth providers
    const AUTH_LOCAL = 'local';
    const AUTH_GOOGLE = 'google';
    const AUTH_FACEBOOK = 'facebook';

    /**
     * Get all users (admin only)
     */
    public function getAllUsers()
    {
        $users = $this->all();
        return $this->hideFields($users);
    }

    /**
     * Get user by email
     */
    public function getUserByEmail($email)
    {
        $user = $this->first(['email' => $email]);
        return $user ? $this->hideFields($user) : false;
    }

    /**
     * Get user by ID
     */
    public function getUserById($id)
    {
        $user = $this->find($id);
        return $user ? $this->hideFields($user) : false;
    }

    /**
     * Register a new user
     */
    public function register($data)
    {
        // Validate input data
        $rules = [
            'name' => 'required|min:2|max:100',
            'email' => 'required|email|unique',
            'password' => 'required|min:6',
            'phone' => 'required|min:10|max:15'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check if email already exists
        if ($this->checkEmailExists($data['email'])) {
            return ['success' => false, 'errors' => ['email' => ['Email already exists']]];
        }

        // Hash password and create user
        $userData = [
            'name' => trim($data['name']),
            'email' => trim(strtolower($data['email'])),
            'password' => $this->hashPassword($data['password']),
            'phone' => trim($data['phone']),
            'role' => self::ROLE_USER,
            'auth_provider' => self::AUTH_LOCAL
        ];

        $user = $this->create($userData);
        if ($user) {
            return ['success' => true, 'user' => $this->hideFields($user)];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to create user']]];
    }

    /**
     * Register user via OAuth (Google, Facebook, etc.)
     */
    public function registerOAuth($data)
    {
        $userData = [
            'name' => trim($data['name']),
            'email' => trim(strtolower($data['email'])),
            'password' => null, // OAuth users don't have passwords
            'phone' => isset($data['phone']) ? trim($data['phone']) : null,
            'role' => self::ROLE_USER,
            'auth_provider' => $data['auth_provider'] ?? self::AUTH_GOOGLE,
            'email_verified_at' => date('Y-m-d H:i:s') // OAuth emails are pre-verified
        ];

        $user = $this->create($userData);
        return $user ? $this->hideFields($user) : false;
    }

    /**
     * Authenticate user login
     */
    public function login($email, $password)
    {
        try {
            $query = "SELECT * FROM {$this->table} WHERE email = :email AND auth_provider = :auth_provider LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->bindValue(':auth_provider', self::AUTH_LOCAL);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // Update last login time
                $this->updateLastLogin($user['id']);
                return $this->hideFields($user);
            }

            return false;
        } catch (PDOException $e) {
            $this->logError("Login error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update user profile
     */
    public function updateProfile($id, $data)
    {
        $rules = [
            'name' => 'required|min:2|max:100',
            'phone' => 'required|min:10|max:15'
        ];

        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $updateData = [
            'name' => trim($data['name']),
            'phone' => trim($data['phone'])
        ];

        if ($this->update($id, $updateData)) {
            $user = $this->getUserById($id);
            return ['success' => true, 'user' => $user];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to update profile']]];
    }

    /**
     * Update user role (admin only)
     */
    public function updateRole($id, $role, $name = null, $phone = null)
    {
        $updateData = ['role' => $role];
        
        if ($name !== null) {
            $updateData['name'] = trim($name);
        }
        
        if ($phone !== null) {
            $updateData['phone'] = trim($phone);
        }

        return $this->update($id, $updateData);
    }

    /**
     * Change user password
     */
    public function changePassword($id, $currentPassword, $newPassword)
    {
        // Get user with password for verification
        $user = $this->find($id);
        if (!$user) {
            return ['success' => false, 'errors' => ['general' => ['User not found']]];
        }

        // Verify current password
        if (!password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'errors' => ['current_password' => ['Current password is incorrect']]];
        }

        // Validate new password
        $rules = ['password' => 'required|min:6'];
        $errors = $this->validate(['password' => $newPassword], $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Update password
        $updateData = ['password' => $this->hashPassword($newPassword)];
        
        if ($this->update($id, $updateData)) {
            return ['success' => true, 'message' => 'Password updated successfully'];
        }

        return ['success' => false, 'errors' => ['general' => ['Failed to update password']]];
    }

    /**
     * Password reset functionality
     */
    public function savePasswordResetToken($email, $token)
    {
        try {
            $expiry = time() + 3600; // 1 hour expiry
            $query = "INSERT INTO password_resets (email, token, expires_at) 
                      VALUES (:email, :token, :expiry)
                      ON DUPLICATE KEY UPDATE token = :token, expires_at = :expiry";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':expiry', $expiry);
            return $stmt->execute();
        } catch (PDOException $e) {
            $this->logError("Save reset token error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user by reset token
     */
    public function getUserByResetToken($token)
    {
        try {
            $query = "SELECT u.* FROM {$this->table} u 
                      JOIN password_resets pr ON u.email = pr.email 
                      WHERE pr.token = :token AND pr.expires_at > :current_time 
                      LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':current_time', time());
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $user ? $this->hideFields($user) : false;
        } catch (PDOException $e) {
            $this->logError("Get user by reset token error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Reset password using token
     */
    public function resetPassword($token, $newPassword)
    {
        $user = $this->getUserByResetToken($token);
        if (!$user) {
            return ['success' => false, 'errors' => ['token' => ['Invalid or expired reset token']]];
        }

        // Validate new password
        $rules = ['password' => 'required|min:6'];
        $errors = $this->validate(['password' => $newPassword], $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $this->beginTransaction();
        try {
            // Update password
            $updateData = ['password' => $this->hashPassword($newPassword)];
            $this->update($user['id'], $updateData);

            // Delete used reset token
            $this->deletePasswordResetToken($user['email']);

            $this->commit();
            return ['success' => true, 'message' => 'Password reset successfully'];
        } catch (Exception $e) {
            $this->rollback();
            $this->logError("Reset password error: " . $e->getMessage());
            return ['success' => false, 'errors' => ['general' => ['Failed to reset password']]];
        }
    }

    /**
     * Delete password reset token
     */
    public function deletePasswordResetToken($email)
    {
        try {
            $query = "DELETE FROM password_resets WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            return $stmt->execute();
        } catch (PDOException $e) {
            $this->logError("Delete reset token error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if email exists
     */
    public function checkEmailExists($email, $excludeId = null)
    {
        $conditions = ['email' => $email];
        $user = $this->first($conditions);
        
        if (!$user) {
            return false;
        }
        
        // If excluding an ID (for updates), check if it's a different user
        if ($excludeId && $user['id'] == $excludeId) {
            return false;
        }
        
        return true;
    }

    /**
     * Get user role by email
     */
    public function getUserRoleByEmail($email)
    {
        $user = $this->first(['email' => $email]);
        return $user ? $user['role'] : null;
    }

    /**
     * Update last login time
     */
    private function updateLastLogin($id)
    {
        try {
            $query = "UPDATE {$this->table} SET last_login_at = :last_login WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':last_login', date('Y-m-d H:i:s'));
            $stmt->bindParam(':id', $id);
            $stmt->execute();
        } catch (PDOException $e) {
            $this->logError("Update last login error: " . $e->getMessage());
        }
    }

    /**
     * Hash password
     */
    public function hashPassword($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Get users with pagination
     */
    public function getUsersPaginated($page = 1, $perPage = 10, $search = '')
    {
        try {
            $offset = ($page - 1) * $perPage;
            
            $whereClause = '';
            $params = [];
            
            if (!empty($search)) {
                $whereClause = "WHERE name LIKE :search OR email LIKE :search";
                $params[':search'] = "%{$search}%";
            }
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM {$this->table} {$whereClause}";
            $countStmt = $this->conn->prepare($countQuery);
            $countStmt->execute($params);
            $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Get users
            $query = "SELECT * FROM {$this->table} {$whereClause} 
                      ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'users' => $this->hideFields($users),
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage)
            ];
        } catch (PDOException $e) {
            $this->logError("Get users paginated error: " . $e->getMessage());
            return [
                'users' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => 0
            ];
        }
    }

    /**
     * Get user statistics
     */
    public function getUserStats()
    {
        try {
            $stats = [];
            
            // Total users
            $stats['total_users'] = $this->count();
            
            // Users by role
            $roleQuery = "SELECT role, COUNT(*) as count FROM {$this->table} GROUP BY role";
            $roleStmt = $this->conn->prepare($roleQuery);
            $roleStmt->execute();
            $stats['by_role'] = $roleStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // New users this month
            $monthQuery = "SELECT COUNT(*) as count FROM {$this->table} 
                           WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')";
            $monthStmt = $this->conn->prepare($monthQuery);
            $monthStmt->execute();
            $stats['new_this_month'] = $monthStmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            return $stats;
        } catch (PDOException $e) {
            $this->logError("Get user stats error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Soft delete user (mark as inactive instead of deleting)
     */
    public function softDelete($id)
    {
        return $this->update($id, ['status' => 'inactive', 'deleted_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Restore soft deleted user
     */
    public function restore($id)
    {
        return $this->update($id, ['status' => 'active', 'deleted_at' => null]);
    }
}
?>