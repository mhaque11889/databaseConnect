<?php

namespace App\Services;

use App\Exceptions\DatabaseQueryException;
use Illuminate\Support\Facades\DB;
use PDOException;
use Exception;

class QueryExecutor
{
    protected QueryValidator $validator;
    protected float $executionStartTime;

    public function __construct(QueryValidator $validator)
    {
        $this->validator = $validator;
    }

    /**
     * Execute a SQL query on a specific connection
     *
     * @param string $connectionName
     * @param string $query
     * @param string $databaseType
     * @return array
     * @throws DatabaseQueryException
     */
    public function execute(string $connectionName, string $query, string $databaseType = ''): array
    {
        // Validate query
        $validation = $this->validator->validate($query);
        if (!$validation['valid']) {
            throw new DatabaseQueryException(
                'Query validation failed',
                ['validation_errors' => $validation['errors']],
                $databaseType
            );
        }

        try {
            // Start timing
            $this->startTimer();

            // Get connection
            $connection = DB::connection($connectionName);

            // Execute query based on type
            $queryType = $validation['query_type'];
            
            if ($this->validator->isReadOnly($query)) {
                $results = $this->executeSelect($connection, $query);
            } else {
                $results = $this->executeModifying($connection, $query, $queryType);
            }

            // Calculate execution time
            $executionTime = $this->getExecutionTime();

            return [
                'success' => true,
                'query_type' => $queryType,
                'data' => $results,
                'row_count' => count($results),
                'execution_time_ms' => $executionTime,
            ];

        } catch (PDOException $e) {
            throw DatabaseQueryException::fromPDOException($e, $databaseType);
        } catch (Exception $e) {
            throw new DatabaseQueryException(
                'Query execution failed',
                ['error' => $e->getMessage()],
                $databaseType,
                0,
                $e
            );
        }
    }

    /**
     * Execute SELECT query
     *
     * @param \Illuminate\Database\Connection $connection
     * @param string $query
     * @return array
     */
    private function executeSelect($connection, string $query): array
    {
        $results = $connection->select($query);
        return $this->formatResults($results);
    }

    /**
     * Execute modifying query (INSERT, UPDATE, DELETE)
     *
     * @param \Illuminate\Database\Connection $connection
     * @param string $query
     * @param string $queryType
     * @return array
     */
    private function executeModifying($connection, string $query, string $queryType): array
    {
        $affectedRows = $connection->affectedRows($query);
        
        return [
            [
                'affected_rows' => $affectedRows,
                'query_type' => $queryType,
                'message' => "Query executed successfully. {$affectedRows} row(s) affected.",
            ]
        ];
    }

    /**
     * Format query results to array
     *
     * @param mixed $results
     * @return array
     */
    private function formatResults($results): array
    {
        if (empty($results)) {
            return [];
        }

        // Convert stdClass objects to arrays
        return array_map(function ($row) {
            return (array) $row;
        }, $results);
    }

    /**
     * Start execution timer
     *
     * @return void
     */
    private function startTimer(): void
    {
        $this->executionStartTime = microtime(true);
    }

    /**
     * Get execution time in milliseconds
     *
     * @return float
     */
    private function getExecutionTime(): float
    {
        $endTime = microtime(true);
        return round(($endTime - $this->executionStartTime) * 1000, 2);
    }

    /**
     * Execute query with timeout
     *
     * @param string $connectionName
     * @param string $query
     * @param string $databaseType
     * @param int $timeoutSeconds
     * @return array
     * @throws DatabaseQueryException
     */
    public function executeWithTimeout(string $connectionName, string $query, string $databaseType = '', int $timeoutSeconds = 30): array
    {
        // Set query timeout
        $connection = DB::connection($connectionName);
        
        try {
            // MySQL: SET SESSION max_execution_time
            if (strtolower($databaseType) === 'mysql') {
                $connection->statement("SET SESSION max_execution_time = " . ($timeoutSeconds * 1000));
            }
            
            return $this->execute($connectionName, $query, $databaseType);
            
        } catch (Exception $e) {
            if ($e instanceof DatabaseQueryException) {
                throw $e;
            }
            throw new DatabaseQueryException(
                'Query execution failed',
                ['error' => $e->getMessage()],
                $databaseType,
                0,
                $e
            );
        }
    }

    /**
     * Sanitize query (basic cleanup)
     *
     * @param string $query
     * @return string
     */
    public function sanitizeQuery(string $query): string
    {
        // Trim whitespace
        $query = trim($query);
        
        // Remove multiple spaces
        $query = preg_replace('/\s+/', ' ', $query);
        
        return $query;
    }
}
