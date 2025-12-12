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
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Client/Application name');
            $table->string('token', 64)->unique();
            $table->text('description')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->integer('usage_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->integer('rate_limit_per_minute')->default(60)->comment('Max requests per minute');
            $table->integer('rate_limit_per_hour')->default(1000)->comment('Max requests per hour');
            $table->text('allowed_origins')->nullable()->comment('Comma-separated list of allowed origins, null means all origins allowed');
            $table->timestamps();
            
            $table->index('token');
            $table->index('is_active');
        });

        Schema::create('api_token_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_token_id')->constrained()->onDelete('cascade');
            $table->string('endpoint');
            $table->string('method');
            $table->ipAddress('ip_address');
            $table->text('user_agent')->nullable();
            $table->integer('response_code');
            $table->decimal('execution_time_ms', 10, 2)->nullable();
            $table->json('request_data')->nullable()->comment('Request parameters (sanitized)');
            $table->json('response_data')->nullable()->comment('Response data for error responses');
            $table->text('error_message')->nullable()->comment('Error message if request failed');
            $table->timestamp('created_at');
            
            $table->index(['api_token_id', 'created_at']);
        });

        Schema::create('admin_users', function (Blueprint $table) {
            $table->id();
            $table->string('google_id')->unique();
            $table->string('email')->unique();
            $table->string('name');
            $table->string('avatar')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
            
            $table->index('google_id');
            $table->index('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_token_logs');
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('admin_users');
    }
};
