# Google OAuth Admin Dashboard - Setup Instructions

## 📋 Overview

The admin dashboard allows you to:
- Login securely with Google OAuth
- Generate API tokens for authorized clients
- View token usage statistics
- Monitor API requests in real-time
- Revoke or delete tokens

---

## 🚀 Setup Instructions

### Step 1: Install Laravel Socialite

```bash
composer require laravel/socialite
```

### Step 2: Run Database Migrations

```bash
php artisan migrate
```

This will create three tables:
- `api_tokens` - Stores API tokens (hashed)
- `api_token_logs` - Logs all API requests
- `admin_users` - Stores admin user information from Google

### Step 3: Set Up Google OAuth

#### 3.1 Create Google OAuth Client

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select existing
3. Navigate to **APIs & Services** > **Credentials**
4. Click **Create Credentials** > **OAuth client ID**
5. Choose **Web application**
6. Set **Authorized redirect URIs**:
   - `http://localhost:8000/admin/auth/google/callback`
   - Add your production URL when deploying
7. Copy the **Client ID** and **Client Secret**

#### 3.2 Configure Environment Variables

Update your `.env` file:

```env
GOOGLE_CLIENT_ID=your_actual_client_id_here
GOOGLE_CLIENT_SECRET=your_actual_client_secret_here
GOOGLE_REDIRECT_URI=http://localhost:8000/admin/auth/google/callback

# Add authorized admin emails (comma-separated)
ADMIN_EMAILS=your-email@gmail.com,another-admin@gmail.com
```

**Important:** Only emails listed in `ADMIN_EMAILS` can access the admin panel!

### Step 4: Clear Configuration Cache

```bash
php artisan config:clear
php artisan cache:clear
```

---

## 🔐 How to Use

### Accessing Admin Dashboard

1. **Navigate to Admin Login:**
   ```
   http://localhost:8000/admin/login
   ```

2. **Click "Sign in with Google"**

3. **Authenticate with Google**
   - Only authorized emails can access
   - Non-authorized emails will be rejected

4. **You're in!** Access the token management dashboard

### Creating API Tokens

1. **Go to Admin Dashboard**
   ```
   http://localhost:8000/admin/tokens
   ```

2. **Click "Create New Token"**

3. **Fill in the form:**
   - **Name**: Identifier for this token (e.g., "Production App", "Mobile Client")
   - **Description** (optional): What the token will be used for
   - **Expiration** (optional): Number of days until expiration

4. **Click "Generate Token"**

5. **IMPORTANT:** Copy the token immediately!
   - It's shown **only once**
   - Store it securely
   - Format: `dbapi_[40 random characters]`

### Using API Tokens

Clients must include the token in their API requests:

**Option 1: X-API-Key Header**
```bash
curl -X POST http://localhost:8000/api/query/execute \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dbapi_abc123..." \
  -d '{"database_type":"mysql","hostname":"localhost",...}'
```

**Option 2: Bearer Token**
```bash
curl -X POST http://localhost:8000/api/query/execute \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer dbapi_abc123..." \
  -d '{"database_type":"mysql","hostname":"localhost",...}'
```

### Managing Tokens

From the dashboard, you can:

- **View Token Details**: Click "View" to see usage stats and recent activity
- **Revoke Token**: Temporarily disable without deleting
- **Reactivate Token**: Re-enable a revoked token
- **Delete Token**: Permanently remove (cannot be undone)

### Monitoring Usage

The dashboard provides:

- **Real-time Stats**:
  - Total tokens
  - Active tokens
  - Total requests
  - Requests today

- **Per-Token Stats**:
  - Total requests
  - Success rate
  - Average response time
  - Recent activity log (last 50 requests)

- **Activity Logs** show:
  - Timestamp
  - Endpoint called
  - HTTP method
  - IP address
  - Response status
  - Response time

---

## 🔒 Security Features

### 1. Token Hashing
- Tokens are hashed (SHA-256) before storage
- Plain tokens never stored in database
- Impossible to retrieve original token

### 2. Request Logging
- Every API request is logged with:
  - Token used
  - Endpoint accessed
  - IP address
  - User agent
  - Response code
  - Execution time

### 3. Access Control
- Only whitelisted emails can access admin panel
- Google OAuth provides secure authentication
- Session-based admin authentication

### 4. Token Expiration
- Optional expiration dates
- Expired tokens automatically rejected
- Can be set up to 3650 days (~10 years)

### 5. Token Revocation
- Instant revocation capability
- Revoked tokens rejected immediately
- Can be reactivated if needed

