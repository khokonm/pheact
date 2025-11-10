<?php

class AuthController {
    /**
     * Register a new user
     */
    public function register(?array $data): array {
        // Validate input
        if (!$data || !isset($data['email']) || !isset($data['password'])) {
            throw new Exception('Email and password are required', 400);
        }
        
        $email = trim($data['email']);
        $password = $data['password'];
        $name = $data['name'] ?? null;
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format', 400);
        }
        
        // Validate password strength
        if (strlen($password) < 6) {
            throw new Exception('Password must be at least 6 characters', 400);
        }
        
        try {
            // Create user
            $userId = User::create($email, $password, $name);
            
            // Generate token
            $token = AuthMiddleware::generateToken($userId);
            
            // Get user data
            $user = User::findById($userId);
            
            return [
                'success' => true,
                'data' => [
                    'user' => User::getSafeUser($user),
                    'token' => $token
                ]
            ];
            
        } catch (Exception $e) {
            throw new Exception($e->getMessage(), $e->getCode() ?: 400);
        }
    }
    
    /**
     * Login user
     */
    public function login(?array $data): array {
        // Validate input
        if (!$data || !isset($data['email']) || !isset($data['password'])) {
            throw new Exception('Email and password are required', 400);
        }
        
        $email = trim($data['email']);
        $password = $data['password'];
        
        // Find user
        $user = User::findByEmail($email);
        
        if (!$user) {
            throw new Exception('Invalid credentials', 401);
        }
        
        // Verify password
        if (!User::verifyPassword($password, $user['password_hash'])) {
            throw new Exception('Invalid credentials', 401);
        }
        
        // Generate token
        $token = AuthMiddleware::generateToken($user['id']);
        
        return [
            'success' => true,
            'data' => [
                'user' => User::getSafeUser($user),
                'token' => $token
            ]
        ];
    }
    
    /**
     * Logout user (client-side token removal)
     */
    public function logout(): array {
        return [
            'success' => true,
            'message' => 'Logged out successfully'
        ];
    }
    
    /**
     * Get current user
     */
    public function getCurrentUser(int $userId): array {
        $user = User::findById($userId);
        
        if (!$user) {
            throw new Exception('User not found', 404);
        }
        
        return [
            'success' => true,
            'data' => [
                'user' => User::getSafeUser($user)
            ]
        ];
    }
}
