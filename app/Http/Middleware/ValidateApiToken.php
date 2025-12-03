<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;

class ValidateApiToken
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $tokenString = $request->header('X-API-Key') ?? $request->bearerToken();

        if (!$tokenString) {
            return response()->json([
                'status' => 'error',
                'code' => 401,
                'message' => 'API token required',
                'errors' => [
                    'authentication' => 'Please provide an API token in the X-API-Key header or as a Bearer token'
                ],
                'timestamp' => now()->toIso8601String(),
            ], 401);
        }

        // Hash the token to match database
        $hashedToken = hash('sha256', $tokenString);

        $token = ApiToken::where('token', $hashedToken)->first();

        if (!$token) {
            return response()->json([
                'status' => 'error',
                'code' => 401,
                'message' => 'Invalid API token',
                'errors' => [
                    'authentication' => 'The provided API token is not valid'
                ],
                'timestamp' => now()->toIso8601String(),
            ], 401);
        }

        if (!$token->isValid()) {
            $reason = !$token->is_active ? 'revoked' : 'expired';
            return response()->json([
                'status' => 'error',
                'code' => 401,
                'message' => "API token has been {$reason}",
                'errors' => [
                    'authentication' => "This API token is no longer valid (status: {$reason})"
                ],
                'timestamp' => now()->toIso8601String(),
            ], 401);
        }

        // Check rate limits
        $rateLimitCheck = $this->checkRateLimit($token);
        if ($rateLimitCheck !== true) {
            return $rateLimitCheck;
        }

        // Check allowed origins
        $originCheck = $this->checkOrigin($request, $token);
        if ($originCheck !== true) {
            return $originCheck;
        }

        // Store token in request for later use
        $request->attributes->set('api_token', $token);

        // Continue request
        $response = $next($request);

        // Log the request after response
        $this->logRequest($request, $token, $response);

        return $response;
    }

    /**
     * Check if request origin is allowed
     */
    private function checkOrigin(Request $request, ApiToken $token)
    {
        // If no origins specified, allow all
        if (empty($token->allowed_origins)) {
            return true;
        }
        
        $requestOrigin = $request->header('Origin') ?? $request->header('Referer');
        
        // If no origin in request, allow (for non-browser clients)
        if (empty($requestOrigin)) {
            return true;
        }
        
        // Parse origin from referer if needed
        if (str_contains($requestOrigin, '://')) {
            $parsedUrl = parse_url($requestOrigin);
            $requestOrigin = ($parsedUrl['scheme'] ?? 'http') . '://' . ($parsedUrl['host'] ?? '');
            if (isset($parsedUrl['port']) && !in_array($parsedUrl['port'], [80, 443])) {
                $requestOrigin .= ':' . $parsedUrl['port'];
            }
        }
        
        $allowedOrigins = array_map('trim', explode(',', $token->allowed_origins));
        
        // Check if request origin matches any allowed origin
        foreach ($allowedOrigins as $allowedOrigin) {
            if (strcasecmp(rtrim($requestOrigin, '/'), rtrim($allowedOrigin, '/')) === 0) {
                return true;
            }
        }
        
        return response()->json([
            'status' => 'error',
            'code' => 403,
            'message' => 'Origin not allowed',
            'errors' => [
                'origin' => 'Requests from this origin are not permitted for this API token'
            ],
            'timestamp' => now()->toIso8601String(),
        ], 403);
    }

    /**
     * Check if token has exceeded rate limits
     */
    private function checkRateLimit(ApiToken $token)
    {
        $now = now();
        
        // Check per-minute rate limit
        $requestsLastMinute = $token->logs()
            ->where('created_at', '>=', $now->copy()->subMinute())
            ->count();
            
        if ($requestsLastMinute >= $token->rate_limit_per_minute) {
            return response()->json([
                'status' => 'error',
                'code' => 429,
                'message' => 'Rate limit exceeded',
                'errors' => [
                    'rate_limit' => "Too many requests. Limit: {$token->rate_limit_per_minute} requests per minute"
                ],
                'retry_after' => 60,
                'timestamp' => $now->toIso8601String(),
            ], 429);
        }
        
        // Check per-hour rate limit
        $requestsLastHour = $token->logs()
            ->where('created_at', '>=', $now->copy()->subHour())
            ->count();
            
        if ($requestsLastHour >= $token->rate_limit_per_hour) {
            return response()->json([
                'status' => 'error',
                'code' => 429,
                'message' => 'Rate limit exceeded',
                'errors' => [
                    'rate_limit' => "Too many requests. Limit: {$token->rate_limit_per_hour} requests per hour"
                ],
                'retry_after' => 3600,
                'timestamp' => $now->toIso8601String(),
            ], 429);
        }
        
        return true;
    }

    /**
     * Log API request
     */
    private function logRequest(Request $request, ApiToken $token, $response): void
    {
        $executionTime = defined('LARAVEL_START') ? (microtime(true) - LARAVEL_START) * 1000 : null;

        $token->recordUsage(
            endpoint: $request->path(),
            method: $request->method(),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
            responseCode: $response->status(),
            executionTime: $executionTime
        );
    }
}
