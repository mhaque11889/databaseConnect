# 🗄️ Database Connection API

[![Laravel](https://img.shields.io/badge/Laravel-12.41.1-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-blue.svg)](https://php.net)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Tests](https://github.com/YOUR_USERNAME/databaseConnect/actions/workflows/tests.yml/badge.svg)](https://github.com/YOUR_USERNAME/databaseConnect/actions)

A powerful, secure Laravel 12 REST API for dynamic multi-database query execution. Connect to **MySQL, SQL Server, and Oracle** databases on-the-fly with automatic token authentication, rate limiting, response compression, and comprehensive logging.

> ⚠️ **Important**: Replace `YOUR_USERNAME` in the badges above with your actual GitHub username after pushing to GitHub.

## ✨ Features

### 🔐 Security
- **API Token Authentication** - Secure token-based access with SHA-256 hashing
- **Google OAuth Admin Dashboard** - Manage tokens with Google login
- **SQL Injection Prevention** - Prepared statements with parameter binding
- **Origin/CORS Control** - Restrict tokens to specific origins
- **Rate Limiting** - Per-token request throttling (per minute & per hour)
- **Query Validation** - Automatic detection and prevention of dangerous queries

### 📊 Functionality
- **Dynamic Connections** - No pre-configured connections needed
- **CTE Support** - Full support for Common Table Expressions (WITH clauses)
- **Multiple Databases** - MySQL, SQL Server, Oracle support
- **Query Timeout Control** - Configurable execution timeouts
- **Automatic Compression** - gzip compression for large responses (70-90% reduction)
- **Usage Tracking** - Comprehensive logging of all API requests

### 🎯 Admin Dashboard
- **Token Management** - Create, view, revoke, and delete API tokens
- **Usage Statistics** - Real-time metrics and analytics per token
- **Rate Limit Configuration** - Set custom limits per token
- **Origin Whitelist** - Control which domains can use each token
- **Activity Logs** - View all requests made with each token

## 🚀 Quick Start

### Prerequisites
- PHP 8.3+
- Composer
- Laravel 12.41.1
- PDO extensions for databases you plan to use

#### System Dependencies (Important!)

Depending on which databases you plan to connect to, install the required system dependencies:

**For MySQL:** Usually pre-installed with PHP  
**For Oracle:** Requires [Oracle Instant Client](https://www.oracle.com/database/technologies/instant-client/)
```bash
apt-get install oracle-instantclient
pecl install oci8
```

**For SQL Server:** Requires [Microsoft ODBC Driver](https://docs.microsoft.com/en-us/sql/connect/odbc/download-odbc-driver-for-sql-server)
```bash
apt-get install msodbcsql17  # or msodbcsql18
pecl install sqlsrv pdo_sqlsrv
```

See [DEPLOYMENT.md](DEPLOYMENT.md#1a-system-dependencies-installation) for detailed installation instructions.

### Installation

1. **Clone and Install Dependencies**
```bash
cd databaseConnect
composer install
```

2. **Setup Environment**
```bash
cp .env.example .env
php artisan key:generate
```

3. **Setup Database** (for admin dashboard)
```bash
php artisan migrate
```

4. **Install Google OAuth** (for admin panel)
```bash
composer require laravel/socialite
```

5. **Configure Google OAuth**
- Go to [Google Cloud Console](https://console.cloud.google.com/)
- Create OAuth 2.0 credentials
- Add redirect URI: `http://localhost:8000/admin/auth/google/callback`
- Update `.env`:
```env
GOOGLE_CLIENT_ID=your_client_id
GOOGLE_CLIENT_SECRET=your_client_secret
ADMIN_EMAILS=your-email@gmail.com
```

6. **Run the Application**
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

7. **Access Dashboard**
- Visit: `http://localhost:8000/admin/login`
- Sign in with Google
- Create your first API token!

## 🔌 API Endpoints

### Execute Query
```http
POST /api/query/execute
X-API-Key: your_token_here
Content-Type: application/json
Accept-Encoding: gzip

{
  "database_type": "mysql",
  "hostname": "localhost",
  "port": 3306,
  "username": "root",
  "password": "password",
  "database": "mydb",
  "query": "SELECT * FROM users WHERE id > ?",
  "timeout": 30
}
```

**Response:**
```json
{
  "status": "success",
  "code": 200,
  "message": "Query executed successfully",
  "data": {
    "rows": [...],
    "row_count": 42,
    "execution_time_ms": 125.45,
    "query_type": "SELECT"
  },
  "timestamp": "2025-12-03T10:30:00Z"
}
```

### Test Connection
```http
POST /api/connection/test
X-API-Key: your_token_here
Content-Type: application/json

{
  "database_type": "mysql",
  "hostname": "localhost",
  "port": 3306,
  "username": "root",
  "password": "password",
  "database": "mydb"
}
```

### Validate Credentials
```http
POST /api/connection/validate
X-API-Key: your_token_here
Content-Type: application/json

{
  "database_type": "mysql",
  "hostname": "localhost",
  "port": 3306,
  "username": "root",
  "password": "password",
  "database": "mydb"
}
```

### Health Check
```http
GET /api/health

{
  "status": "success",
  "message": "Database API is running",
  "timestamp": "2025-12-03T10:30:00Z"
}
```

## 🔑 Authentication

### Method 1: X-API-Key Header (Recommended)
```bash
curl -X POST http://localhost:8000/api/query/execute \
  -H "X-API-Key: dbapi_your_token_here"
```

### Method 2: Bearer Token
```bash
curl -X POST http://localhost:8000/api/query/execute \
  -H "Authorization: Bearer dbapi_your_token_here"
```

## 📚 Supported Databases

### MySQL
```json
{
  "database_type": "mysql",
  "hostname": "localhost",
  "port": 3306,
  "username": "root",
  "password": "password",
  "database": "mydb"
}
```

### SQL Server
```json
{
  "database_type": "sqlsrv",
  "hostname": "server.example.com",
  "port": 1433,
  "username": "sa",
  "password": "password",
  "database": "mydb"
}
```

### Oracle
```json
{
  "database_type": "oracle",
  "hostname": "oracle.example.com",
  "port": 1521,
  "username": "scott",
  "password": "password",
  "service_name": "ORCL"
}
```

## 🗜️ Response Compression

Large responses are automatically compressed using gzip when:
- Client sends `Accept-Encoding: gzip` header
- Response is larger than 1KB
- Compression reduces size by at least 10%

**Response Headers:**
```
Content-Encoding: gzip
X-Original-Size: 5242880
X-Compressed-Size: 512000
X-Compression-Ratio: 90.24%
```

## 📊 Query Types Supported

- **SELECT** - Data retrieval with full CTE support
- **INSERT** - Insert records
- **UPDATE** - Modify existing records
- **DELETE** - Remove records
- **CTE** - Common Table Expressions (WITH clause)
- **CREATE** - Create tables/views
- **DROP** - Drop objects
- **ALTER** - Modify schema
- **TRUNCATE** - Clear table data
- **PROCEDURE** - Execute stored procedures
- **METADATA** - SHOW, DESCRIBE queries

## 🛡️ Security Features

### Rate Limiting
Each token can be configured with:
- Max requests per minute (default: 60)
- Max requests per hour (default: 1000)

Exceeding limits returns HTTP 429 with retry information.

### Origin Control
Tokens can be restricted to specific origins:
- Leave empty for all origins
- Specify comma-separated list of allowed domains
- Requests from other origins get HTTP 403

### SQL Injection Prevention
- All queries use prepared statements
- Parameter binding prevents injection
- Dangerous patterns are detected and blocked

## 📊 Admin Dashboard Features

### Token List
- View all tokens with status
- See usage statistics
- Monitor rate limits and origins
- Quick actions (view, revoke, activate, delete)

### Create Token
- Set token name and description
- Configure rate limits
- Set expiration date
- Define allowed origins
- Token shown only once (copy immediately!)

### Token Details
- View complete token information
- See usage statistics and metrics
- Review activity log (last 50 requests)
- View success rate and average response time
- Access compression statistics

## 📁 Project Structure

```
app/
├── Services/
│   ├── DynamicConnectionManager.php    # Connection lifecycle
│   ├── DatabaseConfigBuilder.php       # DB-specific configs
│   ├── ConnectionValidator.php         # Credential validation
│   ├── QueryExecutor.php               # Query execution
│   └── QueryValidator.php              # Query validation
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   ├── QueryController.php     # Query execution API
│   │   │   └── ConnectionController.php # Connection testing API
│   │   └── Admin/
│   │       ├── AuthController.php      # Google OAuth
│   │       └── TokenController.php     # Token management
│   ├── Middleware/
│   │   ├── ValidateApiToken.php        # API authentication
│   │   └── AdminAuthentication.php     # Admin session check
│   └── Traits/
│       └── ApiResponseTrait.php        # Standardized responses
├── Models/
│   ├── ApiToken.php                    # Token model
│   ├── ApiTokenLog.php                 # Request logging
│   └── AdminUser.php                   # Admin users
└── Exceptions/
    └── DatabaseQueryException.php      # Custom exceptions

routes/
├── api.php                             # API routes
└── web.php                             # Web/admin routes

resources/views/
├── api-home.blade.php                  # API documentation page
├── api-docs.blade.php                  # Full documentation
└── admin/
    ├── login.blade.php                 # Google login page
    ├── layout.blade.php                # Admin base layout
    └── tokens/
        ├── index.blade.php             # Token list
        ├── create.blade.php            # Create token form
        └── show.blade.php              # Token details

database/
└── migrations/
    └── 2025_12_03_000001_create_api_tokens_tables.php
```

## 🔍 Monitoring & Logging

### Token Usage Tracking
Each API request logs:
- Token used
- Endpoint accessed
- HTTP method
- Client IP address
- User agent
- Response status code
- Execution time

### Viewing Logs
- Access through admin dashboard
- View per-token activity
- See response codes and timing
- Track compression statistics

## ⚙️ Configuration

### .env Variables
```env
# App Configuration
APP_NAME=DatabaseConnectAPI
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com

# Database (for admin dashboard)
DB_CONNECTION=sqlite

# Session Configuration
SESSION_DRIVER=database

# Cache Configuration
CACHE_STORE=database

# Google OAuth
GOOGLE_CLIENT_ID=your_client_id
GOOGLE_CLIENT_SECRET=your_client_secret
GOOGLE_REDIRECT_URI=https://api.example.com/admin/auth/google/callback

# Admin Emails (comma-separated)
ADMIN_EMAILS=admin@company.com,dev@company.com
```

## 🚨 Error Responses

### 401 Unauthorized
```json
{
  "status": "error",
  "code": 401,
  "message": "API token required",
  "errors": {
    "authentication": "Please provide an API token"
  },
  "timestamp": "2025-12-03T10:30:00Z"
}
```

### 429 Rate Limit
```json
{
  "status": "error",
  "code": 429,
  "message": "Rate limit exceeded",
  "errors": {
    "rate_limit": "Too many requests. Limit: 60 requests per minute"
  },
  "retry_after": 60,
  "timestamp": "2025-12-03T10:30:00Z"
}
```

### 403 Origin Not Allowed
```json
{
  "status": "error",
  "code": 403,
  "message": "Origin not allowed",
  "errors": {
    "origin": "Requests from this origin are not permitted"
  },
  "timestamp": "2025-12-03T10:30:00Z"
}
```

## 📖 Example Usage

### Execute CTE Query
```bash
curl -X POST http://localhost:8000/api/query/execute \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dbapi_abc123..." \
  -H "Accept-Encoding: gzip" \
  -d '{
    "database_type": "mysql",
    "hostname": "localhost",
    "port": 3306,
    "username": "root",
    "password": "password",
    "database": "mydb",
    "query": "WITH sales_2024 AS (SELECT * FROM sales WHERE year = 2024) SELECT * FROM sales_2024 WHERE amount > 1000"
  }'
```

### Test Connection
```bash
curl -X POST http://localhost:8000/api/connection/test \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dbapi_abc123..." \
  -d '{
    "database_type": "sqlsrv",
    "hostname": "sqlserver.local",
    "port": 1433,
    "username": "sa",
    "password": "YourPassword123!",
    "database": "master"
  }'
```

## 🐛 Troubleshooting

### "Token not found" Error
- Verify token is correct and not expired
- Check admin dashboard for token status
- Ensure token is active (not revoked)

### "Origin not allowed" Error
- Check allowed origins in token settings
- Add current domain to allowed origins list
- Leave empty to allow all origins

### Rate Limit Exceeded
- Check token's rate limit configuration
- Wait for retry_after seconds
- Consider increasing limits in admin dashboard

### Compression Not Working
- Ensure `Accept-Encoding: gzip` header is sent
- Check response size (must be > 1KB)
- Verify gzip extension is enabled in PHP

## 📝 API Documentation

For detailed API documentation with all parameters and response examples, visit:
- **Live Documentation**: `http://localhost:8000/api-docs`
- **Full Guide**: See `API_DOCUMENTATION.md`
- **Setup Guide**: See `GOOGLE_AUTH_SETUP.md`
- **Implementation Guide**: See `IMPLEMENTATION_GUIDE.md`

## 🤝 Contributing

Contributions are welcome! Please read [CONTRIBUTING.md](CONTRIBUTING.md) for details on our code of conduct and the process for submitting pull requests.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 🔒 Security

If you discover a security vulnerability, please review our [Security Policy](SECURITY.md).

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 📞 Support

- 📚 [API Documentation](API_DOCUMENTATION.md)
- 🚀 [Deployment Guide](DEPLOYMENT.md)
- 🔧 [Implementation Guide](IMPLEMENTATION_GUIDE.md)
- 🔑 [Google Auth Setup](GOOGLE_AUTH_SETUP.md)
- 🐛 [Report a Bug](https://github.com/YOUR_USERNAME/databaseConnect/issues/new?template=bug_report.md)
- 💡 [Request a Feature](https://github.com/YOUR_USERNAME/databaseConnect/issues/new?template=feature_request.md)

## 🙏 Acknowledgments

- Built with [Laravel](https://laravel.com)
- Inspired by the need for flexible, secure database connectivity
- Thanks to all contributors who help improve this project

---

**Built with ❤️ using Laravel 12 | PHP 8.3+ | MySQL, SQL Server, Oracle**
