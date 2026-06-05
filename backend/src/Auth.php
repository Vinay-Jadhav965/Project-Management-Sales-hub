<?php
namespace WEMakeStudio;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth {
    private $db;
    private $secretKey = 'your-secret-key-change-this-in-production';
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function login($username, $password) {
        try {
            $stmt = $this->db->prepare("
                SELECT id, username, email, password_hash, full_name, role, is_active
                FROM users 
                WHERE username = ? OR email = ?
            ");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($password, $user['password_hash'])) {
                return [
                    'success' => false,
                    'message' => 'Invalid username or password'
                ];
            }
            
            if (!$user['is_active']) {
                return [
                    'success' => false,
                    'message' => 'Account is deactivated'
                ];
            }
            
            // Generate JWT token
            $payload = [
                'user_id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'exp' => time() + (60 * 60 * 24) // 24 hours
            ];
            
            $token = JWT::encode($payload, $this->secretKey, 'HS256');
            
            // Remove password hash from response
            unset($user['password_hash']);
            
            return [
                'success' => true,
                'user' => $user,
                'token' => $token
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Login failed: ' . $e->getMessage()
            ];
        }
    }
    
    public function register($userData) {
        try {
            // Check if username or email already exists
            $stmt = $this->db->prepare("
                SELECT id FROM users 
                WHERE username = ? OR email = ?
            ");
            $stmt->execute([$userData['username'], $userData['email']]);
            
            if ($stmt->fetch()) {
                return [
                    'success' => false,
                    'message' => 'Username or email already exists'
                ];
            }
            
            // Hash password
            $passwordHash = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            // Insert new user
            $stmt = $this->db->prepare("
                INSERT INTO users (username, email, password_hash, full_name, role)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userData['username'],
                $userData['email'],
                $passwordHash,
                $userData['full_name'],
                $userData['role'] ?? 'staff'
            ]);
            
            $userId = $this->db->lastInsertId();
            
            return [
                'success' => true,
                'message' => 'User registered successfully',
                'user_id' => $userId
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage()
            ];
        }
    }
    
