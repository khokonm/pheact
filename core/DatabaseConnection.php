<?php

class DatabaseConnection {
    private static $instance = null;
    private $pdo;
    
    private function __construct() {
        try {
            // Read credentials from config.php
            if (!defined('DB_HOST')) {
                require_once __DIR__ . '/../config.php';
            }
            
            // Build DSN - handle localhost specially for macOS
            $host = DB_HOST;
            if ($host === 'localhost' || $host === '127.0.0.1') {
                // Try common socket locations for macOS
                $socketPaths = [
                    '/tmp/mysql.sock',
                    '/var/run/mysqld/mysqld.sock',
                    '/Applications/MAMP/tmp/mysql/mysql.sock',
                    '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock'
                ];
                
                $socketFound = false;
                foreach ($socketPaths as $socket) {
                    if (file_exists($socket)) {
                        $dsn = "mysql:unix_socket=$socket;dbname=" . DB_NAME . ";charset=utf8mb4";
                        $socketFound = true;
                        break;
                    }
                }
                
                // If no socket found, try TCP connection
                if (!$socketFound) {
                    $dsn = "mysql:host=127.0.0.1;port=3306;dbname=" . DB_NAME . ";charset=utf8mb4";
                }
            } else {
                $dsn = "mysql:host=" . $host . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            }
            
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
            
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance(): DatabaseConnection {
        if (self::$instance === null) {
            self::$instance = new DatabaseConnection();
        }
        return self::$instance;
    }
    
    public function getPdo(): PDO {
        return $this->pdo;
    }
    
    public function query(string $sql): PDOStatement {
        return $this->pdo->query($sql);
    }
    
    public function execute(string $sql): bool {
        return $this->pdo->exec($sql) !== false;
    }
    
    // Prevent cloning of singleton
    private function __clone() {}
    
    // Prevent unserialization of singleton
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
