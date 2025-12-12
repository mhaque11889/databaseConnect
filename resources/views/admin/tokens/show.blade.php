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
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; font-size: 0.9em;">
            <thead>
                <tr>
                    <th>Date/Time</th>
                    <th>Endpoint</th>
                    <th>Method</th>
                    <th>IP Address</th>
                    <th>Status</th>
                    <th>Response Time</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                @foreach($token->logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('M d, Y g:i A') }}</td>
                        <td><code style="background: #f0f0f0; padding: 3px 8px; border-radius: 3px;">{{ $log->endpoint }}</code></td>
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
                        <td>
                            <button class="btn btn-sm btn-info" onclick="openLogModal({{ $log->id }})">View</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal for displaying log details -->
@foreach($token->logs as $log)
    <div id="modal-{{ $log->id }}" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
        <div class="modal-content" style="background-color: white; margin: 10% auto; padding: 30px; width: 90%; max-width: 900px; border-radius: 8px; max-height: 80vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #f0f0f0; padding-bottom: 15px;">
                <h2 style="margin: 0;">Request Details</h2>
                <button onclick="closeLogModal({{ $log->id }})" style="background: none; border: none; font-size: 28px; cursor: pointer; color: #999;">×</button>
            </div>
            
            <!-- Request Info Header -->
            <div style="background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 15px;">
                    <div>
                        <strong style="color: #666;">Endpoint</strong><br>
                        <code>{{ $log->endpoint }}</code>
                    </div>
                    <div>
                        <strong style="color: #666;">Method</strong><br>
                        <span class="badge" style="background: #667eea; color: white;">{{ $log->method }}</span>
                    </div>
                    <div>
                        <strong style="color: #666;">Status</strong><br>
                        @if($log->response_code >= 200 && $log->response_code < 300)
                            <span class="badge badge-success">{{ $log->response_code }}</span>
                        @elseif($log->response_code >= 400)
                            <span class="badge badge-danger">{{ $log->response_code }}</span>
                        @else
                            <span class="badge badge-warning">{{ $log->response_code }}</span>
                        @endif
                    </div>
                    <div>
                        <strong style="color: #666;">Response Time</strong><br>
                        {{ $log->execution_time_ms ? number_format($log->execution_time_ms, 2) . 'ms' : 'N/A' }}
                    </div>
                </div>
            </div>
            
            <!-- Request Parameters Section -->
            <div style="margin-bottom: 25px;">
                <h3 style="color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px; margin: 0 0 15px 0;">📥 Request Parameters</h3>
                @if($log->request_data)
                    <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; border-left: 4px solid #667eea;">
                        <pre style="margin: 0; overflow-x: auto; font-size: 12px; max-height: 300px; overflow-y: auto;">{{ json_encode($log->request_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                @else
                    <p style="color: #999; font-style: italic;">No request parameters</p>
                @endif
            </div>
            
            <!-- Error Message Section (only show if exists) -->
            @if($log->error_message)
                <div style="margin-bottom: 25px;">
                    <h3 style="color: #d32f2f; border-bottom: 2px solid #d32f2f; padding-bottom: 10px; margin: 0 0 15px 0;">⚠️ Error Message</h3>
                    <div style="background: #ffebee; padding: 15px; border-radius: 5px; border-left: 4px solid #d32f2f;">
                        <code style="color: #c62828; font-size: 14px;">{{ $log->error_message }}</code>
                    </div>
                </div>
            @endif
            
            <!-- Response Errors Section (only show if exists) -->
            @if($log->response_data)
                <div style="margin-bottom: 25px;">
                    <h3 style="color: #d32f2f; border-bottom: 2px solid #d32f2f; padding-bottom: 10px; margin: 0 0 15px 0;">📤 Response Errors</h3>
                    <div style="background: #ffebee; padding: 15px; border-radius: 5px; border-left: 4px solid #d32f2f;">
                        <pre style="margin: 0; overflow-x: auto; font-size: 12px; max-height: 250px; overflow-y: auto; color: #c62828;">{{ json_encode($log->response_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                </div>
            @elseif($log->response_code >= 200 && $log->response_code < 300)
                <div style="margin-bottom: 25px;">
                    <p style="color: #2e7d32; font-size: 14px; background: #e8f5e9; padding: 15px; border-radius: 5px; border-left: 4px solid #2e7d32;">
                        ✅ Request completed successfully - No error details to display
                    </p>
                </div>
            @endif
            
            <!-- User Agent Section -->
            @if($log->user_agent)
                <div style="margin-bottom: 15px;">
                    <h3 style="color: #333; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin: 0 0 15px 0;">🌐 Client Information</h3>
                    <div style="background: #f5f5f5; padding: 15px; border-radius: 5px;">
                        <p style="margin: 5px 0;"><strong>IP Address:</strong> {{ $log->ip_address }}</p>
                        <p style="margin: 5px 0; word-break: break-all;"><strong>User Agent:</strong></p>
                        <pre style="margin: 5px 0; background: white; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;">{{ $log->user_agent }}</pre>
                    </div>
                </div>
            @endif
            
            <!-- Timestamp -->
            <div style="text-align: center; padding-top: 20px; border-top: 1px solid #f0f0f0; color: #999; font-size: 12px;">
                Logged on {{ $log->created_at->format('F j, Y \a\t g:i A') }}
            </div>
            
            <!-- Close Button -->
            <div style="text-align: center; margin-top: 20px;">
                <button onclick="closeLogModal({{ $log->id }})" class="btn btn-secondary">Close</button>
            </div>
        </div>
    </div>
@endforeach

<!-- Modal Scripts -->
<script>
    function openLogModal(logId) {
        const modal = document.getElementById('modal-' + logId);
        if (modal) {
            modal.style.display = 'block';
        }
    }
    
    function closeLogModal(logId) {
        const modal = document.getElementById('modal-' + logId);
        if (modal) {
            modal.style.display = 'none';
        }
    }
    
    // Close modal when clicking outside of it
    window.onclick = function(event) {
        if (event.target.classList && event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
</script>

<style>
    .modal {
        animation: slideIn 0.3s ease-out;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-50px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
@else
    <div class="card">
        <p style="text-align: center; color: #999; padding: 40px 0;">
            No activity yet. This token hasn't been used.
        </p>
    </div>
@endif
@endsection
