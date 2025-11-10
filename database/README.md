# Database Migrations

Laravel-style migration system for PHP.

## Create Migration

```bash
php artisan make:migration create_products_table
```

## Write Migration

```php
<?php

class CreateProductsTable extends Migration {
    public function up(): void {
        $sql = "CREATE TABLE products (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $this->execute($sql);
    }
    
    public function down(): void {
        $this->dropTable('products');
    }
}
```

## Run Migrations

```bash
php artisan migrate
```

Or visit: `http://localhost:8000/migrate`

## Helper Methods

- `execute($sql)` - Execute raw SQL
- `dropTable($name)` - Drop table
- `addColumn($table, $column, $type)` - Add column
