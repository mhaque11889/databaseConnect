@extends('admin.layout')

@section('title', 'API Tokens')

@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-value">{{ $stats['total_tokens'] }}</div>
        <div class="stat-label">Total Tokens</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-value">{{ $stats['active_tokens'] }}</div>
        <div class="stat-label">Active Tokens</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">🔄</div>
        <div class="stat-value">{{ number_format($stats['total_requests']) }}</div>
        <div class="stat-label">Total Requests</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">📅</div>
        <div class="stat-value">{{ $stats['requests_today'] }}</div>
        <div class="stat-label">Requests Today</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>API Tokens</h2>
        <a href="{{ route('admin.tokens.create') }}" class="btn btn-primary">+ Create New Token</a>
    </div>
    
    @if($tokens->isEmpty())
        <p style="text-align: center; color: #999; padding: 40px 0;">
            No API tokens yet. Create your first token to get started.
        </p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Usage</th>
                    <th>Rate Limits</th>
                    <th>Allowed Origins</th>
                    <th>Last Used</th>
                    <th>Expires</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($tokens as $token)
                    <tr>
                        <td>
                            <strong>{{ $token->name }}</strong>
                            @if($token->description)
                                <br><small style="color: #666;">{{ Str::limit($token->description, 50) }}</small>
                            @endif
                        </td>
                        <td>
                            @if($token->is_active && (!$token->expires_at || $token->expires_at->isFuture()))
                                <span class="badge badge-success">Active</span>
                            @elseif(!$token->is_active)
                                <span class="badge badge-danger">Revoked</span>
                            @else
                                <span class="badge badge-warning">Expired</span>
                            @endif
                        </td>
                        <td>{{ number_format($token->usage_count) }} requests</td>
                        <td>
                            <small>{{ $token->rate_limit_per_minute }}/min</small><br>
                            <small>{{ $token->rate_limit_per_hour }}/hour</small>
                        </td>
                        <td>
                            @if(empty($token->allowed_origins))
                                <small style="color: #10b981;">All allowed</small>
                            @else
                                <small>{{ count(explode(',', $token->allowed_origins)) }} origin(s)</small>
                            @endif
                        </td>
                        <td>{{ $token->last_used_at ? $token->last_used_at->diffForHumans() : 'Never' }}</td>
                        <td>{{ $token->expires_at ? $token->expires_at->format('M d, Y') : 'Never' }}</td>
                        <td>{{ $token->created_at->format('M d, Y') }}</td>
                        <td>
                            <a href="{{ route('admin.tokens.show', $token) }}" class="btn btn-secondary" style="font-size: 0.85em; padding: 6px 12px;">View</a>
                            
                            @if($token->is_active)
                                <form action="{{ route('admin.tokens.revoke', $token) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-danger" style="font-size: 0.85em; padding: 6px 12px;" onclick="return confirm('Are you sure?')">Revoke</button>
                                </form>
                            @else
                                <form action="{{ route('admin.tokens.activate', $token) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-success" style="font-size: 0.85em; padding: 6px 12px;">Activate</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
