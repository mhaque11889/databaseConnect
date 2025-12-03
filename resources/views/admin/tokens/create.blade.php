@extends('admin.layout')

@section('title', 'Create API Token')

@section('content')
<div class="card">
    <div class="card-header">
        <h2>Create New API Token</h2>
        <a href="{{ route('admin.tokens.index') }}" class="btn btn-secondary">← Back to Tokens</a>
    </div>
    
    <form action="{{ route('admin.tokens.store') }}" method="POST">
        @csrf
        
        <div class="form-group">
            <label for="name">Token Name *</label>
            <input type="text" id="name" name="name" class="form-control" required 
                   placeholder="e.g., Production App, Development, Mobile App"
                   value="{{ old('name') }}">
            @error('name')
                <small style="color: #ef4444;">{{ $message }}</small>
            @enderror
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control" 
                      placeholder="Optional: Describe what this token will be used for">{{ old('description') }}</textarea>
            @error('description')
                <small style="color: #ef4444;">{{ $message }}</small>
            @enderror
        </div>
        
        <div class="form-group">
            <label for="expiry_days">Expiration (days)</label>
            <input type="number" id="expiry_days" name="expiry_days" class="form-control" 
                   min="1" max="3650" placeholder="Leave empty for no expiration"
                   value="{{ old('expiry_days') }}">
            <small style="color: #b0b0b0;">Optional: Number of days until token expires (max 3650 days / ~10 years)</small>
            @error('expiry_days')
                <small style="color: #ef4444;">{{ $message }}</small>
            @enderror
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label for="rate_limit_per_minute">Rate Limit (per minute)</label>
                <input type="number" id="rate_limit_per_minute" name="rate_limit_per_minute" class="form-control" 
                       min="1" max="1000" value="{{ old('rate_limit_per_minute', 60) }}" required>
                <small style="color: #b0b0b0;">Max requests per minute (default: 60)</small>
                @error('rate_limit_per_minute')
                    <small style="color: #ef4444;">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group">
                <label for="rate_limit_per_hour">Rate Limit (per hour)</label>
                <input type="number" id="rate_limit_per_hour" name="rate_limit_per_hour" class="form-control" 
                       min="1" max="100000" value="{{ old('rate_limit_per_hour', 1000) }}" required>
                <small style="color: #b0b0b0;">Max requests per hour (default: 1000)</small>
                @error('rate_limit_per_hour')
                    <small style="color: #ef4444;">{{ $message }}</small>
                @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="allowed_origins">Allowed Origins (CORS)</label>
            <textarea id="allowed_origins" name="allowed_origins" class="form-control" rows="3"
                      placeholder="Leave empty to allow all origins, or enter origins separated by commas:
https://example.com, https://app.example.com">{{ old('allowed_origins') }}</textarea>
            <small style="color: #b0b0b0;">Optional: Comma-separated list of allowed origins. Leave empty to allow requests from any origin.</small>
            @error('allowed_origins')
                <small style="color: #ef4444;">{{ $message }}</small>
            @enderror
        </div>
        
        <div class="warning-box" style="background-color: #fff3cd; border-color: #ffeeba; color: #000">
            <strong>⚠️ Important:</strong> The API token will be shown only once after creation. Make sure to copy and store it securely.
        </div>
        
        <button type="submit" class="btn btn-primary">Generate Token</button>
    </form>
</div>
@endsection
