<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Documentation - Database Connection API</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/github-markdown-css@5.5.0/github-markdown.min.css">
    <style>
        * {
            color-scheme: light dark;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f5f7fa;
        }
        
        @media (prefers-color-scheme: dark) {
            body {
                background: #0d1117;
            }
        }
        
        .header {
            background: #000000;
            color: white;
            padding: 30px 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
        
        @media (prefers-color-scheme: dark) {
            .header {
                background: #0d1117;
                border-bottom: 1px solid #30363d;
            }
        }
        
        .header .container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 2em;
            color: white;
        }
        
        @media (prefers-color-scheme: dark) {
            .header h1 {
                color: #e6edf3;
            }
        }
        
        .back-link {
            background: #ffffff;
            color: #000000;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .back-link:hover {
            background: #e5e7eb;
        }
        
        @media (prefers-color-scheme: dark) {
            .back-link {
                background: #238636;
                color: #ffffff;
                border: 1px solid #34a853;
            }
            
            .back-link:hover {
                background: #2ea043;
            }
        }
        
        .markdown-body {
            box-sizing: border-box;
            min-width: 200px;
            max-width: 1200px;
            margin: 40px auto;
            padding: 45px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            border: 1px solid #e5e7eb;
        }
        
        @media (prefers-color-scheme: dark) {
            .markdown-body {
                background: #0d1117;
                border-color: #30363d;
                box-shadow: 0 4px 20px rgba(0,0,0,0.3);
                color: #e6edf3;
            }
            
            .markdown-body h1,
            .markdown-body h2,
            .markdown-body h3,
            .markdown-body h4,
            .markdown-body h5,
            .markdown-body h6 {
                color: #e6edf3;
                border-bottom-color: #30363d;
            }
            
            .markdown-body p,
            .markdown-body li,
            .markdown-body strong,
            .markdown-body em {
                color: #e6edf3;
            }
            
            .markdown-body code {
                background-color: #161b22;
                color: #79c0ff;
                border-radius: 6px;
                padding: 2px 6px;
            }
            
            .markdown-body pre {
                background-color: #0d1117;
                border: 1px solid #30363d;
            }
            
            .markdown-body pre code {
                color: #e6edf3;
                background-color: transparent;
                padding: 0;
            }
            
            .markdown-body blockquote {
                border-left-color: #30363d;
                color: #8b949e;
            }
            
            .markdown-body table tr {
                background-color: #0d1117;
                border-top-color: #30363d;
            }
            
            .markdown-body table tr:nth-child(2n) {
                background-color: #161b22;
            }
            
            .markdown-body table th,
            .markdown-body table td {
                border-color: #30363d;
                color: #e6edf3;
            }
            
            .markdown-body a {
                color: #58a6ff;
            }
            
            .markdown-body a:visited {
                color: #bc8ef7;
            }
        }
        
        @media (max-width: 767px) {
            .markdown-body {
                padding: 15px;
                margin: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>📚 API Documentation</h1>
            <a href="/" class="back-link">← Back to Home</a>
        </div>
    </div>
    
    <article class="markdown-body">
        {!! Str::markdown($content) !!}
    </article>
    
    <script>
        // Add IDs to headings for proper anchor linking
        document.addEventListener('DOMContentLoaded', function() {
            const headings = document.querySelectorAll('.markdown-body h2, .markdown-body h3');
            
            headings.forEach(heading => {
                // Extract text without emojis
                const text = heading.textContent
                    .replace(/[^\w\s]/g, ' ')  // Remove special chars
                    .trim()
                    .toLowerCase()
                    .replace(/\s+/g, '-');  // Replace spaces with hyphens
                
                // Set the ID if not already set
                if (!heading.id) {
                    heading.id = text;
                }
                
                // Add anchor link icon (optional)
                const anchor = document.createElement('a');
                anchor.href = '#' + text;
                anchor.className = 'header-link';
                anchor.title = 'Permalink to this section';
                anchor.innerHTML = '🔗';
                anchor.style.marginLeft = '10px';
                anchor.style.opacity = '0.5';
                anchor.style.textDecoration = 'none';
                anchor.style.fontSize = '0.8em';
                
                heading.appendChild(anchor);
            });
            
            // Smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(link => {
                link.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    const target = document.querySelector(href);
                    
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                        window.location.hash = href;
                    }
                });
            });
        });
    </script>
</body>
</html>
