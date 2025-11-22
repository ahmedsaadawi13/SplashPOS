# SplashPOS - Multi-Tenant POS & Inventory Management System

A complete, lightweight, and scalable Point of Sale and Inventory Management SaaS platform built with pure PHP and MySQL.

## Features

### Multi-Tenancy
- **Single Database Architecture**: Efficient multi-tenant system with tenant_id filtering
- **Subscription Plans**: Starter, Professional, and Enterprise plans with usage limits
- **Quota Enforcement**: Automatic enforcement of subscription limits (branches, products, users, invoices)
- **Isolated Data**: Complete data isolation between tenants

### User Management
- **Five User Roles**:
  - `platform_admin`: Global SaaS administrator
  - `tenant_admin`: Business owner with full tenant access
  - `manager`: Store manager with administrative privileges
  - `cashier`: POS operator
  - `stock_keeper`: Inventory management staff
- **Branch Assignment**: Users can be assigned to specific branches
- **Activity Logging**: Track all user actions

### Product & Catalog Management
- **Hierarchical Categories**: Support for parent-child category relationships
- **Product Information**: Name, SKU, barcode, description, pricing, tax rates
- **Image Upload**: Product images with validation
- **Units of Measure**: Flexible unit definitions (piece, kg, box, etc.)
- **Reorder Levels**: Automatic low stock alerts
- **Status Management**: Active/inactive products

### Inventory Management
- **Multi-Branch Stock**: Separate inventory tracking per branch
- **Stock Movements**: Complete audit trail of all stock changes
  - Purchase, Sale, Adjustment In/Out, Transfer In/Out
- **Stock Transfers**: Move inventory between branches
- **Purchase Orders**: Create and receive POs from suppliers
- **Low Stock Alerts**: Real-time notifications when stock falls below reorder level
- **Stock Valuation**: Calculate total inventory value

### Point of Sale (POS)
- **Modern POS Interface**: Fast, keyboard-friendly design
- **Product Search**: Search by name, SKU, or barcode
- **Real-time Stock Check**: Prevents overselling
- **Multiple Payment Methods**: Cash, card, and other
- **Tax Calculation**: Automatic tax computation per product
- **Customer Linking**: Optional customer association for sales tracking
- **Change Calculation**: Automatic change computation
- **Invoice Generation**: Unique invoice numbers

### Sales Management
- **Sales History**: Complete transaction records
- **Filtering & Search**: By date, branch, customer, status
- **Sale Details**: View itemized invoices
- **Returns & Refunds**: Support for voided/refunded transactions
- **External Reference**: Track sales from e-commerce or other channels

### Customer Management
- **Customer Database**: Name, phone, email, address
- **Purchase History**: Track total sales and purchase count
- **Customer Groups**: Optional customer segmentation

### Supplier Management
- **Supplier Records**: Name, contact person, phone, email, address
- **Tax Information**: Store tax numbers for compliance
- **Purchase Order Tracking**: Link POs to suppliers

### Reports & Analytics
- **Dashboard Statistics**:
  - Today's sales and monthly sales
  - Top-selling products
  - Sales by branch
  - Low stock alerts
- **Sales Reports**: By date range, branch, product, category
- **Inventory Reports**: Stock levels, valuation, movements
- **Customer Analytics**: Top customers, purchase patterns

### Subscription & Billing
- **Subscription Plans**: Multiple tiers with different limits
- **Automated Billing**: Invoice generation for subscriptions
- **Payment Tracking**: Record payments (dummy gateway included)
- **Usage Monitoring**: Track tenant usage against limits

### REST API
- **Product API**:
  - `GET /api/products` - List products with filtering
  - `GET /api/products/{id}` - Get product details with stock levels
- **Sales API**:
  - `POST /api/sales` - Create sales from external systems
- **Authentication**: X-API-KEY header-based authentication
- **Rate Limiting**: Built-in protection
- **JSON Responses**: Standard RESTful responses

### Security
- **CSRF Protection**: Token-based CSRF validation on all forms
- **Password Hashing**: bcrypt password hashing (password_hash)
- **Input Validation**: Server-side validation and sanitization
- **SQL Injection Prevention**: Prepared statements only
- **File Upload Security**: Type and size validation, directory traversal prevention
- **Role-Based Access Control**: Granular permissions
- **Session Management**: Secure session handling

## Technology Stack

- **Backend**: PHP 7.0+ (compatible up to PHP 8.x)
- **Database**: MySQL with InnoDB engine
- **Frontend**: Pure HTML, CSS, Vanilla JavaScript (no frameworks)
- **Architecture**: Custom lightweight MVC framework
- **Design**: Clean, beginner-friendly code

## System Requirements

### Minimum Requirements
- PHP 7.0 or higher
- MySQL 5.7 or higher (or MariaDB 10.2+)
- Apache or Nginx web server
- 512 MB RAM
- 100 MB disk space

### Recommended Requirements
- PHP 8.0+
- MySQL 8.0+
- 2 GB RAM
- 1 GB disk space

