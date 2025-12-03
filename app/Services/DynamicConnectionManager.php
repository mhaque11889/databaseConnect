<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use PDOException;
use Exception;

class DynamicConnectionManager
{
    protected DatabaseConfigBuilder $configBuilder;
    protected ConnectionValidator $validator;
    protected array $activeConnections = [];

    public function __construct(
        DatabaseConfigBuilder $configBuilder,
        ConnectionValidator $validator
    ) {
        $this->configBuilder = $configBuilder;
        $this->validator = $validator;
    }

    /**
     * Create a dynamic database connection
     *
     * @param array $credentials
     * @return string Connection name
     * @throws Exception
     */
    public function createConnection(array $credentials): string
    {
        // Validate credentials
        $errors = $this->validator->validate($credentials);
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . json_encode($errors));
        }

        // Additional database-specific validation
        $specificErrors = $this->validator->validateDatabaseSpecific($credentials);
        if (!empty($specificErrors)) {
            throw new Exception('Database-specific validation failed: ' . json_encode($specificErrors));
        }

        // Build configuration
        $config = $this->configBuilder->build($credentials);

        // Generate unique connection name
        $connectionName = $this->generateConnectionName($credentials);

        // Set the configuration
        Config::set("database.connections.{$connectionName}", $config);

        // Store in active connections
        $this->activeConnections[$connectionName] = [
            'created_at' => now(),
            'database_type' => $credentials['database_type'],
            'hostname' => $credentials['hostname'],
        ];

        return $connectionName;
    }

    /**
     * Test database connection
     *
     * @param array $credentials
     * @return array ['success' => bool, 'message' => string, 'details' => array]
     */
    public function testConnection(array $credentials): array
    {
        try {
            // Validate credentials first
            $errors = $this->validator->validate($credentials);
            if (!empty($errors)) {
                return [
                    'success' => false,
                    'message' => 'Validation failed',
                    'details' => $errors,
                ];
            }

            // Create temporary connection
            $connectionName = $this->createConnection($credentials);

            // Try to connect and execute a simple query
            $connection = DB::connection($connectionName);
            $pdo = $connection->getPdo();

            // Test query based on database type
            $testQuery = $this->getTestQuery($credentials['database_type']);
            $result = $connection->select($testQuery);

            // Close the connection
            $this->closeConnection($connectionName);

            return [
                'success' => true,
                'message' => 'Connection successful',
                'details' => [
                    'database_type' => $credentials['database_type'],
                    'hostname' => $credentials['hostname'],
                    'database' => $credentials['database'],
                    'server_version' => $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION),
                ],
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Connection failed',
                'details' => [
                    'error' => $e->getMessage(),
                    'code' => $e->getCode(),
                ],
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection test failed',
                'details' => [
                    'error' => $e->getMessage(),
                ],
            ];
        }
    }

    /**
     * Get database connection by name
     *
     * @param string $connectionName
     * @return \Illuminate\Database\Connection
     */
    public function getConnection(string $connectionName)
    {
        return DB::connection($connectionName);
    }

    /**
     * Close and remove a connection
     *
     * @param string $connectionName
     * @return void
     */
    public function closeConnection(string $connectionName): void
    {
        if (isset($this->activeConnections[$connectionName])) {
            DB::purge($connectionName);
            unset($this->activeConnections[$connectionName]);
        }
    }

    /**
     * Generate a unique connection name
     *
     * @param array $credentials
     * @return string
     */
    private function generateConnectionName(array $credentials): string
    {
        $type = $credentials['database_type'];
        $host = $credentials['hostname'];
        $db = $credentials['database'];
        $timestamp = microtime(true);

        return "dynamic_{$type}_" . md5("{$host}_{$db}_{$timestamp}");
    }

    /**
     * Get test query for database type
     *
     * @param string $databaseType
     * @return string
     */
    private function getTestQuery(string $databaseType): string
    {
        return match (strtolower($databaseType)) {
            'mysql' => 'SELECT 1 as test',
            'sqlsrv' => 'SELECT 1 as test',
            'oracle' => 'SELECT 1 as test FROM DUAL',
            default => 'SELECT 1 as test',
        };
    }

    /**
     * Get all active connections
     *
     * @return array
     */
    public function getActiveConnections(): array
    {
        return $this->activeConnections;
    }

    /**
     * Close all active connections
     *
     * @return void
     */
    public function closeAllConnections(): void
    {
        foreach (array_keys($this->activeConnections) as $connectionName) {
            $this->closeConnection($connectionName);
        }
    }
}
