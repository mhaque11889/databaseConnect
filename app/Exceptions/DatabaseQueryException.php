<?php

namespace App\Exceptions;

use Exception;

class DatabaseQueryException extends Exception
{
    protected $details;
    protected $databaseType;

    public function __construct(string $message, array $details = [], string $databaseType = '', int $code = 0, Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->details = $details;
        $this->databaseType = $databaseType;
    }

    /**
     * Get exception details
     *
     * @return array
     */
    public function getDetails(): array
    {
        return $this->details;
    }

    /**
     * Get database type
     *
     * @return string
     */
    public function getDatabaseType(): string
    {
        return $this->databaseType;
    }

    /**
     * Format exception for API response
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'error' => $this->getMessage(),
            'details' => $this->details,
            'database_type' => $this->databaseType,
            'code' => $this->getCode(),
        ];
    }

    /**
     * Create exception from PDO exception
     *
     * @param \PDOException $e
     * @param string $databaseType
     * @return static
     */
    public static function fromPDOException(\PDOException $e, string $databaseType = ''): static
    {
        $message = self::getUserFriendlyMessage($e, $databaseType);
        
        $details = [
            'original_message' => $e->getMessage(),
            'sql_state' => $e->getCode(),
        ];

        return new static($message, $details, $databaseType, (int)$e->getCode(), $e);
    }

    /**
     * Get user-friendly error message
     *
     * @param \PDOException $e
     * @param string $databaseType
     * @return string
     */
    private static function getUserFriendlyMessage(\PDOException $e, string $databaseType): string
    {
        $message = $e->getMessage();

        // Common error patterns
        if (str_contains($message, 'Access denied')) {
            return 'Authentication failed. Please check your username and password.';
        }

        if (str_contains($message, 'Unknown database') || str_contains($message, 'database does not exist')) {
            return 'The specified database does not exist.';
        }

        if (str_contains($message, 'Connection refused') || str_contains($message, 'Connection timed out')) {
            return 'Unable to connect to the database server. Please check hostname and port.';
        }

        if (str_contains($message, 'Syntax error')) {
            return 'SQL syntax error in your query.';
        }

        if (str_contains($message, "Table") && str_contains($message, "doesn't exist")) {
            return 'The specified table does not exist in the database.';
        }

        if (str_contains($message, 'Column') && str_contains($message, 'not found')) {
            return 'One or more columns in your query do not exist.';
        }

        // Database-specific errors
        return match (strtolower($databaseType)) {
            'mysql' => self::formatMySQLError($message),
            'sqlsrv' => self::formatSQLServerError($message),
            'oracle' => self::formatOracleError($message),
            default => 'Database query error: ' . $message,
        };
    }

    private static function formatMySQLError(string $message): string
    {
        return 'MySQL Error: ' . $message;
    }

    private static function formatSQLServerError(string $message): string
    {
        return 'SQL Server Error: ' . $message;
    }

    private static function formatOracleError(string $message): string
    {
        return 'Oracle Error: ' . $message;
    }
}
