<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminAuthentication
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('admin_user')) {
            return redirect()->route('admin.login');
        }

        $adminUser = session('admin_user');
        
        // Check if user is in allowed emails list
        $allowedEmails = config('auth.admin_emails', []);
        
        if (!in_array($adminUser['email'], $allowedEmails)) {
            session()->forget('admin_user');
            return redirect()->route('admin.login')
                ->with('error', 'You are not authorized to access this area.');
        }

        return $next($request);
    }
}
