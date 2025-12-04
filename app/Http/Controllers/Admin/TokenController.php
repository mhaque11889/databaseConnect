<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TokenController extends Controller
{
    /**
     * Get current admin user
     */
    private function getCurrentAdmin(): AdminUser
    {
        $adminData = session('admin_user');
        return AdminUser::findOrFail($adminData['id']);
    }

    /**
     * Display token management dashboard
     */
    public function index()
    {
        $currentAdmin = $this->getCurrentAdmin();
        
        // Super admin sees all tokens, others see only their own
        if ($currentAdmin->isSuperAdmin()) {
            $tokens = ApiToken::withCount('logs')
                ->with('admin')
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            $tokens = $currentAdmin->tokens()
                ->withCount('logs')
                ->orderBy('created_at', 'desc')
                ->get();
        }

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

        // Get current admin
        $currentAdmin = $this->getCurrentAdmin();

        // Generate plain token (only shown once)
        $plainToken = 'dbapi_' . Str::random(40);
        
        // Process allowed origins - trim and clean up
        $allowedOrigins = null;
        if (!empty($validated['allowed_origins'])) {
            $origins = array_map('trim', explode(',', $validated['allowed_origins']));
            $origins = array_filter($origins); // Remove empty values
            $allowedOrigins = !empty($origins) ? implode(',', $origins) : null;
        }
        
        // Store hashed version with current admin association
        $token = ApiToken::create([
            'admin_user_id' => $currentAdmin->id,
            'name' => $validated['name'],
            'token' => hash('sha256', $plainToken),
            'description' => $validated['description'] ?? null,
            'expires_at' => isset($validated['expiry_days']) && !empty($validated['expiry_days'])
                ? now()->addDays((int)$validated['expiry_days']) 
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
        $currentAdmin = $this->getCurrentAdmin();
        
        // Check authorization: super admin sees all, others see only their own
        if (!$currentAdmin->isSuperAdmin() && $token->admin_user_id !== $currentAdmin->id) {
            abort(403, 'Unauthorized to view this token.');
        }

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
        $currentAdmin = $this->getCurrentAdmin();
        
        // Check authorization
        if (!$currentAdmin->isSuperAdmin() && $token->admin_user_id !== $currentAdmin->id) {
            abort(403, 'Unauthorized to revoke this token.');
        }

        $token->revoke();

        return redirect()->route('admin.tokens.index')
            ->with('success', 'Token has been revoked successfully.');
    }

    /**
     * Activate token
     */
    public function activate(ApiToken $token)
    {
        $currentAdmin = $this->getCurrentAdmin();
        
        // Check authorization
        if (!$currentAdmin->isSuperAdmin() && $token->admin_user_id !== $currentAdmin->id) {
            abort(403, 'Unauthorized to activate this token.');
        }

        $token->update(['is_active' => true]);

        return redirect()->route('admin.tokens.index')
            ->with('success', 'Token has been activated successfully.');
    }

    /**
     * Delete token permanently
     */
    public function destroy(ApiToken $token)
    {
        $currentAdmin = $this->getCurrentAdmin();
        
        // Check authorization
        if (!$currentAdmin->isSuperAdmin() && $token->admin_user_id !== $currentAdmin->id) {
            abort(403, 'Unauthorized to delete this token.');
        }

        $token->delete();

        return redirect()->route('admin.tokens.index')
            ->with('success', 'Token has been deleted permanently.');
    }

    /**
     * Get token stats (AJAX)
     */
    public function stats(ApiToken $token)
    {
        $currentAdmin = $this->getCurrentAdmin();
        
        // Check authorization
        if (!$currentAdmin->isSuperAdmin() && $token->admin_user_id !== $currentAdmin->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'stats' => $token->getStats(),
            'recent_logs' => $token->recentLogs(20),
        ]);
    }
}

