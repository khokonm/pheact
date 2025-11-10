#  Pheact - A PHP-React Starter Template

A modern, production-ready full-stack starter template with PHP backend and React frontend.

## Features

- 🚀 **Modern Stack**: PHP 7.4+ backend with React 19 + TypeScript frontend
- 🛣️ **Laravel-Style Routing**: Clean, intuitive route definitions with middleware support
- 🔧 **Artisan Commands**: Generate controllers, models, and migrations with CLI
- 🔄 **Auto Build**: React builds directly into `/app` folder
- 🗄️ **Migrations**: Laravel-style database migration system
- 🔒 **JWT Auth**: Secure authentication ready to use
- 🎨 **Tailwind CSS**: Pre-configured with modern styling
- 📱 **Responsive**: Mobile-first design
- 🎯 **SEO Ready**: Static landing page for better SEO
- ⚡ **Vite**: Lightning-fast development with HMR

## Quick Start

### 1. Database Setup

```bash
# Create database
mysql -u root -p
CREATE DATABASE my_app;
exit;
```

Update `config.php` with your credentials:
```php
define('DB_NAME', 'my_app');
define('DB_USER', 'your_user');
define('DB_PASS', 'your_password');
```

### 2. Run Migrations

```bash
php artisan migrate
```

### 3. Install & Build Frontend

```bash
cd client
npm install
npm run build
cd ..
```

### 4. Start Server

```bash
php -S localhost:8000
```

### 5. Open Browser

- Landing: http://localhost:8000
- App: http://localhost:8000/app
- Register: http://localhost:8000/app/register

## Development

### Backend Development
Edit PHP files in `/api` and `/database`. The structure:
- `/api/controllers` - Request handlers
- `/api/models` - Data models
- `/api/middleware` - Auth middleware
- `/database/migrations` - Database migrations

### Frontend Development

```bash
cd client
npm run dev
```

Visit `http://localhost:5173` for hot reload development.

## Project Structure

```
/
├── api/                    # Backend API
│   ├── controllers/        # AuthController, ItemController (example)
│   ├── models/            # User, Item (example)
│   ├── middleware/        # AuthMiddleware
│   └── index.php          # API entry point
├── routes/                # Route definitions
│   └── api.php            # API routes (Laravel-style)
├── client/                # React source
│   └── src/
│       ├── pages/         # LoginPage, RegisterPage, Dashboard
│       ├── components/    # Reusable components
│       ├── context/       # AuthContext
│       └── services/      # API service
├── core/                  # Core system
│   ├── Router.php         # Laravel-style routing system
│   ├── DatabaseConnection.php
│   ├── MigrationRunner.php
│   └── Console/           # Artisan commands
│       ├── MakeControllerCommand.php
│       ├── MakeModelCommand.php
│       ├── MakeMigrationCommand.php
│       └── MigrateCommand.php
├── database/              # Migrations
│   └── migrations/        # Migration files
├── app/                   # Built React app (auto-generated)
├── storage/               # File uploads
├── home.html              # Static landing page
├── config.php             # Configuration
├── artisan                # CLI tool for code generation
└── index.php              # Main router
```

## Laravel-Style Routing System

This template includes a Laravel-inspired routing system that makes defining and managing API routes clean and intuitive.

### Defining Routes

All API routes are defined in `routes/api.php`:

```php
<?php

use Router;

// Public routes
Router::post('/auth/register', ['AuthController', 'register']);
Router::post('/auth/login', ['AuthController', 'login']);
Router::post('/auth/logout', ['AuthController', 'logout']);

// Protected routes (with auth middleware)
Router::get('/auth/me', ['AuthController', 'getCurrentUser'], ['auth']);

// Resource routes with parameters
Router::get('/items', ['ItemController', 'index'], ['auth']);
Router::get('/items/{id}', ['ItemController', 'show'], ['auth']);
Router::post('/items', ['ItemController', 'store'], ['auth']);
Router::put('/items/{id}', ['ItemController', 'update'], ['auth']);
Router::delete('/items/{id}', ['ItemController', 'destroy'], ['auth']);
```

### Route Parameters

Use curly braces to define dynamic route parameters:

```php
// Single parameter
Router::get('/users/{id}', ['UserController', 'show']);

// Multiple parameters
Router::get('/posts/{postId}/comments/{commentId}', ['CommentController', 'show']);
```

Parameters are automatically extracted and passed to your controller methods:

```php
class UserController {
    public function show($userId, $id) {
        // $userId from auth middleware
        // $id from route parameter
    }
}
```

### Middleware

Protect routes with middleware by passing an array as the third argument:

```php
// Single middleware
Router::get('/profile', ['UserController', 'profile'], ['auth']);

// Multiple middleware (future enhancement)
Router::get('/admin', ['AdminController', 'index'], ['auth', 'admin']);
```

Available middleware:
- `auth` - Requires valid JWT token, injects `$userId` as first parameter to controller

### Artisan Commands

