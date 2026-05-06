# Deployment Guide for Database Connection API

## Table of Contents
- [Production Deployment](#production-deployment)
- [Environment Configuration](#environment-configuration)
- [Security Checklist](#security-checklist)
- [Platform-Specific Guides](#platform-specific-guides)
- [Post-Deployment](#post-deployment)

## Production Deployment

### 1. Server Requirements

- PHP 8.2 or higher (Laravel 11+ requires 8.2+, Laravel 12 requires 8.2+)
- Composer
- Web server (Apache/Nginx)
- PDO extensions for target databases:
  - `pdo_mysql` for MySQL (usually included)
  - `pdo_sqlsrv` for SQL Server (requires Microsoft ODBC Driver)
  - `pdo_oci` for Oracle (requires Oracle Instant Client)

### 1a. System Dependencies Installation

#### For Oracle Database Support

**Install Oracle Instant Client:**
```bash
# Ubuntu/Debian
apt-get update
apt-get install oracle-instantclient

# Or manually download from:
# https://www.oracle.com/database/technologies/instant-client/

# Set environment variable
export LD_LIBRARY_PATH=/usr/lib/oracle/client64/lib:$LD_LIBRARY_PATH
```

**Install PHP OCI Extension:**
```bash
# Using PECL
pecl install oci8
php -m | grep oci8  # Verify installation
```

**Add to php.ini:**
```ini
extension=oci8.so
```

#### For SQL Server Database Support

**Install Microsoft ODBC Driver:**
```bash
# Ubuntu/Debian
apt-get update
apt-get install msodbcsql17  # or msodbcsql18 for newer versions
apt-get install unixodbc-dev

# Verify installation
cat /etc/odbcinst.ini
```

**Install PHP SQL Server Extensions:**
```bash
# Install sqlsrv extension
pecl install sqlsrv

# Install pdo_sqlsrv extension
pecl install pdo_sqlsrv

# Verify installations
php -m | grep sqlsrv
php -m | grep pdo_sqlsrv
```

**Add to php.ini:**
```ini
extension=sqlsrv.so
extension=pdo_sqlsrv.so
```

### 2. Clone Repository

```bash
git clone https://github.com/your-username/databaseConnect.git
cd databaseConnect
```

### 3. Install Dependencies

```bash
composer install --optimize-autoloader --no-dev
```

### 4. Environment Configuration

```bash
cp .env.production.example .env
```

Edit `.env` and configure:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_KEY=  # Generate with: php artisan key:generate

# Google OAuth
GOOGLE_CLIENT_ID=your_actual_client_id
GOOGLE_CLIENT_SECRET=your_actual_client_secret
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"

# Admin Emails (comma-separated)
ADMIN_EMAILS=admin@yourdomain.com,another@yourdomain.com
```

### 5. Generate Application Key

```bash
php artisan key:generate
```

### 6. Set Permissions

```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### 7. Run Migrations

```bash
php artisan migrate --force
```

### 8. Optimize Application

```bash
php artisan optimize
```

In Laravel 11/12, the `optimize` command handles configuration, routes, and views caching in one step.

### 9. Set Up Web Server

#### Apache (.htaccess in public/)

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

#### Nginx

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/databaseConnect/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 10. Verify Database Drivers Installation

```bash
# Check PHP extensions
php -m

# Should see:
# - pdo_mysql (for MySQL)
# - sqlsrv and pdo_sqlsrv (for SQL Server)
# - oci8 (for Oracle)

# Test individual drivers
php -r "var_dump(extension_loaded('pdo_mysql'));"
php -r "var_dump(extension_loaded('pdo_sqlsrv'));"
php -r "var_dump(extension_loaded('oci8'));"
```

### 11. SSL Certificate (Let's Encrypt)

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.com
```

## Environment Configuration

### Essential Variables

| Variable | Description | Example |
|----------|-------------|---------|
| `APP_ENV` | Environment | `production` |
| `APP_DEBUG` | Debug mode | `false` |
| `APP_URL` | Application URL | `https://api.example.com` |
| `GOOGLE_CLIENT_ID` | OAuth Client ID | From Google Console |
| `GOOGLE_CLIENT_SECRET` | OAuth Secret | From Google Console |
| `ADMIN_EMAILS` | Authorized admins | `admin@example.com,user@example.com` |

### Database Configuration

The API uses SQLite by default for storing tokens and logs:

```env
DB_CONNECTION=sqlite
```

For MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

## Security Checklist

- [ ] `APP_DEBUG=false` in production
- [ ] Strong `APP_KEY` generated
- [ ] `.env` file has proper permissions (600)
- [ ] `.env` is not committed to Git
- [ ] Google OAuth credentials configured
- [ ] `ADMIN_EMAILS` set to trusted users only
- [ ] HTTPS/SSL enabled
- [ ] File permissions set correctly (775 for storage)
- [ ] Rate limits configured in `AppServiceProvider.php`
- [ ] Log monitoring set up
- [ ] Regular backups scheduled
- [ ] Security headers configured in web server or `bootstrap/app.php` middleware

## Platform-Specific Guides

### Heroku

1. Create Heroku app:
```bash
heroku create your-app-name
```

2. Set buildpack:
```bash
heroku buildpacks:set heroku/php
```

3. Configure environment:
```bash
heroku config:set APP_KEY=$(php artisan key:generate --show)
heroku config:set APP_ENV=production
heroku config:set APP_DEBUG=false
heroku config:set GOOGLE_CLIENT_ID=your_id
heroku config:set GOOGLE_CLIENT_SECRET=your_secret
heroku config:set ADMIN_EMAILS=your@email.com
```

4. Deploy:
```bash
git push heroku main
heroku run php artisan migrate --force
```

### DigitalOcean App Platform

1. Connect your GitHub repository
2. Set environment variables in dashboard
3. Configure build command: `composer install --no-dev --optimize-autoloader`
4. Set run command: `heroku-php-apache2 public/`

### AWS EC2

1. Launch Ubuntu instance
2. Install LAMP/LEMP stack
3. Clone repository to `/var/www/html/`
4. Follow standard deployment steps above
5. Configure security groups for HTTP/HTTPS

### Shared Hosting (cPanel)

1. Upload files via FTP/File Manager
2. Set document root to `public/` directory
3. Create `.env` file through File Manager
4. Run migrations via SSH or cron job
5. Ensure PHP 8.3+ is selected

## Post-Deployment

### 1. Create First Admin User

Visit: `https://your-domain.com/admin`
- Login with Google using an email from `ADMIN_EMAILS`

### 2. Generate First API Token

- Go to Admin Dashboard
- Click "Create New Token"
- Set appropriate rate limits
- Copy the generated token

### 3. Test API Endpoint

```bash
curl -X POST https://your-domain.com/api/query \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "connection": {
      "driver": "mysql",
      "host": "your-db-host",
      "port": 3306,
      "database": "your_database",
      "username": "your_user",
      "password": "your_password"
    },
    "query": "SELECT 1 as test"
  }'
```

### 4. Monitor Logs

```bash
tail -f storage/logs/laravel.log
```

### 5. Set Up Monitoring

- Configure log rotation
- Set up uptime monitoring (e.g., UptimeRobot)
- Configure error alerting
- Set up performance monitoring

### 6. Schedule Maintenance Tasks

Add to crontab:

```cron
# Clear old logs (weekly)
0 0 * * 0 cd /path/to/app && php artisan api:clean-logs --days=30

# Database backup (daily)
0 2 * * * cd /path/to/app && php artisan backup:run
```

## Troubleshooting

### Issue: 500 Internal Server Error

**Solution:**
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
chmod -R 775 storage bootstrap/cache
```

### Issue: Google OAuth Not Working

**Solution:**
- Verify `GOOGLE_REDIRECT_URI` matches Google Console
- Check `APP_URL` is correct
- Ensure email is in `ADMIN_EMAILS`

### Issue: API Tokens Not Working

**Solution:**
```bash
php artisan migrate:fresh --force
# Recreate tokens in admin panel
```

### Issue: Performance Problems

**Solution:**
```bash
php artisan optimize
composer dump-autoload --optimize
# Enable OPcache in php.ini
```

## Updating Application

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

## Support

For issues and questions:
- Check [API Documentation](API_DOCUMENTATION.md)
- Review [Implementation Guide](IMPLEMENTATION_GUIDE.md)
- Open an issue on GitHub
- Check application logs in `storage/logs/`
