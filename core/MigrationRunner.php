<?php

class MigrationRunner {
    private $db;
    private $migrationsPath;
    private $output = [];
    private $isWeb = false;
    
    public function __construct(PDO $db, string $migrationsPath) {
        $this->db = $db;
        $this->migrationsPath = $migrationsPath;
    }
    
    /**
     * Run all pending migrations
     */
    public function run(bool $isWeb = false): array {
        $this->isWeb = $isWeb;
        $this->output = [];
        
        try {
            // Ensure migrations tracking table exists
            $this->ensureMigrationsTable();
            
            // Get pending migrations
            $pending = $this->getPendingMigrations();
            
            if (empty($pending)) {
                $this->addOutput("Nothing to migrate", "info");
                return $this->output;
            }
            
            $this->addOutput("Running migrations...", "info");
            
            // Execute each pending migration
            foreach ($pending as $migrationFile) {
                try {
                    $this->executeMigration($migrationFile);
                    $migrationName = pathinfo($migrationFile, PATHINFO_FILENAME);
                    $this->recordMigration($migrationName);
                    $this->addOutput("✓ {$migrationName}", "success");
                } catch (Exception $e) {
                    $migrationName = pathinfo($migrationFile, PATHINFO_FILENAME);
                    $this->addOutput("✗ {$migrationName}", "error");
                    $this->addOutput("  Error: " . $e->getMessage(), "error");
                    throw new Exception("Migration failed. Some migrations were not executed.");
                }
            }
            
            $count = count($pending);
            $this->addOutput("\nSuccessfully executed {$count} migration(s).", "success");
            
        } catch (Exception $e) {
            $this->addOutput($e->getMessage(), "error");
        }
        
        return $this->output;
    }
    
    /**
     * Ensure the migrations tracking table exists
     */
    private function ensureMigrationsTable(): void {
        $sql = "CREATE TABLE IF NOT EXISTS migrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_migration (migration)
        )";
        
        $this->db->exec($sql);
    }
    
    /**
     * Get list of already executed migrations
     */
    private function getExecutedMigrations(): array {
        try {
            $stmt = $this->db->query("SELECT migration FROM migrations ORDER BY id");
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Get list of pending migrations
     */
    private function getPendingMigrations(): array {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }
        
        // Get all migration files
        $files = scandir($this->migrationsPath);
        $migrationFiles = array_filter($files, function($file) {
            return pathinfo($file, PATHINFO_EXTENSION) === 'php';
        });
        
        // Sort by filename (timestamp prefix ensures chronological order)
        sort($migrationFiles);
        
        // Get executed migrations
        $executed = $this->getExecutedMigrations();
        
        // Filter out already executed migrations
        $pending = array_filter($migrationFiles, function($file) use ($executed) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            return !in_array($name, $executed);
        });
        
        return array_values($pending);
    }
    
    /**
     * Execute a single migration file
     */
    private function executeMigration(string $file): void {
        $filePath = $this->migrationsPath . '/' . $file;
        
        if (!file_exists($filePath)) {
            throw new Exception("Migration file not found: {$file}");
        }
        
        // Load the Migration base class
        require_once __DIR__ . '/../database/Migration.php';
        
        // Load the migration file
        require_once $filePath;
        
        // Extract class name from filename
        $className = $this->getClassNameFromFile($file);
        
        if (!class_exists($className)) {
            throw new Exception("Migration class {$className} not found in {$file}");
        }
        
        // Instantiate and run the migration
        $migration = new $className($this->db);
        $migration->up();
    }
    
    /**
     * Record a successful migration
     */
    private function recordMigration(string $name): void {
        $stmt = $this->db->prepare("INSERT INTO migrations (migration) VALUES (?)");
        $stmt->execute([$name]);
    }
    
    /**
     * Extract class name from migration filename
     */
    private function getClassNameFromFile(string $filename): string {
        // Remove .php extension
        $name = pathinfo($filename, PATHINFO_FILENAME);
        
        // Remove timestamp prefix (YYYY_MM_DD_HHMMSS_)
        $parts = explode('_', $name);
        if (count($parts) > 4) {
            // Remove first 4 parts (date and time)
            $parts = array_slice($parts, 4);
        }
        
        // Convert to PascalCase
        $className = implode('', array_map('ucfirst', $parts));
        
        return $className;
    }
    
    /**
     * Add output message
     */
    private function addOutput(string $message, string $type = "info"): void {
        $this->output[] = [
            'message' => $message,
            'type' => $type
        ];
    }
}