### Required PHP Extensions
- PDO
- pdo_mysql
- mbstring
- fileinfo
- gd or imagick (for image processing)
- session
- json

## Installation

### 1. Clone or Download

```bash
git clone <repository-url>
cd SplashPOS
```

### 2. Configure Environment

Copy the example environment file:

```bash
cp .env.example .env
```

Edit `.env` and configure your database:

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=splashpos
DB_USER=root
DB_PASS=your_password
```

### 3. Create Database

Create a new MySQL database:

```sql
CREATE DATABASE splashpos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Import the database schema:

```bash
mysql -u root -p splashpos < database.sql
```

This will create all tables and insert demo data.

### 4. Set Permissions

Set proper permissions for the storage directory:

```bash
chmod -R 755 storage
chown -R www-data:www-data storage
```

### 5. Web Server Configuration

#### Apache

Create a virtual host configuration:

```apache
<VirtualHost *:80>
    ServerName splashpos.local
    DocumentRoot /path/to/SplashPOS/public

    <Directory /path/to/SplashPOS/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/splashpos_error.log
    CustomLog ${APACHE_LOG_DIR}/splashpos_access.log combined
</VirtualHost>
```

Enable mod_rewrite:

```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

#### Nginx

Create a server block:

```nginx
server {
    listen 80;
    server_name splashpos.local;
    root /path/to/SplashPOS/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

Restart Nginx:

```bash
sudo systemctl restart nginx
```

### 6. Access the Application

Open your browser and navigate to:

```
http://splashpos.local
```

Or if using localhost:

```
http://localhost/public
```

## Demo Credentials

### Platform Admin
- **Username**: `admin`
- **Password**: `password`
- **Access**: Full system administration

### ElectroMart (Tenant 1)
- **Admin**: `electromart_admin` / `password`
- **Manager**: `em_manager1` / `password`
- **Cashier**: `em_cashier1` / `password`
- **Stock Keeper**: `em_stock1` / `password`

### FreshMarket (Tenant 2)
- **Admin**: `freshmarket_admin` / `password`
- **Manager**: `fm_manager1` / `password`
- **Cashier**: `fm_cashier1` / `password`
- **Stock Keeper**: `fm_stock1` / `password`

## API Documentation

### Authentication

All API requests require an `X-API-KEY` header:

```bash
curl -H "X-API-KEY: your_api_key_here" http://yoursite.com/api/products
```

API keys can be found in the `api_keys` table after installation.

### Products API

#### List Products

```
GET /api/products
```

**Query Parameters**:
- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 20, max: 100)
- `category_id`: Filter by category
- `search`: Search by name or SKU
- `barcode`: Find by barcode
- `sku`: Find by SKU

**Example**:

```bash
curl -H "X-API-KEY: your_key" \
     "http://yoursite.com/api/products?search=laptop&per_page=10"
```

**Response**:

```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "MacBook Pro 14\"",
      "sku": "MBPRO14",
      "barcode": "1234567890125",
      "selling_price": "2199.00",
      "cost_price": "1799.00",
      "tax_rate": "10.00",
      "status": "active",
      "category_name": "Laptops"
    }
  ],
  "pagination": {
    "total": 50,
    "per_page": 10,
    "current_page": 1,
    "total_pages": 5
  }
}
```

#### Get Single Product

```
GET /api/products/{id}
```

**Response**:

```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "MacBook Pro 14\"",
    "sku": "MBPRO14",
    "selling_price": "2199.00",
    "stock_levels": [
      {
        "branch_id": 1,
        "branch_name": "Downtown",
        "branch_code": "DT",
        "quantity": 5
      }
    ]
  }
}
```

### Sales API

#### Create Sale

```
POST /api/sales
Content-Type: application/json
```

**Request Body**:

```json
{
  "branch_id": 1,
  "customer": {
    "name": "John Doe",
    "phone": "+1234567890",
    "email": "john@example.com"
  },
  "items": [
    {
      "product_sku": "MBPRO14",
      "quantity": 1,
      "unit_price": 2199.00
    },
    {
      "product_id": 5,
      "quantity": 2
    }
  ],
  "payment_method": "card",
  "external_reference": "ORDER-12345"
}
```

**Response**:

```json
{
  "success": true,
  "message": "Sale created successfully",
  "data": {
    "sale_id": 123,
    "invoice_number": "INV-20250122-ABC123",
    "subtotal": 2225.98,
    "tax_amount": 222.60,
    "total": 2448.58
  }
}
```

## File Structure