Generate controllers and models quickly with artisan commands:

#### Create a Controller

```bash
php artisan make:controller ProductController
```

This creates `api/controllers/ProductController.php` with CRUD method stubs:

```php
<?php

class ProductController {
    public function __construct() {
        // Initialize dependencies
    }
    
    // GET /products - List all items
    public function index($userId) {
        // Implementation
    }
    
    // GET /products/{id} - Get single item
    public function show($userId, $id) {
        // Implementation
    }
    
    // POST /products - Create new item
    public function store($userId, $data) {
        // Implementation
    }
    
    // PUT /products/{id} - Update item
    public function update($userId, $id, $data) {
        // Implementation
    }
    
    // DELETE /products/{id} - Delete item
    public function destroy($userId, $id) {
        // Implementation
    }
}
```

#### Create a Model

```bash
php artisan make:model Product
```

This creates `api/models/Product.php` with database operation stubs:

```php
<?php

class Product {
    private $pdo;
    private $table = 'products';
    
    public function __construct() {
        $dbConnection = DatabaseConnection::getInstance();
        $this->pdo = $dbConnection->getPdo();
    }
    
    public function findAll() {
        $stmt = $this->pdo->query("SELECT * FROM {$this->table}");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function findById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Additional methods: create, update, delete
}
```

#### Create Both Controller and Model

```bash
php artisan make:controller ProductController --model
```

This creates both `ProductController.php` and `Product.php` in one command.

### Adding New Features with Routing System

Here's the complete workflow for adding a new resource:

#### 1. Create Migration

```bash
php artisan make:migration create_products_table
```

Edit the generated migration file:

```php
<?php

class CreateProductsTable extends Migration {
    public function up(): void {
        $sql = "CREATE TABLE products (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            price DECIMAL(10,2),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->execute($sql);
    }
    
    public function down(): void {
        $this->dropTable('products');
    }
}
```

Run migration:
```bash
php artisan migrate
```

#### 2. Generate Controller and Model

```bash
php artisan make:controller ProductController --model
```

#### 3. Implement Controller Logic

Edit `api/controllers/ProductController.php`:

```php
<?php

class ProductController {
    private $productModel;
    
    public function __construct() {
        $this->productModel = new Product();
    }
    
    public function index($userId) {
        $products = $this->productModel->findByUserId($userId);
        return ['success' => true, 'data' => $products];
    }
    
    public function show($userId, $id) {
        $product = $this->productModel->findById($id);
        
        if (!$product || $product['user_id'] != $userId) {
            throw new Exception('Product not found', 404);
        }
        
        return ['success' => true, 'data' => $product];
    }
    
    public function store($userId, $data) {
        $data['user_id'] = $userId;
        $productId = $this->productModel->create($data);
        return ['success' => true, 'id' => $productId];
    }
    
    public function update($userId, $id, $data) {
        $product = $this->productModel->findById($id);
        
        if (!$product || $product['user_id'] != $userId) {
            throw new Exception('Product not found', 404);
        }
        
        $this->productModel->update($id, $data);
        return ['success' => true];
    }
    
    public function destroy($userId, $id) {
        $product = $this->productModel->findById($id);
        
        if (!$product || $product['user_id'] != $userId) {
            throw new Exception('Product not found', 404);
        }
        
        $this->productModel->delete($id);
        return ['success' => true];
    }
}
```

#### 4. Define Routes

Add routes to `routes/api.php`:

```php
// Product routes
Router::get('/products', ['ProductController', 'index'], ['auth']);
Router::get('/products/{id}', ['ProductController', 'show'], ['auth']);
Router::post('/products', ['ProductController', 'store'], ['auth']);
Router::put('/products/{id}', ['ProductController', 'update'], ['auth']);
Router::delete('/products/{id}', ['ProductController', 'destroy'], ['auth']);
```

#### 5. Add React Page

Create `client/src/pages/ProductsPage.tsx` and add route in `App.tsx`. Then build:

```bash
cd client && npm run build
```

That's it! Your new feature is ready.

### Migration Guide: Old Routing → New Routing

If you have an existing project using the old routing system, here's how to migrate:

#### Old System (api/index.php)

```php
// Old way - manual route handling
if ($path === '/products' && $method === 'GET') {
    $user = AuthMiddleware::requireAuth();
    $controller = new ProductController();
    return $controller->index($user['id']);
}

if (preg_match('#^/products/(\d+)$#', $path, $matches) && $method === 'GET') {
    $user = AuthMiddleware::requireAuth();
    $controller = new ProductController();
    return $controller->show($user['id'], $matches[1]);
}
```

#### New System (routes/api.php)

```php
// New way - clean route definitions
Router::get('/products', ['ProductController', 'index'], ['auth']);
Router::get('/products/{id}', ['ProductController', 'show'], ['auth']);
```

#### Migration Steps

1. **Keep your controllers unchanged** - They work as-is with the new routing system

2. **Create routes/api.php** - Move all route definitions from `api/index.php`:

