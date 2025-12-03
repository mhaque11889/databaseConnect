<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection API</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #f0f0f0;
            background: linear-gradient(135deg, #1a1a1a 0%, #000000 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #2a2a2a;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(255, 215, 0, 0.2);
            border: 2px solid #3a3a3a;
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
            color: #FFD700;
            padding: 40px;
            text-align: center;
            border-bottom: 3px solid #FFD700;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 1.2em;
            opacity: 0.9;
        }
        
        .content {
            padding: 40px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section h2 {
            color: #FFD700;
            font-size: 1.8em;
            margin-bottom: 20px;
            border-bottom: 3px solid #FFD700;
            padding-bottom: 10px;
        }
        
        .section h3 {
            color: #FFD700;
            font-size: 1.3em;
            margin: 20px 0 10px;
        }
        
        .endpoints {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .endpoint-card {
            background: #1a1a1a;
            border: 2px solid #3a3a3a;
            border-radius: 8px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .endpoint-card:hover {
            border-color: #FFD700;
            box-shadow: 0 5px 15px rgba(255, 215, 0, 0.3);
            transform: translateY(-2px);
        }
        
        .method {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.9em;
            margin-bottom: 10px;
        }
        
        .method.post {
            background: #10b981;
            color: white;
        }
        
        .method.get {
            background: #3b82f6;
            color: white;
        }
        
        .endpoint-url {
            font-family: 'Courier New', monospace;
            background: #000;
            color: #FFD700;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            font-size: 0.9em;
            word-break: break-all;
            border: 1px solid #3a3a3a;
        }
        
        .database-types {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        
        .db-badge {
            background: #FFD700;
            color: #000;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
        }
        
        .code-block {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
            margin: 15px 0;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
        }
        
        .code-block pre {
            margin: 0;
            white-space: pre-wrap;
        }
        
        .feature-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            background: #1a1a1a;
            border-radius: 6px;
            border: 1px solid #3a3a3a;
        }
        
        .feature-icon {
            font-size: 1.5em;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #FFD700;
            color: #000;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .status-dot {
            width: 10px;
            height: 10px;
            background: #000;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .quick-start {
            background: #1a1a1a;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #FFD700;
        }
        
        .footer {
            background: #000;
            padding: 30px;
            text-align: center;
            color: #FFD700;
            border-top: 2px solid #FFD700;
        }
        
        .docs-link {
            display: inline-block;
            background: #FFD700;
            color: #000;
            padding: 12px 30px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 20px;
            transition: all 0.3s ease;
        }
        
        .docs-link:hover {
            background: #FFC700;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 215, 0, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🗄️ Database Connection API</h1>
            <p>Dynamic Multi-Database Query Execution Service</p>
            <div class="status-badge">
                <span class="status-dot"></span>
                API is Running
            </div>
        </div>
        
        <div class="content">
            <div class="section">
                <h2>📋 Overview</h2>
                <p>This API allows you to dynamically connect to multiple database types and execute SQL queries without pre-configuring database connections. Perfect for database management tools, query builders, and data integration services.</p>
                
                <div class="database-types">
                    <div class="db-badge">🐬 MySQL</div>
                    <div class="db-badge">🔷 SQL Server</div>
                    <div class="db-badge">🔴 Oracle</div>
                </div>
            </div>
            
            <div class="section">
                <h2>🔌 API Endpoints</h2>
                <div class="endpoints">
                    <div class="endpoint-card">
                        <span class="method post">POST</span>
                        <h3>Execute Query</h3>
                        <div class="endpoint-url">/api/query/execute</div>
                        <p>Execute SQL queries on any database with dynamic connection credentials.</p>
                    </div>
                    
                    <div class="endpoint-card">
                        <span class="method post">POST</span>
                        <h3>Test Connection</h3>
                        <div class="endpoint-url">/api/connection/test</div>
                        <p>Test database connectivity before executing queries.</p>
                    </div>
                    
                    <div class="endpoint-card">
                        <span class="method post">POST</span>
                        <h3>Validate Credentials</h3>
                        <div class="endpoint-url">/api/connection/validate</div>
                        <p>Validate connection parameters without connecting.</p>
                    </div>
                    
                    <div class="endpoint-card">
                        <span class="method get">GET</span>
                        <h3>Health Check</h3>
                        <div class="endpoint-url">/api/health</div>
                        <p>Check if the API service is running properly.</p>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2>🚀 Quick Start</h2>
                <div class="quick-start">
                    <h3>Example Request - Execute Query</h3>
                    <div class="code-block">
<pre>curl -X POST {{ url('/api/query/execute') }} \
  -H "Content-Type: application/json" \
  -H "X-API-Key: your_api_token_here" \
  -H "Accept-Encoding: gzip" \
  -d '{
    "database_type": "mysql",
    "hostname": "localhost",
    "port": 3306,
    "username": "your_username",
    "password": "your_password",
    "database": "your_database",
    "query": "SELECT * FROM users LIMIT 10"
  }'</pre>
                    </div>
                    
                    <h3>Example Response</h3>
                    <div class="code-block">
<pre>{
  "status": "success",
  "code": 200,
  "message": "Query executed successfully",
  "timestamp": "2025-12-03T10:30:00Z",
  "data": {
    "rows": [...],
    "row_count": 10,
    "execution_time_ms": 125.45,
    "query_type": "SELECT"
  }
}</pre>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2>✨ Features</h2>
                <div class="feature-list">
                    <div class="feature-item">
                        <span class="feature-icon">🔐</span>
                        <span>API Token Authentication</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">🔒</span>
                        <span>Secure Prepared Statements</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">⚡</span>
                        <span>Fast Query Execution</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">🗜️</span>
                        <span>Automatic Response Compression</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">🛡️</span>
                        <span>SQL Injection Prevention</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">⏱️</span>
                        <span>Query Timeout Control</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">🚦</span>
                        <span>Rate Limiting per Token</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">🌐</span>
                        <span>Origin/CORS Control</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">📊</span>
                        <span>Execution Time Metrics</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">✅</span>
                        <span>Input Validation</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">🔄</span>
                        <span>Dynamic Connections</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">📝</span>
                        <span>Detailed Error Messages</span>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2>🔐 Authentication</h2>
                <p>All API endpoints require authentication using an API token. Obtain your token from the admin dashboard.</p>
                <div style="background: #1a1a1a; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #FFD700;">
                    <h3 style="color: #FFD700; margin-bottom: 15px;">Authentication Methods</h3>
                    <p><strong>Option 1: X-API-Key Header (Recommended)</strong></p>
                    <div class="code-block" style="margin: 10px 0;">
<pre>X-API-Key: your_token_here</pre>
                    </div>
                    <p style="margin-top: 15px;"><strong>Option 2: Authorization Bearer Token</strong></p>
                    <div class="code-block" style="margin: 10px 0;">
<pre>Authorization: Bearer your_token_here</pre>
                    </div>
                </div>
                <div style="background: #1a1a1a; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #FFD700;">
                    <h3 style="color: #FFD700; margin-bottom: 15px;">🗜️ Response Compression</h3>
                    <p>For large result sets, the API automatically compresses responses using gzip when the client sends:</p>
                    <div class="code-block" style="margin: 10px 0;">
<pre>Accept-Encoding: gzip</pre>
                    </div>
                    <p style="margin-top: 10px;"><strong>Compression Benefits:</strong></p>
                    <ul style="margin-left: 20px; margin-top: 10px; color: #e0e0e0;">
                        <li>Reduces response size by 70-90% for large datasets</li>
                        <li>Faster data transfer over network</li>
                        <li>Automatic decompression by modern HTTP clients</li>
                        <li>Response headers show compression ratio</li>
                    </ul>
                </div>
            </div>

            <div class="section">
                <h2>📚 Required Parameters</h2>
                <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                    <thead>
                        <tr style="background: #f8f9fa;">
                            <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Parameter</th>
                            <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Type</th>
                            <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Required</th>
                            <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><code>database_type</code></td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">string</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">✅ Yes</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">mysql, sqlsrv, or oracle</td>
                        </tr>
                        <tr>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><code>hostname</code></td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">string</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">✅ Yes</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">Database server hostname or IP</td>
                        </tr>
                        <tr>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><code>port</code></td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">integer</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">⭕ Optional</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">Port number (uses default if not provided)</td>
                        </tr>
                        <tr>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><code>username</code></td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">string</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">✅ Yes</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">Database username</td>
                        </tr>
                        <tr>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><code>password</code></td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">string</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">✅ Yes</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">Database password</td>
                        </tr>
                        <tr>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><code>database</code></td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">string</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">✅ Yes</td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">Database/schema name</td>
                        </tr>
                        <tr>
                            <td style="padding: 12px;"><code>query</code></td>
                            <td style="padding: 12px;">string</td>
                            <td style="padding: 12px;">✅ Yes</td>
                            <td style="padding: 12px;">SQL query to execute</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="section" style="text-align: center;">
                <h2>📖 Full Documentation</h2>
                <p>For detailed API documentation, examples, and error codes, please refer to the complete documentation.</p>
                <a href="/api-docs" class="docs-link">View Complete Documentation</a>
            </div>
        </div>
        
        <div class="footer">
            <p><strong>Database Connection API v1.0</strong></p>
            <p>Built with Laravel {{ app()->version() }}</p>
            <p style="margin-top: 10px; font-size: 0.9em;">Base URL: <code>{{ url('/api') }}</code></p>
        </div>
    </div>
</body>
</html>
