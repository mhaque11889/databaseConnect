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
        Schema::table('api_tokens', function (Blueprint $table) {
            // Add missing columns if they don't exist
            if (!Schema::hasColumn('api_tokens', 'rate_limit_per_minute')) {
                $table->integer('rate_limit_per_minute')->default(60)->comment('Max requests per minute');
            }
            
            if (!Schema::hasColumn('api_tokens', 'rate_limit_per_hour')) {
                $table->integer('rate_limit_per_hour')->default(1000)->comment('Max requests per hour');
            }
            
            if (!Schema::hasColumn('api_tokens', 'allowed_origins')) {
                $table->text('allowed_origins')->nullable()->comment('Comma-separated list of allowed origins, null means all origins allowed');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('api_tokens', function (Blueprint $table) {
            $table->dropColumn([
                'rate_limit_per_minute',
                'rate_limit_per_hour',
                'allowed_origins'
            ]);
        });
    }
};
