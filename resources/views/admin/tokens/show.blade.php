@extends('admin.layout')

@section('title', 'Token Details')

@section('content')
<div class="card">
    <div class="card-header">
        <h2>{{ $token->name }}</h2>
        <a href="{{ route('admin.tokens.index') }}" class="btn btn-secondary">← Back to Tokens</a>
    </div>
    
    @if(session('plain_token'))
        <div class="token-display">
            <h3 style="color: #3b82f6; margin-bottom: 10px;">🎉 Token Created Successfully!</h3>
            <p><strong>Copy this token now. You won't be able to see it again!</strong></p>
            <div class="token-value" id="tokenValue">{{ session('plain_token') }}</div>
            <button onclick="copyToken()" class="btn btn-primary" style="margin-top: 10px;">📋 Copy Token</button>
            
            <div class="warning-box" style="margin-top: 20px;">
                <strong>⚠️ Security Note:</strong> Store this token securely. It provides full access to the Database API.
            </div>
            
            <script>
                function copyToken() {
                    const tokenValue = document.getElementById('tokenValue').textContent;
                    navigator.clipboard.writeText(tokenValue).then(() => {
                        alert('Token copied to clipboard!');
                    });
                }
            </script>
        </div>
    @endif
    
    <div style="margin: 20px 0;">
        <h3 style="margin-bottom: 15px;">Token Information</h3>
        <table style="width: auto;">
            <tr>
                <td style="border: none; padding: 8px 20px 8px 0;"><strong>Name:</strong></td>
                <td style="border: none; padding: 8px;">{{ $token->name }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 8px 20px 8px 0;"><strong>Description:</strong></td>
                <td style="border: none; padding: 8px;">{{ $token->description ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 8px 20px 8px 0;"><strong>Status:</strong></td>
                <td style="border: none; padding: 8px;">
                    @if($token->is_active && (!$token->expires_at || $token->expires_at->isFuture()))
                        <span class="badge badge-success">Active</span>
                    @elseif(!$token->is_active)
                        <span class="badge badge-danger">Revoked</span>
                    @else
                        <span class="badge badge-warning">Expired</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td style="border: none; padding: 8px 20px 8px 0;"><strong>Created:</strong></td>
                <td style="border: none; padding: 8px;">{{ $token->created_at->format('M d, Y g:i A') }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 8px 20px 8px 0;"><strong>Expires:</strong></td>
                <td style="border: none; padding: 8px;">{{ $token->expires_at ? $token->expires_at->format('M d, Y') : 'Never' }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 8px 20px 8px 0;"><strong>Last Used:</strong></td>
                <td style="border: none; padding: 8px;">{{ $token->last_used_at ? $token->last_used_at->diffForHumans() : 'Never' }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 8px 20px 8px 0;"><strong>Rate Limit:</strong></td>
                <td style="border: none; padding: 8px;">
                    <span class="badge badge-warning">{{ $token->rate_limit_per_minute }}/min</span>
                    <span class="badge badge-warning" style="margin-left: 5px;">{{ $token->rate_limit_per_hour }}/hour</span>
                </td>
            </tr>
            <tr>
                <td style="border: none; padding: 8px 20px 8px 0;"><strong>Allowed Origins:</strong></td>
                <td style="border: none; padding: 8px;">
                    @if(empty($token->allowed_origins))
                        <span class="badge badge-success">All Origins Allowed</span>
                    @else
                        @foreach(explode(',', $token->allowed_origins) as $origin)
                            <span class="badge badge-warning" style="margin: 2px;">{{ trim($origin) }}</span>
                        @endforeach
                    @endif
                </td>
            </tr>
        </table>
    </div>
    
    <div style="margin: 30px 0;">
        @if($token->is_active)
            <form action="{{ route('admin.tokens.revoke', $token) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to revoke this token? This action cannot be undone.')">Revoke Token</button>
            </form>
        @else
            <form action="{{ route('admin.tokens.activate', $token) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-success">Reactivate Token</button>
            </form>
        @endif
        
        <form action="{{ route('admin.tokens.destroy', $token) }}" method="POST" style="display: inline; margin-left: 10px;">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to permanently delete this token? This action cannot be undone.')">Delete Permanently</button>
        </form>
    </div>
</div>

<div class="card">
    <h3 style="margin-bottom: 20px;">Usage Statistics</h3>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">🔄</div>
            <div class="stat-value">{{ number_format($stats['total_requests']) }}</div>
            <div class="stat-label">Total Requests</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-value">{{ $stats['success_rate'] }}%</div>
            <div class="stat-label">Success Rate</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">⚡</div>
            <div class="stat-value">{{ number_format($stats['avg_response_time'], 1) }}ms</div>
            <div class="stat-label">Avg Response Time</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-value">{{ $stats['requests_today'] }}</div>
            <div class="stat-label">Requests Today</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-value">{{ $stats['requests_this_week'] }}</div>
            <div class="stat-label">Requests This Week</div>
        </div>
    </div>
</div>

@if($token->logs->isNotEmpty())
<div class="card">
    <h3 style="margin-bottom: 20px;">Recent Activity (Last 50 requests)</h3>
    
    <table>
        <thead>
            <tr>
                <th>Date/Time</th>
                <th>Endpoint</th>
                <th>Method</th>
                <th>IP Address</th>
                <th>Status</th>
                <th>Response Time</th>
            </tr>
        </thead>
        <tbody>
            @foreach($token->logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('M d, Y g:i A') }}</td>
                    <td><code>{{ $log->endpoint }}</code></td>
                    <td><span class="badge" style="background: #667eea; color: white;">{{ $log->method }}</span></td>
                    <td>{{ $log->ip_address }}</td>
                    <td>
                        @if($log->response_code >= 200 && $log->response_code < 300)
                            <span class="badge badge-success">{{ $log->response_code }}</span>
                        @elseif($log->response_code >= 400)
                            <span class="badge badge-danger">{{ $log->response_code }}</span>
                        @else
                            <span class="badge badge-warning">{{ $log->response_code }}</span>
                        @endif
                    </td>
                    <td>{{ $log->execution_time_ms ? number_format($log->execution_time_ms, 2) . 'ms' : 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@else
    <div class="card">
        <p style="text-align: center; color: #999; padding: 40px 0;">
            No activity yet. This token hasn't been used.
        </p>
    </div>
@endif
@endsection
