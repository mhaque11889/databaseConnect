---
name: Bug Report
about: Create a report to help us improve
title: '[BUG] '
labels: bug
assignees: ''

---

**Describe the bug**
A clear and concise description of what the bug is.

**To Reproduce**
Steps to reproduce the behavior:
1. Send request to '...'
2. With parameters '....'
3. See error

**Expected behavior**
A clear and concise description of what you expected to happen.

**Actual behavior**
What actually happened.

**API Request Example**
```bash
curl -X POST https://your-domain.com/api/query/execute \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{ ... }'
```

**Error Response**
```json
{
  "error": "..."
}
```

**Environment:**
 - OS: [e.g. Ubuntu 22.04]
 - PHP Version: [e.g. 8.3]
 - Laravel Version: [e.g. 12.41.1]
 - Database Driver: [e.g. MySQL 8.0]

**Logs**
Relevant log entries from `storage/logs/laravel.log`:
```
[timestamp] error message
```

**Additional context**
Add any other context about the problem here.
