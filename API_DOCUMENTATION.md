# Database Connection API - Documentation

**Version:** 1.0  
**Base URL:** `http://localhost:8000/api`  
**Last Updated:** December 3, 2025

---

## 📋 Overview

This API allows you to dynamically connect to multiple database types (MySQL, SQL Server, Oracle) and execute SQL queries without pre-configuring database connections.

### Supported Database Types
- **MySQL** - Port 3306 (default)
- **SQL Server** - Port 1433 (default)
- **Oracle** - Port 1521 (default)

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
curl -X POST http://localhost:8000/api/query/execute \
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
curl -X POST http://localhost:8000/api/query/execute \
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
curl -X POST http://localhost:8000/api/query/execute \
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
  "base_url": "http://localhost:8000/api",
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
   curl http://localhost:8000/api/health
   ```

3. Execute your first query:
   ```bash
   curl -X POST http://localhost:8000/api/query/execute \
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