```
SplashPOS/
├── app/
│   ├── controllers/          # Application controllers
│   │   ├── api/             # API controllers
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── ProductController.php
│   │   ├── SaleController.php
│   │   └── ...
│   ├── core/                # MVC framework core
│   │   ├── Controller.php
│   │   ├── Database.php
│   │   ├── Model.php
│   │   ├── Router.php
│   │   └── View.php
│   ├── helpers/             # Helper functions
│   │   └── functions.php
│   ├── models/              # Data models
│   │   ├── User.php
│   │   ├── Product.php
│   │   ├── Sale.php
│   │   └── ...
│   └── views/               # View templates
│       ├── layouts/
│       ├── auth/
│       ├── dashboard/
│       ├── products/
│       ├── sales/
│       └── ...
├── config/                  # Configuration files
│   └── config.php
├── public/                  # Web root
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── main.js
│   ├── .htaccess
│   └── index.php           # Entry point
├── storage/                 # File storage
│   ├── uploads/
│   └── cache/
├── tests/                   # Test files
├── .env.example            # Environment example
├── .gitignore
├── database.sql            # Database schema
└── README.md
```

## Development

### Coding Standards

- Follow PSR-12 coding standards
- Use meaningful variable and function names
- Comment complex logic
- Keep functions small and focused
- Use type hints where possible (PHP 7.0+)

### Database Conventions

- Table names: plural, lowercase, snake_case
- Column names: lowercase, snake_case
- Primary keys: `id` (auto-increment)
- Foreign keys: `{table}_id`
- Timestamps: `created_at`, `updated_at`
- Multi-tenant tables include `tenant_id`

### Adding New Features

1. Create model in `app/models/`
2. Create controller in `app/controllers/`
3. Create views in `app/views/`
4. Add routes (handled automatically by Router)
5. Update database schema
6. Test thoroughly

## Testing

### Manual Testing Checklist

- [ ] User authentication (login/logout)
- [ ] Tenant isolation (cannot access other tenant's data)
- [ ] Product CRUD operations
- [ ] Category management
- [ ] POS sales workflow
- [ ] Stock updates after sales
- [ ] Purchase order receiving
- [ ] Stock transfers between branches
- [ ] Subscription limit enforcement
- [ ] API authentication
- [ ] API product listing
- [ ] API sale creation
- [ ] Low stock alerts
- [ ] Dashboard statistics
- [ ] File uploads (product images)

### Running Tests

```bash
cd tests
php test_runner.php
```

## Security Considerations

### Production Deployment

1. **Change Default Credentials**: Update all demo user passwords
2. **Secure .env File**:
   ```bash
   chmod 600 .env
   ```
3. **Disable Debug Mode**: Set `APP_DEBUG=false` in `.env`
4. **Use HTTPS**: Always use SSL/TLS in production
5. **Regular Backups**: Implement automated database backups
6. **Update Regularly**: Keep PHP and MySQL updated
7. **Firewall**: Restrict database access to localhost only
8. **File Permissions**:
   ```bash
   find . -type f -exec chmod 644 {} \;
   find . -type d -exec chmod 755 {} \;
   chmod -R 755 storage
   ```

### Common Security Headers

Add to your web server configuration:

```apache
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "SAMEORIGIN"
Header set X-XSS-Protection "1; mode=block"
Header set Referrer-Policy "strict-origin-when-cross-origin"
```

## Troubleshooting

### Database Connection Errors

1. Verify database credentials in `.env`
2. Ensure MySQL is running
3. Check that database exists
4. Verify user has proper permissions

### File Upload Errors

1. Check storage directory permissions
2. Verify `upload_max_filesize` in `php.ini`
3. Check `post_max_size` in `php.ini`

### Blank Pages

1. Enable error display temporarily:
   ```php
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```
2. Check Apache/Nginx error logs
3. Verify .htaccess is being read (Apache)

### POS Not Loading Products

1. Check browser console for JavaScript errors
2. Verify API key is valid
3. Ensure user is assigned to a branch
4. Check branch has active status

## Performance Optimization

### Database

- Add indexes to frequently queried columns
- Use query caching
- Regular OPTIMIZE TABLE maintenance
- Consider read replicas for high traffic

### Application

- Enable OPcache in `php.ini`
- Implement Redis/Memcached for session storage
- Optimize images before upload
- Minify CSS and JavaScript for production

### Web Server

- Enable gzip compression
- Set proper cache headers for static assets
- Use CDN for static files
- Implement HTTP/2

## Roadmap

Future enhancements planned:

- [ ] Email notifications (SMTP integration)
- [ ] Advanced reporting with charts
- [ ] Multi-currency support
- [ ] Barcode printing
- [ ] Receipt printing
- [ ] Mobile app (API is ready)
- [ ] Loyalty programs
- [ ] Promotions and discounts
- [ ] Stock forecasting
- [ ] Advanced user permissions
- [ ] Audit trail for all changes
- [ ] Export data (CSV, Excel, PDF)
- [ ] Import products from CSV
- [ ] Multi-language support
- [ ] Dark mode UI

## Support

For issues, questions, or contributions:

1. Check existing issues on GitHub
2. Create a new issue with detailed information
3. Include error messages and steps to reproduce

## License

This project is provided as-is for educational and commercial use.

## Credits

Built with ❤️ for the SplashPOS project.

## Changelog

### Version 1.0.0 (2025-01-22)

- Initial release
- Multi-tenant architecture
- Complete POS system
- Inventory management
- REST API
- Subscription system
- Demo data included
