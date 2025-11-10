<?php

class MakeControllerCommand {
    private $controllersPath;
    
    public function __construct(?string $controllersPath = null) {
        $this->controllersPath = $controllersPath ?? __DIR__ . '/../../api/controllers';
    }
    
    /**
     * Handle the make:controller command
     */
    public function handle(string $name, array $options = []): void {
        try {
            // Ensure controllers directory exists
            if (!is_dir($this->controllersPath)) {
                mkdir($this->controllersPath, 0755, true);
            }
            
            // Parse and validate controller name
            $className = $this->parseControllerName($name);
            $filename = $className . '.php';
            $filepath = $this->controllersPath . '/' . $filename;
            
            // Check if file already exists
            if (file_exists($filepath)) {
                echo "Controller already exists: {$filename}\n";
                
                // If --model flag is present, still try to create the model
                if (isset($options['model']) && $options['model']) {
                    $this->createModel($name);
                }
                return;
            }
            
            // Generate controller file content
            $content = $this->generateControllerFile($className);
            
            // Write file
            if (file_put_contents($filepath, $content) === false) {
                throw new Exception("Failed to create controller file");
            }
            
            echo "Created controller: {$filename}\n";
            echo "Location: {$filepath}\n";
            
            // If --model flag is present, also create the model
            if (isset($options['model']) && $options['model']) {
                $this->createModel($name);
            }
            
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    /**
     * Parse controller name and ensure it ends with "Controller"
     */
    private function parseControllerName(string $name): string {
        // Remove "Controller" suffix if present to avoid duplication
        $name = preg_replace('/Controller$/i', '', $name);
        
        // Convert to PascalCase
        $className = $this->toPascalCase($name);
        
        // Add "Controller" suffix
        return $className . 'Controller';
    }
    
    /**
     * Convert string to PascalCase
     */
    private function toPascalCase(string $string): string {
        // Handle snake_case, kebab-case, and spaces
        $string = str_replace(['-', '_', ' '], ' ', $string);
        $string = ucwords($string);
        return str_replace(' ', '', $string);
    }
    
    /**
     * Generate controller file content from template
     */
    private function generateControllerFile(string $className): string {
        // Extract base name without "Controller" suffix for model variable
        $baseName = preg_replace('/Controller$/', '', $className);
        $modelVar = lcfirst($baseName) . 'Model';
        
        return <<<PHP
<?php

class {$className} {
    private \${$modelVar};
    
    public function __construct() {
        // Initialize model if needed
        // Example: \$this->{$modelVar} = new {$baseName}();
    }
    
    /**
     * GET /resource - List all items
     */
    public function index(\$userId) {
        // TODO: Implement index logic
        // Example: return \$this->{$modelVar}->findByUserId(\$userId);
        
        return [
            'success' => true,
            'data' => []
        ];
    }
    
    /**
     * GET /resource/{id} - Get single item
     */
    public function show(\$userId, \$id) {
        // TODO: Implement show logic
        // Example:
        // \$item = \$this->{$modelVar}->findById(\$id);
        // if (!\$item || \$item['user_id'] != \$userId) {
        //     throw new Exception('Item not found', 404);
        // }
        // return ['success' => true, 'data' => \$item];
        
        return [
            'success' => true,
            'data' => ['id' => \$id]
        ];
    }
    
    /**
     * POST /resource - Create new item
     */
    public function store(\$userId, \$data) {
        // TODO: Implement store logic
        // Example:
        // \$itemId = \$this->{$modelVar}->create(\$userId, \$data);
        // \$item = \$this->{$modelVar}->findById(\$itemId);
        // return ['success' => true, 'data' => \$item];
        
        return [
            'success' => true,
            'message' => 'Item created successfully'
        ];
    }
    
    /**
     * PUT /resource/{id} - Update item
     */
    public function update(\$userId, \$id, \$data) {
        // TODO: Implement update logic
        // Example:
        // \$item = \$this->{$modelVar}->findById(\$id);
        // if (!\$item || \$item['user_id'] != \$userId) {
        //     throw new Exception('Item not found', 404);
        // }
        // \$this->{$modelVar}->update(\$id, \$data);
        // \$updatedItem = \$this->{$modelVar}->findById(\$id);
        // return ['success' => true, 'data' => \$updatedItem];
        
        return [
            'success' => true,
            'message' => 'Item updated successfully'
        ];
    }
    
    /**
     * DELETE /resource/{id} - Delete item
     */
    public function destroy(\$userId, \$id) {
        // TODO: Implement destroy logic
        // Example:
        // \$item = \$this->{$modelVar}->findById(\$id);
        // if (!\$item || \$item['user_id'] != \$userId) {
        //     throw new Exception('Item not found', 404);
        // }
        // \$this->{$modelVar}->delete(\$id);
        // return ['success' => true, 'message' => 'Item deleted successfully'];
        
        return [
            'success' => true,
            'message' => 'Item deleted successfully'
        ];
    }
}

PHP;
    }
    
    /**
     * Create a model using MakeModelCommand
     */
    private function createModel(string $name): void {
        // Remove "Controller" suffix to get base name for model
        $modelName = preg_replace('/Controller$/i', '', $name);
        
        echo "\nCreating model...\n";
        
        require_once __DIR__ . '/MakeModelCommand.php';
        $makeModelCommand = new MakeModelCommand();
        $makeModelCommand->handle($modelName);
    }
}