    public function verifyToken($token) {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, 'HS256'));
            
            // Verify user still exists and is active
            $stmt = $this->db->prepare("
                SELECT id, username, email, full_name, role, is_active
                FROM users 
                WHERE id = ? AND is_active = 1
            ");
            $stmt->execute([$decoded->user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found or inactive'
                ];
            }
            
            return [
                'success' => true,
                'user' => $user
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Invalid token: ' . $e->getMessage()
            ];
        }
    }
    
    public function requireAuth() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/', $authHeader, $matches)) {
            $this->sendUnauthorizedResponse();
            exit;
        }
        
        $token = $matches[1];
        $verification = $this->verifyToken($token);
        
        if (!$verification['success']) {
            $this->sendUnauthorizedResponse();
            exit;
        }
        
        return $verification['user'];
    }
    
    public function requireRole($requiredRole) {
        $user = $this->requireAuth();
        
        $roleHierarchy = [
            'staff' => 1,
            'manager' => 2,
            'admin' => 3
        ];
        
        if ($roleHierarchy[$user['role']] < $roleHierarchy[$requiredRole]) {
            $this->sendForbiddenResponse();
            exit;
        }
        
        return $user;
    }
    
    private function sendUnauthorizedResponse() {
        header('HTTP/1.1 401 Unauthorized');
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized access'
        ]);
    }
    
    private function sendForbiddenResponse() {
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Insufficient permissions'
        ]);
    }
    
    public function updatePassword($userId, $currentPassword, $newPassword) {
        try {
            // Get current password hash
            $stmt = $this->db->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
                return [
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ];
            }
            
            // Update password
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$newPasswordHash, $userId]);
            
            return [
                'success' => true,
                'message' => 'Password updated successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Password update failed: ' . $e->getMessage()
            ];
        }
    }
    
    public function getUsers($role = null) {
        try {
            $query = "SELECT id, username, email, full_name, role, is_active, created_at FROM users";
            $params = [];
            
            if ($role) {
                $query .= " WHERE role = ?";
                $params[] = $role;
            }
            
            $query .= " ORDER BY created_at DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'users' => $users
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch users: ' . $e->getMessage()
            ];
        }
    }
    
    public function updatePassword($userId, $currentPassword, $newPassword) {
        try {
            // Verify current password
            $stmt = $this->db->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
                return [
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ];
            }
            
            // Update password
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("
                UPDATE users 
                SET password_hash = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$newPasswordHash, $userId]);
            
            return [
                'success' => true,
                'message' => 'Password updated successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to update password: ' . $e->getMessage()
            ];
        }
    }
    
    public function requestPasswordReset($email) {
        try {
            // Check if user exists
            $stmt = $this->db->prepare("SELECT id, username, full_name FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'Email address not found'
                ];
            }
            
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store reset token
            $stmt = $this->db->prepare("
                INSERT INTO password_resets (user_id, token, expires_at, created_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at), created_at = VALUES(created_at)
            ");
            $stmt->execute([$user['id'], $token, $expiry]);
            
            // In a real application, you would send an email here
            // For demo purposes, we'll return the token
            return [
                'success' => true,
                'message' => 'Password reset link sent to your email',
                'debug_token' => $token, // Remove this in production
                'reset_url' => "http://localhost/Project Management Sales hub/frontend/reset_password.html?token=" . $token
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to request password reset: ' . $e->getMessage()
            ];
        }
    }
    
    public function verifyResetToken($token) {
        try {
            $stmt = $this->db->prepare("
                SELECT pr.user_id, u.username, u.email
                FROM password_resets pr
                JOIN users u ON pr.user_id = u.id
                WHERE pr.token = ? AND pr.expires_at > NOW() AND pr.used = 0
            ");
            $stmt->execute([$token]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$reset) {
                return [
                    'success' => false,
                    'message' => 'Invalid or expired reset token'
                ];
            }
            
            return [
                'success' => true,
                'user' => $reset
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to verify reset token: ' . $e->getMessage()
            ];
        }
    }
    
    public function resetPassword($token, $newPassword) {
        try {
            // Verify token
            $verification = $this->verifyResetToken($token);
            if (!$verification['success']) {
                return $verification;
            }
            
            // Update password
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("
                UPDATE users 
                SET password_hash = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$newPasswordHash, $verification['user']['user_id']]);
            
            // Mark token as used
            $stmt = $this->db->prepare("
                UPDATE password_resets 
                SET used = 1, used_at = NOW() 
                WHERE token = ?
            ");
            $stmt->execute([$token]);
            
            return [
                'success' => true,
                'message' => 'Password reset successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to reset password: ' . $e->getMessage()
            ];
        }
    }
    
    public function adminPasswordReset($userId, $newPassword) {
        try {
            // Check if user exists
            $stmt = $this->db->prepare("SELECT username, email, full_name FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found'
                ];
            }
            
            // Update password
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("
                UPDATE users 
                SET password_hash = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$newPasswordHash, $userId]);
            
            return [
                'success' => true,
                'message' => "Password reset for {$user['full_name']} ({$user['username']})"
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to reset password: ' . $e->getMessage()
            ];
        }
    }
    
    public function getUsers() {
        try {
            $stmt = $this->db->prepare("
                SELECT id, username, email, full_name, role, is_active, created_at, updated_at
                FROM users 
                ORDER BY created_at DESC
            ");
            $stmt->execute();
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'users' => $users
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch users: ' . $e->getMessage()
            ];
        }
    }
    
    public function updateUser($userId, $userData) {
        try {
            $allowedFields = ['username', 'email', 'full_name', 'role', 'is_active'];
            $updates = [];
            $params = [];
            
            foreach ($userData as $field => $value) {
                if (in_array($field, $allowedFields)) {
                    $updates[] = "$field = ?";
                    $params[] = $value;
                }
            }
            
            if (empty($updates)) {
                return [
                    'success' => false,
                    'message' => 'No valid fields to update'
                ];
            }
            
            $params[] = $userId;
            
            $stmt = $this->db->prepare("
                UPDATE users 
                SET " . implode(', ', $updates) . ", updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute($params);
            
            return [
                'success' => true,
                'message' => 'User updated successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to update user: ' . $e->getMessage()
            ];
        }
    }
    
    public function toggleUserStatus($userId) {
        try {
            $stmt = $this->db->prepare("
                UPDATE users 
                SET is_active = NOT is_active, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
            
            return [
                'success' => true,
                'message' => 'User status updated successfully'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to toggle user status: ' . $e->getMessage()
            ];
        }
    }
    
    public function deleteUser($userId) {
        try {
            // Don't allow deletion of the user who created the record
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = ? AND id != 1");
            $stmt->execute([$userId]);
            
            if ($stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'User deleted successfully'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'Cannot delete this user or user not found'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to delete user: ' . $e->getMessage()
            ];
        }
    }
}
?>
