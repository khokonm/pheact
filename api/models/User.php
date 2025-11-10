<?php

class User {
    /**
     * Create a new user
     */
    public static function create(string $email, string $password, ?string $name = null): int {
        $db = DatabaseConnection::getInstance()->getPdo();
        
        // Check if email already exists
        if (self::findByEmail($email)) {
            throw new Exception('Email already exists', 400);
        }
        
        $passwordHash = self::hashPassword($password);
        
        $stmt = $db->prepare(
            "INSERT INTO users (email, password_hash, name) VALUES (?, ?, ?)"
        );
        
        $stmt->execute([$email, $passwordHash, $name]);
        
        return (int)$db->lastInsertId();
    }
    
    /**
     * Find user by email
     */
    public static function findByEmail(string $email): ?array {
        $db = DatabaseConnection::getInstance()->getPdo();
        
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $user ?: null;
    }
    
    /**
     * Find user by ID
     */
    public static function findById(int $id): ?array {
        $db = DatabaseConnection::getInstance()->getPdo();
        
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $user ?: null;
    }
    
    /**
     * Verify password against hash
     */
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }
    
    /**
     * Hash password using bcrypt
     */
    private static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    /**
     * Get user without sensitive data
     */
    public static function getSafeUser(array $user): array {
        return [
            'id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'created_at' => $user['created_at']
        ];
    }
}
