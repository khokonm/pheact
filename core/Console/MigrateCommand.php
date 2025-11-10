<?php

class MigrateCommand {
    private $migrationsPath;
    
    public function __construct(?string $migrationsPath = null) {
        $this->migrationsPath = $migrationsPath ?? __DIR__ . '/../../database/migrations';
    }
    
    /**
     * Handle the migrate command
     */
    public function handle(): void {
        try {
            // Initialize database connection
            require_once __DIR__ . '/../DatabaseConnection.php';
            $dbConnection = DatabaseConnection::getInstance();
            $pdo = $dbConnection->getPdo();
            
            // Create migration runner
            require_once __DIR__ . '/../MigrationRunner.php';
            $runner = new MigrationRunner($pdo, $this->migrationsPath);
            
            // Execute migrations
            $results = $runner->run(false);
            
            // Output results
            foreach ($results as $result) {
                $this->output($result['message'], $result['type']);
            }
            
            // Check if there were any errors
            $hasErrors = false;
            foreach ($results as $result) {
                if ($result['type'] === 'error') {
                    $hasErrors = true;
                    break;
                }
            }
            
            if ($hasErrors) {
                exit(1);
            }
            
        } catch (Exception $e) {
            $this->output("Error: " . $e->getMessage(), 'error');
            exit(1);
        }
    }
    
    /**
     * Output message to console
     */
    private function output(string $message, string $type = 'info'): void {
        if ($type === 'error') {
            fwrite(STDERR, $message . "\n");
        } else {
            echo $message . "\n";
        }
    }
}
