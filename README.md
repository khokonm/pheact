# PHP-React Starter Template

A modern, production-ready full-stack starter template with PHP backend and React frontend.

## Features

- 🚀 **Modern Stack**: PHP 7.4+ backend with React 19 + TypeScript frontend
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
│   └── index.php          # API router
├── client/                # React source
│   └── src/
│       ├── pages/         # LoginPage, RegisterPage, Dashboard
│       ├── components/    # Reusable components
│       ├── context/       # AuthContext
│       └── services/      # API service
├── core/                  # Core system
│   ├── DatabaseConnection.php
│   └── MigrationRunner.php
├── database/              # Migrations
│   └── migrations/        # Migration files
├── app/                   # Built React app (auto-generated)
├── storage/               # File uploads
├── home.html              # Static landing page
├── config.php             # Configuration
└── index.php              # Main router
```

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

#### Create a Migration

```php
<?php
// database/migrations/2025_11_10_000003_create_products_table.php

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

Run: `php artisan migrate`

#### Add API Endpoint

1. Create controller in `/api/controllers/ProductController.php`
2. Create model in `/api/models/Product.php`
3. Add route in `/api/index.php`:

```php
if ($path === '/products' && $method === 'GET') {
    $user = AuthMiddleware::requireAuth();
    $controller = new ProductController();
    return $controller->index($user['id']);
}
```

#### Add React Page

1. Create page in `/client/src/pages/ProductsPage.tsx`
2. Add route in `/client/src/App.tsx`:

```tsx
<Route
  path="/products"
  element={
    <ProtectedRoute>
      <ProductsPage />
    </ProtectedRoute>
  }
/>
```

3. Build: `cd client && npm run build`

## Example Code

The template includes a simple "Items" CRUD example:
- `ItemController.php` - Example controller
- `Item.php` - Example model
- `create_items_table.php` - Example migration
- `Dashboard.tsx` - Example React page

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