```php
<?php

use Router;

// Copy your existing routes here using the new syntax
Router::get('/your-route', ['YourController', 'method'], ['auth']);
```

3. **Update api/index.php** - The new system already handles this, but verify it loads routes:

```php
// Load Router
require_once __DIR__ . '/../core/Router.php';

// Load route definitions
require_once __DIR__ . '/../routes/api.php';

// Dispatch request
$response = Router::dispatch($requestMethod, $path, $requestBody);
```

4. **Test all endpoints** - Verify each route works correctly

5. **Remove old routing code** - Clean up the old manual route handling from `api/index.php`

#### Controller Compatibility

Controllers require **no changes**. The method signatures remain the same:

```php
// Works with both old and new routing systems
public function show($userId, $id) {
    // Your existing code
}
```

#### Benefits of Migration

- **Cleaner code**: All routes in one file
- **Easier maintenance**: No more regex patterns to manage
- **Better DX**: Laravel-style syntax developers love
- **Faster development**: Use artisan commands to generate code
- **Scalable**: Easy to add new routes and features

## Customization

### 1. Update Branding

- `home.html` - Change "YourApp" to your app name
- `client/index.html` - Update title
- `404.html` - Update branding
- Replace `favicon.ico`

### 2. Generate Security Keys

```bash
# Generate encryption key
php -r "echo bin2hex(random_bytes(32));"

# Generate JWT secret
php -r "echo bin2hex(random_bytes(32));"
```

Update in `config.php`:
```php
define('ENCRYPTION_KEY', 'your-generated-key');
define('JWT_SECRET', 'your-generated-secret');
```

### 3. Add Your Features

See the [Laravel-Style Routing System](#laravel-style-routing-system) section above for the complete workflow using the new routing system and artisan commands.

## Artisan CLI Commands

The template includes a Laravel-inspired artisan CLI tool for code generation:

```bash
# Generate a controller
php artisan make:controller ProductController

# Generate a model
php artisan make:model Product

# Generate both controller and model
php artisan make:controller ProductController --model

# Create a migration
php artisan make:migration create_products_table

# Run migrations
php artisan migrate

# Show help
php artisan
```

## Example Code

The template includes a simple "Items" CRUD example:
- `ItemController.php` - Example controller
- `Item.php` - Example model
- `create_items_table.php` - Example migration
- `Dashboard.tsx` - Example React page
- Routes defined in `routes/api.php`

You can use this as reference or delete it when building your features.

## API Endpoints

### Authentication
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - Login
- `POST /api/auth/logout` - Logout
- `GET /api/auth/me` - Get current user

### Items (Example)
- `GET /api/items` - List items
- `GET /api/items/:id` - Get item
- `POST /api/items` - Create item
- `PUT /api/items/:id` - Update item
- `DELETE /api/items/:id` - Delete item

## Configuration

### Environment Variables

Copy `.env.example` to `.env` or edit `config.php` directly:

```bash
# Database
DB_HOST=localhost
DB_NAME=my_app
DB_USER=root
DB_PASS=

# Security (generate new keys!)
ENCRYPTION_KEY=your-encryption-key
JWT_SECRET=your-jwt-secret

# App URLs
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
```

## Production Deployment

### 1. Generate Secure Keys
```bash
php -r "echo bin2hex(random_bytes(32));"
```

### 2. Update Configuration
- Set production database credentials
- Update `ENCRYPTION_KEY` and `JWT_SECRET`
- Update `APP_URL` to your domain

### 3. Build Frontend
```bash
cd client
npm run build
```

### 4. Configure Web Server

**Apache (.htaccess already included)**
```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    DocumentRoot /path/to/project
    
    <Directory /path/to/project>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

**Nginx**
```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /path/to/project;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
    }
}
```

### 5. Update CORS

Edit `/api/index.php` and add your production domain:
```php
$allowedOrigins = [
    'https://yourdomain.com',
    'https://www.yourdomain.com'
];
```

### 6. Production Checklist
- [ ] Generate secure keys
- [ ] Update database credentials
- [ ] Build React app
- [ ] Enable HTTPS/SSL
- [ ] Set proper file permissions
- [ ] Configure error logging
- [ ] Set up automated backups
- [ ] Test all functionality

## Tech Stack

### Backend
- PHP 7.4+
- MySQL/MariaDB
- Custom migration system
- JWT authentication
- RESTful API

### Frontend
- React 19
- TypeScript
- Vite
- Tailwind CSS
- React Router
- Axios

## Security

- Password hashing with bcrypt
- JWT token authentication
- SQL injection prevention (prepared statements)
- XSS prevention
- Security headers (CORS, CSP, etc.)
- Input validation

## License

MIT License - Feel free to use this template for any project!

## Support

This is a starter template. Customize it for your needs:
- Review the example code (ItemController, Dashboard)
- Check the migration system in `/database`
- Explore the API structure in `/api`
- Customize the React components in `/client/src`

Happy coding! 🚀
