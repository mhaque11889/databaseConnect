<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    /**
     * Show admin login page
     */
    public function showLogin()
    {
        if (session()->has('admin_user')) {
            return redirect()->route('admin.tokens.index');
        }

        return view('admin.login');
    }

    /**
     * Redirect to Google OAuth
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google OAuth callback
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Check if user is authorized
            $allowedEmails = config('auth.admin_emails', []);
            
            if (!in_array($googleUser->getEmail(), $allowedEmails)) {
                return redirect()->route('admin.login')
                    ->with('error', 'You are not authorized to access the admin panel.');
            }

            // Create or update admin user
            $adminUser = AdminUser::updateOrCreate(
                ['google_id' => $googleUser->getId()],
                [
                    'email' => $googleUser->getEmail(),
                    'name' => $googleUser->getName(),
                    'avatar' => $googleUser->getAvatar(),
                ]
            );

            $adminUser->updateLastLogin();

            // Store in session
            session([
                'admin_user' => [
                    'id' => $adminUser->id,
                    'email' => $adminUser->email,
                    'name' => $adminUser->name,
                    'avatar' => $adminUser->avatar,
                ]
            ]);

            return redirect()->route('admin.tokens.index')
                ->with('success', 'Welcome back, ' . $adminUser->name . '!');

        } catch (\Exception $e) {
            return redirect()->route('admin.login')
                ->with('error', 'Authentication failed. Please try again.');
        }
    }

    /**
     * Logout admin user
     */
    public function logout(Request $request)
    {
        $request->session()->forget('admin_user');
        return redirect()->route('admin.login')
            ->with('success', 'You have been logged out successfully.');
    }
}
