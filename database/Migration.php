<?php

abstract class Migration {
    protected $db;
    
    public function __construct(PDO $db) {
        $this->db = $db;
    }
    
    abstract public function up(): void;
    abstract public function down(): void;
    
    /**
     * Helper method to create a table
     */
    protected function createTable(string $name, callable $callback): void {
        // This is a simplified helper - migrations can use raw SQL for more control
        $callback($this->db);
    }
    
    /**
     * Helper method to drop a table
     */
    protected function dropTable(string $name): void {
        $sql = "DROP TABLE IF EXISTS `{$name}`";
        $this->db->exec($sql);
    }
    
    /**
     * Helper method to add a column to an existing table
     */
    protected function addColumn(string $table, string $column, string $type): void {
        $sql = "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$type}";
        $this->db->exec($sql);
    }
    
    /**
     * Execute raw SQL
     */
    protected function execute(string $sql): void {
        $this->db->exec($sql);
    }
}
