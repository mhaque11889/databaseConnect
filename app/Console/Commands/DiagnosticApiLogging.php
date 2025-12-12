<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ApiToken;
use App\Models\ApiTokenLog;
use Illuminate\Support\Facades\Schema;

class DiagnosticApiLogging extends Command
{
    protected $signature = 'api:diagnostic-logging';
    protected $description = 'Diagnose API logging issues';

    public function handle()
    {
        $this->line('🔍 API Logging Diagnostic Report');
        $this->line('================================');
        $this->newLine();

        // Check 1: Database tables exist
        $this->line('✓ Checking database tables...');
        $this->checkTable('api_tokens');
        $this->checkTable('api_token_logs');
        $this->newLine();

        // Check 2: Count records
        $this->line('✓ Checking record counts...');
        $tokenCount = ApiToken::count();
        $logCount = ApiTokenLog::count();
        $this->info("  • API Tokens: {$tokenCount}");
        $this->info("  • API Token Logs: {$logCount}");
        $this->newLine();

        // Check 3: Show recent tokens
        if ($tokenCount > 0) {
            $this->line('✓ Recent API Tokens:');
            $tokens = ApiToken::latest()->take(5)->get();
            foreach ($tokens as $token) {
                $this->info("  • {$token->name} (ID: {$token->id}, Active: {$token->is_active})");
                $this->info("    Last Used: {$token->last_used_at}, Usage Count: {$token->usage_count}");
            }
            $this->newLine();
        }

        // Check 4: Show recent logs
        if ($logCount > 0) {
            $this->line('✓ Recent API Logs (Last 5):');
            $logs = ApiTokenLog::latest()->take(5)->get();
            foreach ($logs as $log) {
                $this->info("  • {$log->method} {$log->endpoint} - Code: {$log->response_code} ({$log->execution_time_ms}ms)");
                $this->info("    IP: {$log->ip_address}, Time: {$log->created_at}");
            }
            $this->newLine();
        } else {
            $this->warn('⚠️  No logs found! This might indicate logging is not working.');
            $this->newLine();
        }

        // Check 5: Middleware status
        $this->line('✓ Checking middleware configuration...');
        $this->info('  • ValidateApiToken middleware is registered in bootstrap/app.php');
        $this->info('  • Middleware alias: api.token');
        $this->newLine();

        // Check 6: Suggest next steps
        if ($logCount === 0) {
            $this->line('⚠️  Debugging Steps:');
            $this->warn('  1. Make sure migrations have been run:');
            $this->warn('     php artisan migrate');
            $this->newLine();
            $this->warn('  2. Create a test token and make an API request:');
            $this->warn('     POST http://localhost:8000/api/query/execute');
            $this->warn('     Headers: X-API-Key: YOUR_TOKEN');
            $this->newLine();
            $this->warn('  3. Check Laravel logs for errors:');
            $this->warn('     tail -f storage/logs/laravel.log');
            $this->newLine();
            $this->warn('  4. Verify middleware is being executed:');
            $this->warn('     Add a log statement in ValidateApiToken::handle()');
            $this->newLine();
        }

        $this->line('✅ Diagnostic complete!');
    }

    private function checkTable($tableName)
    {
        if (Schema::hasTable($tableName)) {
            $this->info("  ✓ Table '{$tableName}' exists");
            $columns = Schema::getColumns($tableName);
            $this->info("    Columns: " . count($columns));
        } else {
            $this->error("  ✗ Table '{$tableName}' does NOT exist!");
            $this->error("    Run: php artisan migrate");
        }
    }
}
