# API Query Logging Troubleshooting Guide

## Overview

The Database Connection API logs all requests to the `api_token_logs` table for audit, analytics, and debugging purposes.

## What Gets Logged

For each API request, the following information is recorded:

- **Token ID** - Which API token made the request
- **Endpoint** - The API endpoint called (e.g., `/api/query/execute`)
- **HTTP Method** - GET, POST, PUT, DELETE, etc.
- **IP Address** - Client IP address
- **User Agent** - Client browser/application info
- **Response Code** - HTTP status code (200, 400, 401, 429, etc.)
- **Execution Time** - How long the request took in milliseconds
- **Timestamp** - When the request was made

## Quick Diagnostic

Run this command to check if logging is working:

```bash
php artisan api:diagnostic-logging
```

This will check:
- ✓ Database tables exist
- ✓ Number of tokens and logs
- ✓ Recent tokens
- ✓ Recent logs
- ✓ Middleware configuration

## Common Issues and Solutions

### Issue 1: No logs are being created

**Symptoms:**
- `api_token_logs` table is empty
- Admin dashboard shows "No logs" for tokens

**Solutions:**

1. **Run migrations:**
   ```bash
   php artisan migrate
   ```
   
   Verify tables were created:
   ```bash
   php artisan tinker
   > Schema::hasTable('api_token_logs')
   // Should return: true
   ```

2. **Verify middleware is active:**
   Check `routes/api.php`:
   ```php
   Route::middleware('api.token')->group(function () {
       // Routes should be here
   });
   ```

3. **Test with curl:**
   ```bash
   # Create a test request
   curl -X POST http://localhost:8000/api/query/execute \
     -H "X-API-Key: YOUR_TOKEN" \
     -H "Content-Type: application/json" \
     -d '{"database_type":"mysql","hostname":"localhost","port":3306,"username":"root","password":"","database":"test","query":"SELECT 1"}'
   
   # Check logs
   php artisan tinker
   > App\Models\ApiTokenLog::latest()->first()
   ```

4. **Enable debug logging:**
   Add to `config/logging.php`:
   ```php
   'channels' => [
       'api' => [
           'driver' => 'single',
           'path' => storage_path('logs/api.log'),
           'level' => 'debug',
       ],
   ]
   ```

### Issue 2: Some requests are logged but others aren't

**Symptoms:**
- Only successful requests are logged
- Error responses aren't logged
- Failed authentication requests aren't logged

**Cause:** Different error paths might bypass logging

**Solution:** Ensure all endpoints go through the `api.token` middleware:

```php
// routes/api.php
Route::middleware('api.token')->group(function () {
    Route::post('/query/execute', [QueryController::class, 'execute']);
    Route::post('/connection/test', [ConnectionController::class, 'test']);
    Route::post('/connection/validate', [ConnectionController::class, 'validate']);
});
```

### Issue 3: Logs are being created but response codes are wrong

**Symptoms:**
- All logs show status 200
- Error codes aren't being recorded

**Solution:** Check the middleware response handling:

```bash
php artisan tinker
> App\Models\ApiTokenLog::latest()->take(5)->get(['endpoint', 'method', 'response_code'])
```

If all show 200, the middleware might not be capturing the correct response status.

### Issue 4: Database connection errors prevent logging

**Symptoms:**
- Laravel throws errors after making API requests
- Logs aren't saved but queries execute
- See errors in `storage/logs/laravel.log`

**Solution:** The middleware has error handling to prevent logging from breaking requests:

```bash
# Check Laravel logs for any logging errors
tail -f storage/logs/laravel.log

# Look for entries like:
# "Failed to log API request"
```

If you see these errors, check:
1. Database connectivity
2. Foreign key constraints
3. Token record exists in database

## Viewing Logs

### Via Admin Dashboard

1. Go to http://localhost:8000/admin/tokens
2. Click on a token to view its details
3. Scroll to "Request Logs" section
4. View recent requests with response codes and execution times