---

## 🧪 Testing the Setup

### Test Admin Login

1. Visit: `http://localhost:8000/admin/login`
2. Click "Sign in with Google"
3. Should redirect to Google
4. After auth, should redirect to token dashboard

### Test Token Creation

1. Create a test token in dashboard
2. Copy the token
3. Test with curl:

```bash
curl -X POST http://localhost:8000/api/connection/test \
  -H "Content-Type: application/json" \
  -H "X-API-Key: YOUR_TOKEN_HERE" \
  -d '{
    "database_type": "mysql",
    "hostname": "localhost",
    "port": 3306,
    "username": "root",
    "password": "password",
    "database": "test"
  }'
```

### Test Without Token

```bash
curl -X POST http://localhost:8000/api/connection/test \
  -H "Content-Type: application/json" \
  -d '{...}'
```

Should return 401 error: "API token required"

---

## 📊 API Response Examples

### Successful Request (with valid token)
```json
{
  "status": "success",
  "code": 200,
  "message": "Connection successful",
  "timestamp": "2025-12-03T10:30:00Z",
  "data": {...}
}
```

### Missing Token
```json
{
  "status": "error",
  "code": 401,
  "message": "API token required",
  "errors": {
    "authentication": "Please provide an API token in the X-API-Key header or as a Bearer token"
  },
  "timestamp": "2025-12-03T10:30:00Z"
}
```

### Invalid Token
```json
{
  "status": "error",
  "code": 401,
  "message": "Invalid API token",
  "errors": {
    "authentication": "The provided API token is not valid"
  },
  "timestamp": "2025-12-03T10:30:00Z"
}
```

### Revoked Token
```json
{
  "status": "error",
  "code": 401,
  "message": "API token has been revoked",
  "errors": {
    "authentication": "This API token is no longer valid (status: revoked)"
  },
  "timestamp": "2025-12-03T10:30:00Z"
}
```

---

## 🚨 Troubleshooting

### Issue: "Google OAuth callback error"

**Solution:**
1. Check Google Cloud Console > Credentials
2. Verify redirect URI matches exactly: `http://localhost:8000/admin/auth/google/callback`
3. Ensure OAuth consent screen is configured
4. Check `.env` file has correct Client ID and Secret

### Issue: "You are not authorized to access the admin panel"

**Solution:**
1. Check `.env` file `ADMIN_EMAILS` setting
2. Ensure your Google email is listed
3. Remove spaces around commas in email list
4. Run `php artisan config:clear`

### Issue: "Class 'Laravel\Socialite\Facades\Socialite' not found"

**Solution:**
```bash
composer require laravel/socialite
php artisan config:clear
```

### Issue: Tokens not working after creation

**Solution:**
1. Verify middleware is registered in `bootstrap/app.php`
2. Clear cache: `php artisan cache:clear`
3. Check token is being sent in correct header
4. Verify token hasn't expired or been revoked

---

## 📱 Production Deployment

### Update Environment Variables

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

GOOGLE_REDIRECT_URI=https://your-domain.com/admin/auth/google/callback
ADMIN_EMAILS=production-admin@company.com
```

### Update Google OAuth

1. Go to Google Cloud Console
2. Add production redirect URI
3. Update authorized domains

### Security Checklist

- [ ] Use HTTPS in production
- [ ] Set `APP_DEBUG=false`
- [ ] Use strong database password
- [ ] Enable Laravel's rate limiting
- [ ] Set up proper backup for `api_tokens` table
- [ ] Monitor token usage regularly
- [ ] Rotate tokens periodically
- [ ] Use strong session driver (redis/database)

---

## 🎯 Best Practices

1. **Token Naming**: Use descriptive names (e.g., "iOS App v2.1", "Web Dashboard Prod")
2. **Token Expiration**: Set expiration for external clients
3. **Regular Audits**: Review token usage monthly
4. **Revoke Unused**: Revoke tokens that haven't been used in 90+ days
5. **Monitor Failures**: Check for tokens with high failure rates
6. **Limit Distribution**: Only share tokens with authorized parties
7. **Secure Storage**: Never commit tokens to version control
8. **Use Descriptions**: Always add detailed descriptions for future reference

---

## 📞 Support

For issues or questions:
1. Check the `API_DOCUMENTATION.md` file
2. Review the `IMPLEMENTATION_GUIDE.md` file
3. Check Laravel and Socialite documentation

---

**Last Updated:** December 3, 2025
**Version:** 1.0
