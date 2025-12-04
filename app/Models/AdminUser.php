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

    /**
     * Check if user is super admin
     * Only mhaque@aes.ac.in can see all tokens and manage other admins' tokens
     */
    public function isSuperAdmin(): bool
    {
        return $this->email === 'mhaque@aes.ac.in';
    }

    /**
     * Relationship: Tokens created by this admin
     */
    public function tokens()
    {
        return $this->hasMany(ApiToken::class);
    }
}