### Via Artisan Tinker

```bash
php artisan tinker

# Get recent logs
> App\Models\ApiTokenLog::latest()->limit(10)->get()

# Filter by token
> App\Models\ApiToken::find(1)->logs()->latest()->limit(10)->get()

# Check success rate
> App\Models\ApiToken::find(1)->getStats()

# Filter by date
> App\Models\ApiTokenLog::where('created_at', '>=', now()->subDay())->get()

# Filter by response code
> App\Models\ApiTokenLog::where('response_code', '>=', 400)->get()
```

### Via Database Query

```bash
# SQLite
sqlite3 database/database.sqlite

SELECT 
    atl.id,
    at.name as token_name,
    atl.method,
    atl.endpoint,
    atl.response_code,
    atl.execution_time_ms,
    atl.created_at
FROM api_token_logs atl
JOIN api_tokens at ON atl.api_token_id = at.id
ORDER BY atl.created_at DESC
LIMIT 20;
```

## Log Cleanup

### Automatic Cleanup

To clean up old logs (older than 30 days), run:

```bash
php artisan api:clean-logs --days=30
```

Add to crontab to run automatically:

```cron
# Clean logs older than 30 days, daily at 2 AM
0 2 * * * cd /path/to/app && php artisan api:clean-logs --days=30
```

### Manual Cleanup

```bash
php artisan tinker
> App\Models\ApiTokenLog::where('created_at', '<', now()->subDays(30))->delete()
```

## Performance Considerations

### Large Log Tables

If you have millions of logs, queries might be slow. Create indexes:

```bash
php artisan tinker
> Schema::table('api_token_logs', function ($table) {
    $table->index(['api_token_id', 'created_at']);
    $table->index('response_code');
    $table->index('created_at');
})
```

### Archive Old Logs

For long-term retention, consider archiving logs:

```bash
php artisan api:archive-logs --before='2024-01-01'
```

## Expected Behavior

### After Making an API Request

1. Request is received
2. Middleware authenticates token
3. Middleware checks rate limits (uses logs)
4. Request is processed
5. Middleware logs the request AFTER response

### What You Should See

- Admin dashboard shows token usage stats
- Recent Logs section displays new entries
- Activity Log shows IP addresses and response codes
- Rate limiting works (uses logs to count requests)

## Debugging Steps

If logging still isn't working:

1. **Enable query logging:**
   ```php
   // config/database.php
   'sqlite' => [
       'driver' => 'sqlite',
       'url' => env('DATABASE_URL'),
       'database' => env('DB_DATABASE', database_path('database.sqlite')),
       'prefix' => '',
       'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
       'logging' => true,  // Add this
   ],
   ```

2. **Check the log file:**
   ```bash
   tail -100 storage/logs/laravel.log
   ```

3. **Verify token exists:**
   ```bash
   php artisan tinker
   > App\Models\ApiToken::where('name', 'MyToken')->first()
   ```

4. **Test logging manually:**
   ```bash
   php artisan tinker
   > $token = App\Models\ApiToken::first()
   > $token->recordUsage('/api/test', 'POST', '127.0.0.1', 'Manual Test', 200, 125.5)
   > App\Models\ApiTokenLog::latest()->first()
   ```

## Related Configuration

- Middleware: `app/Http/Middleware/ValidateApiToken.php`
- Model: `app/Models/ApiTokenLog.php`
- Migration: `database/migrations/2025_12_03_000001_create_api_tokens_tables.php`
- Database: `database/database.sqlite` (default)

## Support

If you're still experiencing issues:

1. Check [API_DOCUMENTATION.md](API_DOCUMENTATION.md)
2. Review [SECURITY.md](SECURITY.md) for security-related logging
3. Check Laravel logs: `storage/logs/laravel.log`
4. Run diagnostic: `php artisan api:diagnostic-logging`
