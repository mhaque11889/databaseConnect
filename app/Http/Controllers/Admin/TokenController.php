<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TokenController extends Controller
{
    /**
     * Display token management dashboard
     */
    public function index()
    {
        $tokens = ApiToken::withCount('logs')
            ->orderBy('created_at', 'desc')
            ->get();

        $stats = [
            'total_tokens' => $tokens->count(),
            'active_tokens' => $tokens->where('is_active', true)->count(),
            'total_requests' => $tokens->sum('usage_count'),
            'requests_today' => ApiToken::whereHas('logs', function($query) {
                $query->whereDate('created_at', today());
            })->count(),
        ];

        return view('admin.tokens.index', compact('tokens', 'stats'));
    }

    /**
     * Show create token form
     */
    public function create()
    {
        return view('admin.tokens.create');
    }

    /**
     * Store new API token
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'expiry_days' => 'nullable|integer|min:1|max:3650',
            'rate_limit_per_minute' => 'required|integer|min:1|max:1000',
            'rate_limit_per_hour' => 'required|integer|min:1|max:100000',
            'allowed_origins' => 'nullable|string|max:2000',
        ]);

        // Generate plain token (only shown once)
        $plainToken = 'dbapi_' . Str::random(40);
        
        // Process allowed origins - trim and clean up
        $allowedOrigins = null;
        if (!empty($validated['allowed_origins'])) {
            $origins = array_map('trim', explode(',', $validated['allowed_origins']));
            $origins = array_filter($origins); // Remove empty values
            $allowedOrigins = !empty($origins) ? implode(',', $origins) : null;
        }
        
        // Store hashed version
        $token = ApiToken::create([
            'name' => $validated['name'],
            'token' => hash('sha256', $plainToken),
            'description' => $validated['description'] ?? null,
            'expires_at' => isset($validated['expiry_days']) 
                ? now()->addDays($validated['expiry_days']) 
                : null,
            'rate_limit_per_minute' => $validated['rate_limit_per_minute'],
            'rate_limit_per_hour' => $validated['rate_limit_per_hour'],
            'allowed_origins' => $allowedOrigins,
            'is_active' => true,
        ]);

        return redirect()->route('admin.tokens.show', $token->id)
            ->with('success', 'API token created successfully!')
            ->with('plain_token', $plainToken);
    }

    /**
     * Show token details
     */
    public function show(ApiToken $token)
    {
        $token->load(['logs' => function($query) {
            $query->latest()->limit(50);
        }]);

        $stats = $token->getStats();

        return view('admin.tokens.show', compact('token', 'stats'));
    }

    /**
     * Revoke token
     */
    public function revoke(ApiToken $token)
    {
        $token->revoke();

        return redirect()->route('admin.tokens.index')
            ->with('success', 'Token has been revoked successfully.');
    }

    /**
     * Activate token
     */
    public function activate(ApiToken $token)
    {
        $token->update(['is_active' => true]);

        return redirect()->route('admin.tokens.index')
            ->with('success', 'Token has been activated successfully.');
    }

    /**
     * Delete token permanently
     */
    public function destroy(ApiToken $token)
    {
        $token->delete();

        return redirect()->route('admin.tokens.index')
            ->with('success', 'Token has been deleted permanently.');
    }

    /**
     * Get token stats (AJAX)
     */
    public function stats(ApiToken $token)
    {
        return response()->json([
            'stats' => $token->getStats(),
            'recent_logs' => $token->recentLogs(20),
        ]);
    }
}
