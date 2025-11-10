<?php

class MakeModelCommand {
    private $modelsPath;
    
    public function __construct(?string $modelsPath = null) {
        $this->modelsPath = $modelsPath ?? __DIR__ . '/../../api/models';
    }
    
    /**
     * Handle the make:model command
     */
    public function handle(string $name, array $options = []): void {
        try {
            // Ensure models directory exists
            if (!is_dir($this->modelsPath)) {
                mkdir($this->modelsPath, 0755, true);
            }
            
            // Parse and validate model name
            $className = $this->parseModelName($name);
            $tableName = $this->generateTableName($className);
            $filename = $className . '.php';
            $filepath = $this->modelsPath . '/' . $filename;
            
            // Check if file already exists
            if (file_exists($filepath)) {
                echo "Model already exists: {$filename}\n";
                return;
            }
            
            // Generate model file content
            $content = $this->generateModelFile($className, $tableName);
            
            // Write file
            if (file_put_contents($filepath, $content) === false) {
                throw new Exception("Failed to create model file");
            }
            
            echo "Created model: {$filename}\n";
            echo "Location: {$filepath}\n";
            
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    /**
     * Parse model name and convert to PascalCase
     */
    private function parseModelName(string $name): string {
        // Remove "Model" suffix if present to avoid duplication
        $name = preg_replace('/Model$/i', '', $name);
        
        // Convert to PascalCase
        return $this->toPascalCase($name);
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
     * Generate table name from class name (convert to snake_case plural)
     */
    private function generateTableName(string $className): string {
        // Convert PascalCase to snake_case
        $snakeCase = $this->toSnakeCase($className);
        
        // Pluralize (simple pluralization)
        return $this->pluralize($snakeCase);
    }
    
    /**
     * Convert PascalCase to snake_case
     */
    private function toSnakeCase(string $string): string {
        // Insert underscore before uppercase letters and convert to lowercase
        $snakeCase = preg_replace('/(?<!^)[A-Z]/', '_$0', $string);
        return strtolower($snakeCase);
    }
    
    /**
     * Simple pluralization of table name
     */
    private function pluralize(string $word): string {
        // Handle common irregular plurals
        $irregulars = [
            'person' => 'people',
            'child' => 'children',
            'man' => 'men',
            'woman' => 'women',
            'tooth' => 'teeth',
            'foot' => 'feet',
            'mouse' => 'mice',
            'goose' => 'geese',
        ];
        
        if (isset($irregulars[$word])) {
            return $irregulars[$word];
        }
        
        // Handle words ending in 'y'
        if (preg_match('/[^aeiou]y$/i', $word)) {
            return preg_replace('/y$/i', 'ies', $word);
        }
        
        // Handle words ending in 's', 'ss', 'sh', 'ch', 'x', 'z'
        if (preg_match('/(s|ss|sh|ch|x|z)$/i', $word)) {
            return $word . 'es';
        }
        
        // Default: just add 's'
        return $word . 's';
    }
    
    /**
     * Generate model file content from template
     */
    private function generateModelFile(string $className, string $tableName): string {
        return <<<PHP
<?php

require_once __DIR__ . '/../../core/DatabaseConnection.php';

class {$className} {
    private \$pdo;
    private \$table = '{$tableName}';
    
    public function __construct() {
        \$dbConnection = DatabaseConnection::getInstance();
        \$this->pdo = \$dbConnection->getPdo();
    }
    
    /**
     * Find all records
     */
    public function findAll() {
        \$stmt = \$this->pdo->query("SELECT * FROM {\$this->table} ORDER BY created_at DESC");
        return \$stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Find record by ID
     */
    public function findById(\$id) {
        \$stmt = \$this->pdo->prepare("SELECT * FROM {\$this->table} WHERE id = ?");
        \$stmt->execute([\$id]);
        return \$stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Create new record
     */
    public function create(\$data) {
        // TODO: Implement create logic
        // Example:
        // \$stmt = \$this->pdo->prepare("
        //     INSERT INTO {\$this->table} (column1, column2) 
        //     VALUES (?, ?)
        // ");
        // \$stmt->execute([\$data['column1'], \$data['column2']]);
        // return \$this->pdo->lastInsertId();
        
        throw new Exception('Create method not implemented');
    }
    
    /**
     * Update record
     */
    public function update(\$id, \$data) {
        // TODO: Implement update logic
        // Example:
        // \$stmt = \$this->pdo->prepare("
        //     UPDATE {\$this->table} 
        //     SET column1 = ?, column2 = ? 
        //     WHERE id = ?
        // ");
        // return \$stmt->execute([\$data['column1'], \$data['column2'], \$id]);
        
        throw new Exception('Update method not implemented');
    }
    
    /**
     * Delete record
     */
    public function delete(\$id) {
        \$stmt = \$this->pdo->prepare("DELETE FROM {\$this->table} WHERE id = ?");
        return \$stmt->execute([\$id]);
    }
}

PHP;
    }
}

