<?php
// Example controller - demonstrates basic CRUD operations
// Replace with your own controllers as needed

require_once __DIR__ . '/../models/Item.php';

class ItemController {
    private $itemModel;
    
    public function __construct() {
        $this->itemModel = new Item();
    }
    
    // GET /api/items - List all items for current user
    public function index($userId) {
        $items = $this->itemModel->findByUserId($userId);
        return ['items' => $items];
    }
    
    // GET /api/items/:id - Get single item
    public function show($userId, $id) {
        $item = $this->itemModel->findById($id);
        
        if (!$item || $item['user_id'] != $userId) {
            http_response_code(404);
            return ['error' => 'Item not found'];
        }
        
        return ['item' => $item];
    }
    
    // POST /api/items - Create new item
    public function store($userId, $data) {
        $title = $data['title'] ?? '';
        $description = $data['description'] ?? '';
        $status = $data['status'] ?? 'active';
        
        if (empty($title)) {
            http_response_code(400);
            return ['error' => 'Title is required'];
        }
        
        $itemId = $this->itemModel->create($userId, $title, $description, $status);
        $item = $this->itemModel->findById($itemId);
        
        return ['item' => $item, 'message' => 'Item created successfully'];
    }
    
    // PUT /api/items/:id - Update item
    public function update($userId, $id, $data) {
        $item = $this->itemModel->findById($id);
        
        if (!$item || $item['user_id'] != $userId) {
            http_response_code(404);
            return ['error' => 'Item not found'];
        }
        
        $title = $data['title'] ?? $item['title'];
        $description = $data['description'] ?? $item['description'];
        $status = $data['status'] ?? $item['status'];
        
        $this->itemModel->update($id, $title, $description, $status);
        $updatedItem = $this->itemModel->findById($id);
        
        return ['item' => $updatedItem, 'message' => 'Item updated successfully'];
    }
    
    // DELETE /api/items/:id - Delete item
    public function destroy($userId, $id) {
        $item = $this->itemModel->findById($id);
        
        if (!$item || $item['user_id'] != $userId) {
            http_response_code(404);
            return ['error' => 'Item not found'];
        }
        
        $this->itemModel->delete($id);
        
        return ['message' => 'Item deleted successfully'];
    }
}
