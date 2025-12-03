<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminUser extends Model
{
    protected $fillable = [
        'google_id',
        'email',
        'name',
        'avatar',
        'last_login_at',
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
    ];

    /**
     * Update last login timestamp
     */
    public function updateLastLogin(): void
    {
        $this->update(['last_login_at' => now()]);
    }

    /**
     * Check if user is authorized admin
     */
    public function isAuthorized(): bool
    {
        $allowedEmails = config('auth.admin_emails', []);
        return in_array($this->email, $allowedEmails);
    }
}
