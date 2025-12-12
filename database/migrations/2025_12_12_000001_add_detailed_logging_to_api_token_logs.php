<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('api_token_logs', function (Blueprint $table) {
            // Add new columns if they don't exist
            if (!Schema::hasColumn('api_token_logs', 'request_data')) {
                $table->json('request_data')->nullable()->after('execution_time_ms')->comment('Request parameters (sanitized)');
            }
            if (!Schema::hasColumn('api_token_logs', 'response_data')) {
                $table->json('response_data')->nullable()->after('request_data')->comment('Response data for error responses');
            }
            if (!Schema::hasColumn('api_token_logs', 'error_message')) {
                $table->text('error_message')->nullable()->after('response_data')->comment('Error message if request failed');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('api_token_logs', function (Blueprint $table) {
            if (Schema::hasColumn('api_token_logs', 'request_data')) {
                $table->dropColumn('request_data');
            }
            if (Schema::hasColumn('api_token_logs', 'response_data')) {
                $table->dropColumn('response_data');
            }
            if (Schema::hasColumn('api_token_logs', 'error_message')) {
                $table->dropColumn('error_message');
            }
        });
    }
};
