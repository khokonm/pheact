<?php

class MakeMigrationCommand {
    private $migrationsPath;
    
    public function __construct(?string $migrationsPath = null) {
        $this->migrationsPath = $migrationsPath ?? __DIR__ . '/../../database/migrations';
    }
    
    /**
     * Handle the make:migration command
     */
    public function handle(string $name): void {
        try {
            // Ensure migrations directory exists
            if (!is_dir($this->migrationsPath)) {
                mkdir($this->migrationsPath, 0755, true);
            }
            
            // Generate timestamp and class name
            $timestamp = $this->generateTimestamp();
            $className = $this->generateClassName($name);
            $filename = $timestamp . '_' . $name . '.php';
            $filepath = $this->migrationsPath . '/' . $filename;
            
            // Check if file already exists
            if (file_exists($filepath)) {
                echo "Migration file already exists: {$filename}\n";
                return;
            }
            
            // Generate migration file content
            $content = $this->generateMigrationFile($className);
            
            // Write file
            if (file_put_contents($filepath, $content) === false) {
                throw new Exception("Failed to create migration file");
            }
            
            echo "Created migration: {$filename}\n";
            echo "Location: {$filepath}\n";
            
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    /**
     * Generate timestamp in YYYY_MM_DD_HHMMSS format
     */
    private function generateTimestamp(): string {
        return date('Y_m_d_His');
    }
    
    /**
     * Convert snake_case name to PascalCase class name
     */
    private function generateClassName(string $name): string {
        $parts = explode('_', $name);
        $className = implode('', array_map('ucfirst', $parts));
        return $className;
    }
    
    /**
     * Generate migration file content from template
     */
    private function generateMigrationFile(string $className): string {
        return <<<PHP
<?php

require_once __DIR__ . '/../Migration.php';

class {$className} extends Migration {
    
    public function up(): void {
        // Write your migration logic here
        // Example:
        // \$sql = "CREATE TABLE example (
        //     id INT AUTO_INCREMENT PRIMARY KEY,
        //     name VARCHAR(255) NOT NULL,
        //     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        // )";
        // \$this->execute(\$sql);
    }
    
    public function down(): void {
        // Write your rollback logic here
        // Example:
        // \$this->dropTable('example');
    }
}

PHP;
    }
}
