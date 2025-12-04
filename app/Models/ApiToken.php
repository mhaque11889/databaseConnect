<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = [
        'admin_user_id',
        'name',
        'token',
        'description',
        'last_used_at',
        'usage_count',
        'is_active',
        'expires_at',
        'rate_limit_per_minute',
        'rate_limit_per_hour',
        'allowed_origins',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Record token usage
     */
    public function recordUsage(string $endpoint, string $method, string $ipAddress, ?string $userAgent, int $responseCode, ?float $executionTime): void
    {
        $this->increment('usage_count');
        $this->update(['last_used_at' => now()]);

        $this->logs()->create([
            'endpoint' => $endpoint,
            'method' => $method,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'response_code' => $responseCode,
            'execution_time_ms' => $executionTime,
            'created_at' => now(),
        ]);
    }

    /**
     * Check if token is valid
     */
    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Revoke token
     */
    public function revoke(): void
    {
        $this->update(['is_active' => false]);
    }

    /**
     * Admin user relationship
     */
    public function admin()
    {
        return $this->belongsTo(AdminUser::class, 'admin_user_id');
    }

    /**
     * Token logs relationship
     */
    public function logs()
    {
        return $this->hasMany(ApiTokenLog::class);
    }

    /**
     * Get recent logs
     */
    public function recentLogs(int $limit = 10)
    {
        return $this->logs()->latest()->limit($limit)->get();
    }

    /**
     * Get usage statistics
     */
    public function getStats(): array
    {
        $logs = $this->logs();

        return [
            'total_requests' => $this->usage_count,
            'last_used' => $this->last_used_at?->diffForHumans(),
            'success_rate' => $this->calculateSuccessRate(),
            'avg_response_time' => round($logs->avg('execution_time_ms'), 2),
            'requests_today' => $logs->whereDate('created_at', today())->count(),
            'requests_this_week' => $logs->where('created_at', '>=', now()->subWeek())->count(),
        ];
    }

    /**
     * Calculate success rate
     */
    private function calculateSuccessRate(): float
    {
        $total = $this->usage_count;
        if ($total === 0) {
            return 0;
        }

        $successful = $this->logs()->whereBetween('response_code', [200, 299])->count();
        return round(($successful / $total) * 100, 2);
    }
}
