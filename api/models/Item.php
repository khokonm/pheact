<?php
// Example model - demonstrates basic database operations
// Replace with your own models as needed

require_once __DIR__ . '/../../core/DatabaseConnection.php';

class Item {
    private $pdo;
    
    public function __construct() {
        $db = DatabaseConnection::getInstance();
        $this->pdo = $db->getPdo();
    }
    
    public function findAll() {
        $stmt = $this->pdo->query("
            SELECT * FROM items 
            ORDER BY created_at DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function findByUserId($userId) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM items 
            WHERE user_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function findById($id) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM items 
            WHERE id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function create($userId, $title, $description = '', $status = 'active') {
        $stmt = $this->pdo->prepare("
            INSERT INTO items (user_id, title, description, status) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $title, $description, $status]);
        return $this->pdo->lastInsertId();
    }
    
    public function update($id, $title, $description, $status) {
        $stmt = $this->pdo->prepare("
            UPDATE items 
            SET title = ?, description = ?, status = ? 
            WHERE id = ?
        ");
        return $stmt->execute([$title, $description, $status, $id]);
    }
    
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM items WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
