<?php

namespace App\Services;

class QueryValidator
{
    /**
     * Validate SQL query
     *
     * @param string $query
     * @return array ['valid' => bool, 'errors' => array, 'query_type' => string]
     */
    public function validate(string $query): array
    {
        $errors = [];

        // Check if query is empty
        if (empty(trim($query))) {
            $errors[] = 'Query cannot be empty';
            return [
                'valid' => false,
                'errors' => $errors,
                'query_type' => null,
            ];
        }

        // Detect query type
        $queryType = $this->detectQueryType($query);

        // Basic SQL injection pattern detection (additional layer)
        $dangerousPatterns = $this->detectDangerousPatterns($query);
        if (!empty($dangerousPatterns)) {
            $errors[] = 'Query contains potentially dangerous patterns: ' . implode(', ', $dangerousPatterns);
        }

        // Check for multiple statements (prevent SQL injection via stacked queries)
        if ($this->hasMultipleStatements($query)) {
            $errors[] = 'Multiple SQL statements are not allowed';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'query_type' => $queryType,
        ];
    }

    /**
     * Detect query type (SELECT, INSERT, UPDATE, DELETE, etc.)
     *
     * @param string $query
     * @return string
     */
    public function detectQueryType(string $query): string
    {
        $query = trim(strtoupper($query));

        // Check for CTE (Common Table Expression) - starts with WITH
        if (str_starts_with($query, 'WITH')) {
            // Determine the main query type after CTE definition
            if (preg_match('/\)\s*(SELECT|INSERT|UPDATE|DELETE)/i', $query, $matches)) {
                return 'CTE_' . strtoupper($matches[1]);
            }
            return 'CTE_SELECT'; // Default to SELECT for CTEs
        }

        if (str_starts_with($query, 'SELECT')) {
            return 'SELECT';
        } elseif (str_starts_with($query, 'INSERT')) {
            return 'INSERT';
        } elseif (str_starts_with($query, 'UPDATE')) {
            return 'UPDATE';
        } elseif (str_starts_with($query, 'DELETE')) {
            return 'DELETE';
        } elseif (str_starts_with($query, 'CREATE')) {
            return 'CREATE';
        } elseif (str_starts_with($query, 'DROP')) {
            return 'DROP';
        } elseif (str_starts_with($query, 'ALTER')) {
            return 'ALTER';
        } elseif (str_starts_with($query, 'TRUNCATE')) {
            return 'TRUNCATE';
        } elseif (str_starts_with($query, 'CALL') || str_starts_with($query, 'EXEC')) {
            return 'PROCEDURE';
        } elseif (str_starts_with($query, 'SHOW') || str_starts_with($query, 'DESCRIBE') || str_starts_with($query, 'DESC')) {
            return 'METADATA';
        }

        return 'UNKNOWN';
    }

    /**
     * Check if query is read-only (SELECT)
     *
     * @param string $query
     * @return bool
     */
    public function isReadOnly(string $query): bool
    {
        $queryType = $this->detectQueryType($query);
        return in_array($queryType, ['SELECT', 'CTE_SELECT', 'SHOW', 'DESCRIBE', 'METADATA']);
    }

    /**
     * Detect dangerous SQL patterns (optional security layer)
     *
     * @param string $query
     * @return array
     */
    private function detectDangerousPatterns(string $query): array
    {
        $dangerous = [];
        $query = strtoupper($query);

        // Check for common SQL injection patterns
        $patterns = [
            '/;\s*(DROP|DELETE|TRUNCATE|ALTER)\s+/i' => 'Stacked DROP/DELETE/TRUNCATE/ALTER',
            '/UNION\s+SELECT/i' => 'UNION SELECT (possible injection)',
            '/--\s*$/' => 'SQL comment at end',
            '/\/\*.*\*\//s' => 'Block comments',
        ];

        foreach ($patterns as $pattern => $description) {
            if (preg_match($pattern, $query)) {
                $dangerous[] = $description;
            }
        }

        return $dangerous;
    }

    /**
     * Check for multiple SQL statements
     *
     * @param string $query
     * @return bool
     */
    private function hasMultipleStatements(string $query): bool
    {
        // Remove string literals to avoid false positives
        $cleanQuery = preg_replace("/'[^']*'/", '', $query);
        $cleanQuery = preg_replace('/"[^"]*"/', '', $cleanQuery);

        // Check if it's a CTE (WITH clause) - CTEs are allowed and may contain commas
        if (preg_match('/^\s*WITH/i', trim($query))) {
            // For CTEs, only check for semicolons in the middle (not at the end)
            $cleanQuery = rtrim($cleanQuery, '; \t\n\r\0\x0B');
            return substr_count($cleanQuery, ';') > 0;
        }

        // Count semicolons (rough check)
        $semicolons = substr_count($cleanQuery, ';');
        
        // Allow one semicolon at the end
        if ($semicolons === 1 && str_ends_with(trim($cleanQuery), ';')) {
            return false;
        }

        return $semicolons > 0;
    }

    /**
     * Validate query is allowed based on configuration
     *
     * @param string $query
     * @param array $allowedTypes
     * @return bool
     */
    public function isAllowedQueryType(string $query, array $allowedTypes = ['SELECT', 'INSERT', 'UPDATE', 'DELETE']): bool
    {
        $queryType = $this->detectQueryType($query);
        
        // If it's a CTE query, check if the base type is allowed
        if (str_starts_with($queryType, 'CTE_')) {
            $baseType = substr($queryType, 4); // Remove 'CTE_' prefix
            return in_array($baseType, $allowedTypes);
        }
        
        return in_array($queryType, $allowedTypes);
    }
}
