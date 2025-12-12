<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiTokenLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'api_token_id',
        'endpoint',
        'method',
        'ip_address',
        'user_agent',
        'response_code',
        'execution_time_ms',
        'request_data',
        'response_data',
        'error_message',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'request_data' => 'array',
        'response_data' => 'array',
    ];

    /**
     * Token relationship
     */
    public function token()
    {
        return $this->belongsTo(ApiToken::class, 'api_token_id');
    }
}
