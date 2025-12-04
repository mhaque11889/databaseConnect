# Database Connection API - Complete Documentation

**Version:** 2.0  
**Base URL:** `https://dbconnect.aes.ac.in/api`  
**Last Updated:** December 4, 2025  
**PHP Version:** 8.3+  
**Laravel Version:** 12.41.1

---

## 📋 Table of Contents

1. [Overview](#overview)
2. [Authentication](#authentication)
3. [Security Features](#security-features)
4. [API Endpoints](#api-endpoints)
5. [Query Types & CTE Support](#query-types--cte-support)
6. [Response Compression](#response-compression)
7. [Rate Limiting](#rate-limiting)
8. [Database Examples](#database-examples)
9. [Error Handling](#error-handling)
10. [Admin Dashboard](#admin-dashboard)
11. [Best Practices](#best-practices)

---

## 📋 Overview

This is a secure, production-ready REST API for dynamic multi-database query execution. It supports **MySQL, SQL Server, and Oracle** with token-based authentication, automatic response compression, rate limiting, and comprehensive usage tracking.

### Key Features
- 🔐 **Token-based Authentication** with SHA-256 hashing
- 💛 **Rate Limiting** - Per-token request throttling
- 🗜️ **Automatic Compression** - gzip compression for large responses
- 📊 **Usage Tracking** - Complete request logging and analytics
- 🌐 **CORS Control** - Origin-based access restrictions
- 📝 **CTE Support** - Full Common Table Expression support
- ✅ **Query Validation** - SQL injection prevention
- 🔒 **Origin Whitelisting** - Restrict tokens to specific domains

### Supported Databases
- **MySQL** - Port 3306 (default)
- **SQL Server** - Port 1433 (default)
- **Oracle** - Port 1521 (default)

---

## 🔐 Authentication

### Getting an API Token

1. **Visit Admin Dashboard**: `https://dbconnect.aes.ac.in/admin/login`
2. **Sign in with Google** (requires admin email)
3. **Create Token** with your settings:
   - Token name
   - Description
   - Expiration (optional)
   - Rate limits (per minute/hour)
   - Allowed origins (optional)
4. **Copy Token Immediately** - You won't see it again!

Token format: `dbapi_[40 random characters]`

### Authentication Methods

#### Method 1: X-API-Key Header (Recommended)
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "X-API-Key: dbapi_your_token_here"
```

#### Method 2: Bearer Token
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "Authorization: Bearer dbapi_your_token_here"
```

### Missing or Invalid Token
```json
{
  "status": "error",
  "code": 401,
  "message": "API token required",
  "errors": {
    "authentication": "Please provide an API token in the X-API-Key header or as a Bearer token"
  },
  "timestamp": "2025-12-04T10:30:00Z"
}
```

---

## 🛡️ Security Features

### 1. Token Security
- **SHA-256 Hashing** - Tokens stored as secure hashes
- **One-Time Display** - Plain tokens only shown once at creation
- **Expiration Support** - Optional token expiration dates
- **Revocation** - Instant token revocation capability
- **Usage Tracking** - Every request is logged

### 2. Query Security
- **Prepared Statements** - All queries use PDO prepared statements
- **Parameter Binding** - Automatic parameter escaping
- **SQL Injection Prevention** - Pattern detection for dangerous queries
- **Query Validation** - Automatic type detection and validation

### 3. Access Control
- **Rate Limiting** - Per-token request throttling
- **Origin Validation** - Domain-based access restrictions
- **Token Status** - Active/revoked token states
- **Activity Logging** - Complete audit trail

### 4. Data Protection
- **Response Compression** - gzip compression for large responses
- **HTTPS Support** - Secure transport in production
- **Error Sanitization** - Sensitive info removed from errors
- **Connection Timeout** - 5-second default connection timeout

---

## 🔌 API Endpoints

### 1. Execute Query

Execute a SQL query on any supported database with automatic compression and logging.

**Endpoint:** `POST /api/query/execute`

**Headers:**
```
X-API-Key: dbapi_your_token_here
Content-Type: application/json
Accept-Encoding: gzip
```

**Request Body:**
```json
{
  "database_type": "mysql",
  "hostname": "localhost",
  "port": 3306,
  "username": "root",
  "password": "password",
  "database": "mydb",
  "query": "SELECT * FROM users WHERE status = ? LIMIT 10",
  "timeout": 30
}
```

**Request Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `database_type` | string | Yes | `mysql`, `sqlsrv`, or `oracle` |
| `hostname` | string | Yes | Database server hostname or IP address |
| `port` | integer | No | Port number (uses default if not provided) |
| `username` | string | Yes | Database username |
| `password` | string | Yes | Database password |
| `database` | string | Yes | Database/schema name |
| `service_name` | string | No | Oracle service name (Oracle only) |
| `query` | string | Yes | SQL query to execute (supports CTE) |
| `timeout` | integer | No | Query timeout in seconds (1-300, default: 30) |

**Success Response (200):**
```json
{
  "status": "success",
  "code": 200,
  "message": "Query executed successfully",
  "data": {
    "rows": [
      {"id": 1, "name": "John Doe", "email": "john@example.com"},
      {"id": 2, "name": "Jane Smith", "email": "jane@example.com"}
    ],
    "row_count": 2,
    "execution_time_ms": 125.45,
    "query_type": "SELECT"
  },
  "timestamp": "2025-12-04T10:30:00Z"
}
```

**Response Headers (with compression):**
```
Content-Encoding: gzip
X-Original-Size: 5242880
X-Compressed-Size: 512000
X-Compression-Ratio: 90.24%
```

**Rate Limit Exceeded (429):**
```json
{
  "status": "error",
  "code": 429,
  "message": "Rate limit exceeded",
  "errors": {
    "rate_limit": "Too many requests. Limit: 60 requests per minute"
  },
  "retry_after": 60,
  "timestamp": "2025-12-04T10:30:00Z"
}
```

---

### 2. Test Connection

Verify database connectivity before executing queries.

**Endpoint:** `POST /api/connection/test`

**Headers:**
```
X-API-Key: dbapi_your_token_here
Content-Type: application/json
```

**Request Body:**
```json
{
  "database_type": "mysql",
  "hostname": "localhost",
  "port": 3306,
  "username": "root",
  "password": "password",
  "database": "testdb"
}
```

**Success Response (200):**
```json
{
  "status": "success",
  "code": 200,
  "message": "Connection successful",
  "data": {
    "database_type": "mysql",
    "hostname": "localhost",
    "database": "testdb",
    "server_version": "8.0.35"
  },
  "timestamp": "2025-12-04T10:30:00Z"
}
```

**Connection Failed (400):**
```json
{
  "status": "error",
  "code": 400,
  "message": "Connection failed",
  "errors": {
    "error": "Authentication failed. Please check your username and password."
  },
  "timestamp": "2025-12-04T10:30:00Z"
}
```

---

### 3. Validate Credentials

Validate connection parameters without attempting to connect.

**Endpoint:** `POST /api/connection/validate`

**Headers:**
```
X-API-Key: dbapi_your_token_here
Content-Type: application/json
```

**Request Body:**
```json
{
  "database_type": "sqlsrv",
  "hostname": "192.168.1.50",
  "port": 1433,
  "username": "sa",
  "password": "StrongPassword123",
  "database": "Sales"
}
```

**Success Response (200):**
```json
{
  "status": "success",
  "code": 200,
  "message": "Credentials validation passed",
  "data": {
    "credentials": "Valid"
  },
  "timestamp": "2025-12-04T10:30:00Z"
}
```

**Validation Error (422):**
```json
{
  "status": "error",
  "code": 422,
  "message": "Validation failed",
  "errors": {
    "port": ["The port must be between 1 and 65535."],
    "database_type": ["The selected database_type is invalid."]
  },
  "timestamp": "2025-12-04T10:30:00Z"
}
```

---

### 4. Health Check

Check if the API is running (no authentication required).

**Endpoint:** `GET /api/health`

**Success Response (200):**
```json
{
  "status": "success",
  "message": "Database API is running",
  "timestamp": "2025-12-04T10:30:00Z"
}
```

---

## 📝 Query Types & CTE Support

### Supported Query Types

| Query Type | Description | Example |
|-----------|-------------|---------|
| SELECT | Read data | `SELECT * FROM users` |
| CTE_SELECT | With Common Table Expression | `WITH cte AS (...) SELECT ...` |
| INSERT | Add data | `INSERT INTO users (name) VALUES ('John')` |
| UPDATE | Modify data | `UPDATE users SET name='Jane' WHERE id=1` |
| DELETE | Remove data | `DELETE FROM users WHERE id=1` |
| CREATE | Create objects | `CREATE TABLE users (id INT)` |
| DROP | Drop objects | `DROP TABLE users` |
| ALTER | Modify schema | `ALTER TABLE users ADD email VARCHAR(100)` |
| TRUNCATE | Empty table | `TRUNCATE TABLE users` |
| PROCEDURE | Call procedures | `CALL GetUserById(1)` |
| METADATA | Show info | `SHOW TABLES`, `DESCRIBE users` |

### CTE Examples

**Simple CTE:**
```sql
WITH active_users AS (
  SELECT id, name, email FROM users WHERE status = 1
)
SELECT * FROM active_users;
```

**Multiple CTEs:**
```sql
WITH 
  sales_cte AS (SELECT * FROM sales WHERE year = 2024),
  products_cte AS (SELECT * FROM products WHERE active = 1)
SELECT * FROM sales_cte 
JOIN products_cte ON sales_cte.product_id = products_cte.id;
```

**Recursive CTE:**
```sql
WITH RECURSIVE hierarchy AS (
  SELECT id, name, parent_id FROM departments WHERE parent_id IS NULL
  UNION ALL
  SELECT d.id, d.name, d.parent_id 
  FROM departments d 
  INNER JOIN hierarchy h ON d.parent_id = h.id
)
SELECT * FROM hierarchy;
```

---

## 🗜️ Response Compression

### How It Works
- Automatically activated when `Accept-Encoding: gzip` header is sent
- Only compresses responses larger than 1KB
- Only uses compression if it reduces size by at least 10%
- Modern HTTP clients automatically decompress

### Compression Benefits
- **70-90% size reduction** for large result sets
- **Faster network transfer**
- **Reduced bandwidth usage**
- **Transparent to applications**

### Example with Compression
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "X-API-Key: dbapi_token..." \
  -H "Accept-Encoding: gzip" \
  -d '{...}'
```

**Response Headers:**
```
Content-Encoding: gzip
Content-Length: 512000
X-Original-Size: 5242880
X-Compressed-Size: 512000
X-Compression-Ratio: 90.24%
```

---

## 🚦 Rate Limiting

### How It Works
Each token has configurable rate limits:
- **Per-Minute Limit** (default: 60 requests/min)
- **Per-Hour Limit** (default: 1000 requests/hour)

### Rate Limit Exceeded Response (429)
```json
{
  "status": "error",
  "code": 429,
  "message": "Rate limit exceeded",
  "errors": {
    "rate_limit": "Too many requests. Limit: 60 requests per minute"
  },
  "retry_after": 60,
  "timestamp": "2025-12-04T10:30:00Z"
}
```

### Configuring Rate Limits
1. Go to Admin Dashboard: `/admin/tokens`
2. Create or edit a token
3. Set **Rate Limit (per minute)** and **Rate Limit (per hour)**
4. Save changes

### Best Practices
- Set lower limits for external clients
- Monitor token usage in admin dashboard
- Increase limits for batch operations
- Contact admin for limit increases

---

## 🌐 Database Examples

### MySQL Example
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dbapi_token..." \
  -d '{
    "database_type": "mysql",
    "hostname": "localhost",
    "port": 3306,
    "username": "root",
    "password": "password",
    "database": "sales",
    "query": "SELECT * FROM orders WHERE amount > 1000 ORDER BY created_at DESC LIMIT 20"
  }'
```

### SQL Server Example
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dbapi_token..." \
  -d '{
    "database_type": "sqlsrv",
    "hostname": "sqlserver.local",
    "port": 1433,
    "username": "sa",
    "password": "StrongPassword123",
    "database": "Company",
    "query": "SELECT TOP 50 * FROM Employees WHERE Department = 'Sales' ORDER BY Salary DESC"
  }'
```

### Oracle Example
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dbapi_token..." \
  -d '{
    "database_type": "oracle",
    "hostname": "oracle.company.com",
    "port": 1521,
    "username": "scott",
    "password": "oracle_password",
    "service_name": "ORCL",
    "database": "HR",
    "query": "SELECT * FROM EMPLOYEES WHERE SALARY > 50000 AND ROWNUM <= 10"
  }'
```

### CTE Example
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dbapi_token..." \
  -d '{
    "database_type": "mysql",
    "hostname": "localhost",
    "port": 3306,
    "username": "root",
    "password": "password",
    "database": "analytics",
    "query": "WITH monthly_sales AS (SELECT DATE_TRUNC(created_at, MONTH) as month, SUM(amount) as total FROM orders GROUP BY 1) SELECT * FROM monthly_sales WHERE total > 10000"
  }'
```

---

## ⚠️ Error Handling

### Error Response Structure
```json
{
  "status": "error",
  "code": 400,
  "message": "User-friendly error message",
  "errors": {
    "field_name": "Specific error details"
  },
  "timestamp": "2025-12-04T10:30:00Z"
}
```

### HTTP Status Codes

| Code | Meaning | Description |
|------|---------|-------------|
| 200 | OK | Request successful |
| 400 | Bad Request | Connection failed or query error |
| 401 | Unauthorized | Missing or invalid API token |
| 403 | Forbidden | Origin not allowed for this token |
| 429 | Too Many Requests | Rate limit exceeded |
| 422 | Unprocessable Entity | Validation failed |
| 500 | Server Error | Internal server error |

### Common Error Scenarios

**Missing Token:**
```json
{
  "status": "error",
  "code": 401,
  "message": "API token required",
  "errors": {"authentication": "Please provide an API token..."}
}
```

**Invalid Token:**
```json
{
  "status": "error",
  "code": 401,
  "message": "Invalid API token",
  "errors": {"authentication": "The provided API token is not valid"}
}
```

**Revoked Token:**
```json
{
  "status": "error",
  "code": 401,
  "message": "API token has been revoked",
  "errors": {"authentication": "This API token is no longer valid (status: revoked)"}
}
```

**Origin Not Allowed:**
```json
{
  "status": "error",
  "code": 403,
  "message": "Origin not allowed",
  "errors": {"origin": "Requests from this origin are not permitted for this API token"}
}
```

**SQL Syntax Error:**
```json
{
  "status": "error",
  "code": 400,
  "message": "Query execution failed",
  "errors": {"error": "You have an error in your SQL syntax..."}
}
```

**Query Timeout:**
```json
{
  "status": "error",
  "code": 400,
  "message": "Query execution failed",
  "errors": {"error": "Query execution time exceeded the timeout limit"}
}
```

---

## 📊 Admin Dashboard

### Features

**Dashboard Overview:**
- View all tokens with status
- See usage statistics
- Monitor rate limits and origins
- Track total requests

**Token Management:**
- Create new tokens with custom settings
- Set expiration dates
- Configure rate limits per token
- Define allowed origins
- View one-time token (copy immediately)

**Token Details:**
- View complete token information
- See usage statistics and metrics
- Review activity log (last 50 requests)
- View success rate and average response time
- Access compression statistics

**Access Admin Dashboard:**
```
URL: https://dbconnect.aes.ac.in/admin/tokens
Authentication: Google OAuth
Requirements: Admin email in ADMIN_EMAILS
```

### Creating a Token via Dashboard

1. Visit `/admin/tokens`
2. Click "Create New Token"
3. Fill in details:
   - **Name:** e.g., "Mobile App v1.0"
   - **Description:** What it's used for
   - **Expiration:** Optional (in days)
   - **Rate Limit (per minute):** e.g., 60
   - **Rate Limit (per hour):** e.g., 1000
   - **Allowed Origins:** Optional (comma-separated)
4. Click "Generate Token"
5. **Copy token immediately** - you won't see it again!

---

## 💡 Best Practices

### 1. Security
- Never commit tokens to version control
- Rotate tokens periodically
- Use different tokens for different applications
- Set expiration dates on long-term tokens
- Monitor token usage for suspicious activity
- Revoke unused tokens

### 2. Performance
- Always test connections first with `/api/connection/test`
- Use `LIMIT` or `TOP` to limit result sets
- Avoid SELECT * queries (specify columns)
- Request compression with `Accept-Encoding: gzip`
- Use connection pooling if available
- Set appropriate timeouts

### 3. Error Handling
- Implement retry logic with exponential backoff
- Handle rate limit responses (HTTP 429)
- Check for token expiration errors
- Log errors for debugging
- Don't expose credentials in logs

### 4. Rate Limiting
- Implement client-side rate limiting
- Cache frequently accessed data
- Batch queries when possible
- Contact admin for limit increases if needed

### 5. Token Management
- Rotate tokens annually
- Revoke tokens when no longer needed
- Document which applications use which tokens
- Monitor inactive tokens
- Keep admin email list current

---

## 📊 Response Time Metrics

The API returns execution times for every query:

```json
{
  "data": {
    "execution_time_ms": 125.45
  }
}
```

**Performance Guidelines:**
- **< 100ms** - Excellent (most queries)
- **100-500ms** - Good (moderate complexity)
- **500-1000ms** - Average (complex queries)
- **> 1000ms** - Slow (needs optimization)

---

## 🧪 Testing Guide

### Using cURL

**Test Health:**
```bash
curl https://dbconnect.aes.ac.in/api/health
```

**Test Connection:**
```bash
curl -X POST https://dbconnect.aes.ac.in/api/connection/test \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dbapi_your_token" \
  -d '{
    "database_type": "mysql",
    "hostname": "localhost",
    "username": "root",
    "password": "password",
    "database": "test"
  }'
```

**Execute Query:**
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dbapi_your_token" \
  -d '{
    "database_type": "mysql",
    "hostname": "localhost",
    "username": "root",
    "password": "password",
    "database": "test",
    "query": "SELECT 1 as test"
  }'
```

### Using Postman

1. Create new collection
2. Add requests with `X-API-Key` header
3. Use environment variables for sensitive data
4. Test compression with `Accept-Encoding: gzip`
5. Monitor response times and headers

### Using Python

```python
import requests
import json

url = "https://dbconnect.aes.ac.in/api/query/execute"
headers = {
    "X-API-Key": "dbapi_your_token",
    "Content-Type": "application/json",
    "Accept-Encoding": "gzip"
}

payload = {
    "database_type": "mysql",
    "hostname": "localhost",
    "username": "root",
    "password": "password",
    "database": "test",
    "query": "SELECT * FROM users LIMIT 10"
}

response = requests.post(url, headers=headers, json=payload)
print(json.dumps(response.json(), indent=2))
```

---

## 📞 Support & Resources

- **Home:** `https://dbconnect.aes.ac.in`
- **Admin Dashboard:** `https://dbconnect.aes.ac.in/admin/login`
- **Documentation:** `https://dbconnect.aes.ac.in/api-docs`
- **README:** See `README.md`
- **Setup Guide:** See `GOOGLE_AUTH_SETUP.md`

---

**Built with ❤️ using Laravel 12 | PHP 8.3+ | MySQL, SQL Server, Oracle**

---

## 🔌 Endpoints

### 1. Execute Query

Execute a SQL query on any supported database.

**Endpoint:** `POST /api/query/execute`

**Request Body:**
```json
{
  "database_type": "mysql",
  "hostname": "192.168.1.100",
  "port": 3306,
  "username": "dbuser",
  "password": "dbpassword",
  "database": "my_database",
  "query": "SELECT * FROM users LIMIT 10",
  "timeout": 30
}
```

**Request Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `database_type` | string | Yes | Database type: `mysql`, `sqlsrv`, or `oracle` |
| `hostname` | string | Yes | Database server hostname or IP address |
| `port` | integer | No | Port number (uses default if not provided) |
| `username` | string | Yes | Database username |
| `password` | string | Yes | Database password |
| `database` | string | Yes | Database/schema name |
| `service_name` | string | No | Oracle service name (for Oracle only) |
| `query` | string | Yes | SQL query to execute |
| `timeout` | integer | No | Query timeout in seconds (1-300, default: 30) |

**Success Response (200):**
```json
{
  "status": "success",
  "code": 200,
  "message": "Query executed successfully",
  "timestamp": "2025-12-03T10:30:00Z",
  "data": {
    "rows": [
      {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
      },
      {
        "id": 2,
        "name": "Jane Smith",
        "email": "jane@example.com"
      }
    ],
    "row_count": 2,
    "execution_time_ms": 125.45,
    "query_type": "SELECT"
  }
}
```

**Error Response (400):**
```json
{
  "status": "error",
  "code": 400,
  "message": "Connection failed",
  "timestamp": "2025-12-03T10:30:00Z",
  "errors": {
    "error": "Unable to connect to MySQL server at 192.168.1.100:3306",
    "details": "SQLSTATE[HY000] [2002] Connection refused"
  }
}
```

**Validation Error (422):**
```json
{
  "status": "error",
  "code": 422,
  "message": "Validation failed",
  "timestamp": "2025-12-03T10:30:00Z",
  "errors": {
    "database_type": ["The database_type field is required."],
    "hostname": ["The hostname field is required."]
  }
}
```

---

### 2. Test Connection

Test database connectivity without executing a query.

**Endpoint:** `POST /api/connection/test`

**Request Body:**
```json
{
  "database_type": "mysql",
  "hostname": "localhost",
  "port": 3306,
  "username": "root",
  "password": "password",
  "database": "test_db"
}
```

**Request Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `database_type` | string | Yes | Database type: `mysql`, `sqlsrv`, or `oracle` |
| `hostname` | string | Yes | Database server hostname or IP address |
| `port` | integer | No | Port number (uses default if not provided) |
| `username` | string | Yes | Database username |
| `password` | string | Yes | Database password |
| `database` | string | Yes | Database/schema name |
| `service_name` | string | No | Oracle service name (for Oracle only) |

**Success Response (200):**
```json
{
  "status": "success",
  "code": 200,
  "message": "Connection successful",
  "timestamp": "2025-12-03T10:30:00Z",
  "data": {
    "database_type": "mysql",
    "hostname": "localhost",
    "database": "test_db",
    "server_version": "8.0.35"
  }
}
```

**Error Response (400):**
```json
{
  "status": "error",
  "code": 400,
  "message": "Connection failed",
  "timestamp": "2025-12-03T10:30:00Z",
  "errors": {
    "error": "Authentication failed. Please check your username and password."
  }
}
```

---

### 3. Validate Credentials

Validate connection credentials format without attempting to connect.

**Endpoint:** `POST /api/connection/validate`

**Request Body:**
```json
{
  "database_type": "sqlsrv",
  "hostname": "192.168.1.50",
  "port": 1433,
  "username": "sa",
  "password": "StrongPassword123",
  "database": "MyDatabase"
}
```

**Success Response (200):**
```json
{
  "status": "success",
  "code": 200,
  "message": "Credentials validation passed",
  "timestamp": "2025-12-03T10:30:00Z",
  "data": {
    "credentials": "Valid"
  }
}
```

**Validation Error (422):**
```json
{
  "status": "error",
  "code": 422,
  "message": "Validation failed",
  "timestamp": "2025-12-03T10:30:00Z",
  "errors": {
    "port": ["The port must be between 1 and 65535."],
    "database_type": ["The selected database_type is invalid."]
  }
}
```

---

### 4. Health Check

Check if the API is running.

**Endpoint:** `GET /api/health`

**Success Response (200):**
```json
{
  "status": "success",
  "message": "Database API is running",
  "timestamp": "2025-12-03T10:30:00Z"
}
```

---

## 🔐 Security Features

1. **Input Validation** - All inputs are validated before processing
2. **Prepared Statements** - Queries use PDO prepared statements
3. **Connection Timeout** - 5-second connection timeout
4. **Query Timeout** - Configurable query timeout (default 30 seconds)
5. **SQL Injection Prevention** - Multiple layers of protection
6. **Error Sanitization** - Sensitive information removed from errors

---

## 📝 Query Types Supported

| Query Type | Description | Example |
|------------|-------------|---------|
| SELECT | Read data | `SELECT * FROM users` |
| INSERT | Add data | `INSERT INTO users (name) VALUES ('John')` |
| UPDATE | Modify data | `UPDATE users SET name='Jane' WHERE id=1` |
| DELETE | Remove data | `DELETE FROM users WHERE id=1` |
| CREATE | Create objects | `CREATE TABLE users (id INT, name VARCHAR(50))` |
| DROP | Drop objects | `DROP TABLE users` |
| ALTER | Modify objects | `ALTER TABLE users ADD email VARCHAR(100)` |
| TRUNCATE | Empty table | `TRUNCATE TABLE users` |
| PROCEDURE | Call procedures | `CALL GetUserById(1)` |
| METADATA | Show info | `SHOW TABLES`, `DESCRIBE users` |

---

## 🌐 Database-Specific Examples

### MySQL Example
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "Content-Type: application/json" \
  -d '{
    "database_type": "mysql",
    "hostname": "localhost",
    "port": 3306,
    "username": "root",
    "password": "password",
    "database": "testdb",
    "query": "SELECT * FROM products WHERE price > 100"
  }'
```

### SQL Server Example
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "Content-Type: application/json" \
  -d '{
    "database_type": "sqlsrv",
    "hostname": "192.168.1.50",
    "port": 1433,
    "username": "sa",
    "password": "StrongPassword123",
    "database": "Sales",
    "query": "SELECT TOP 10 * FROM Orders ORDER BY OrderDate DESC"
  }'
```

### Oracle Example
```bash
curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
  -H "Content-Type: application/json" \
  -d '{
    "database_type": "oracle",
    "hostname": "oracle-server",
    "port": 1521,
    "username": "system",
    "password": "oracle123",
    "service_name": "ORCL",
    "database": "HR",
    "query": "SELECT * FROM EMPLOYEES WHERE ROWNUM <= 10"
  }'
```

---

## ⚠️ Common Error Codes

| Code | Message | Description |
|------|---------|-------------|
| 200 | Success | Request completed successfully |
| 400 | Bad Request | Invalid request or connection failed |
| 422 | Validation Error | Request validation failed |
| 500 | Server Error | Internal server error |

---

## 🔥 Common Error Scenarios

### Connection Refused
```json
{
  "status": "error",
  "message": "Connection failed",
  "errors": {
    "error": "Unable to connect to the database server. Please check hostname and port."
  }
}
```

### Authentication Failed
```json
{
  "status": "error",
  "message": "Connection failed",
  "errors": {
    "error": "Authentication failed. Please check your username and password."
  }
}
```

### Database Not Found
```json
{
  "status": "error",
  "message": "Connection failed",
  "errors": {
    "error": "The specified database does not exist."
  }
}
```

### SQL Syntax Error
```json
{
  "status": "error",
  "message": "SQL syntax error in your query.",
  "errors": {
    "original_message": "You have an error in your SQL syntax..."
  }
}
```

### Query Timeout
```json
{
  "status": "error",
  "message": "Query execution failed",
  "errors": {
    "error": "Query execution time exceeded the timeout limit"
  }
}
```

---

## 📊 Response Time Metrics

The API returns execution time for every query:

```json
{
  "data": {
    "execution_time_ms": 125.45
  }
}
```

- **< 100ms** - Excellent
- **100-500ms** - Good
- **500-1000ms** - Average
- **> 1000ms** - Slow (consider optimization)

---

## 🧪 Testing with Postman

### Import Collection

1. Create a new Postman collection
2. Add the following requests:
   - Execute Query (POST)
   - Test Connection (POST)
   - Validate Credentials (POST)
   - Health Check (GET)

### Environment Variables
```json
{
  "base_url": "https://dbconnect.aes.ac.in/api",
  "database_type": "mysql",
  "hostname": "localhost",
  "username": "root",
  "password": "password"
}
```

---

## 💡 Best Practices

1. **Always test connections first** using `/api/connection/test`
2. **Use appropriate timeouts** for long-running queries
3. **Limit result sets** using `LIMIT` or `TOP` clauses
4. **Handle errors gracefully** in your client application
5. **Never expose credentials** in logs or error messages
6. **Use HTTPS** in production environments
7. **Implement rate limiting** to prevent abuse

---

## 🚀 Quick Start

1. Start the Laravel server:
   ```bash
   php artisan serve
   ```

2. Test the API:
   ```bash
   curl https://dbconnect.aes.ac.in/api/health
   ```

3. Execute your first query:
   ```bash
   curl -X POST https://dbconnect.aes.ac.in/api/query/execute \
     -H "Content-Type: application/json" \
     -d '{
       "database_type": "mysql",
       "hostname": "localhost",
       "username": "root",
       "password": "password",
       "database": "test",
       "query": "SELECT 1 as test"
     }'
   ```

---

**For support or questions, refer to the IMPLEMENTATION_GUIDE.md**
