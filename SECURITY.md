# Security Policy

## Supported Versions

| Version | Supported          |
| ------- | ------------------ |
| 1.x.x   | :white_check_mark: |

## Reporting a Vulnerability

We take the security of Database Connection API seriously. If you discover a security vulnerability, please follow these steps:

### How to Report

1. **DO NOT** create a public GitHub issue
2. Email the security concern to the project maintainers
3. Include the following information:
   - Description of the vulnerability
   - Steps to reproduce
   - Potential impact
   - Suggested fix (if any)

### What to Expect

- We will acknowledge receipt within 48 hours
- We will provide a detailed response within 7 days
- We will work on a fix and notify you when it's released
- We will credit you in the release notes (if desired)

## Security Best Practices

When deploying this application:

1. **Never commit `.env` files** to version control
2. **Use strong APP_KEY** - Generate with `php artisan key:generate`
3. **Keep dependencies updated** - Run `composer update` regularly
4. **Enable rate limiting** - Configure appropriate limits per token
5. **Use HTTPS** in production
6. **Restrict admin access** - Only add trusted emails to ADMIN_EMAILS
7. **Set APP_DEBUG=false** in production
8. **Monitor logs** regularly for suspicious activity
9. **Rotate API tokens** periodically
10. **Use origin restrictions** for API tokens when possible

## Known Security Features

- SQL injection prevention via prepared statements
- API token authentication with SHA-256 hashing
- Rate limiting per token
- Query validation and dangerous query detection
- CORS/Origin restrictions
- Comprehensive audit logging
- Google OAuth for admin access
