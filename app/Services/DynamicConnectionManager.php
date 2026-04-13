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

        // For SQL Server, use custom PDO resolver to handle DSN properly
        if (strtolower($credentials['database_type']) === 'sqlsrv') {
            $this->registerSQLServerConnection($connectionName, $config);
        } else {
            // Set the configuration for other database types
            Config::set("database.connections.{$connectionName}", $config);
        }

        // Store in active connections
        $this->activeConnections[$connectionName] = [
            'created_at' => now(),
            'database_type' => $credentials['database_type'],
            'hostname' => $credentials['hostname'],
        ];

        return $connectionName;
    }

    /**
     * Register SQL Server connection with custom PDO resolver
     *
     * @param string $connectionName
     * @param array $config
     * @return void
     */
    private function registerSQLServerConnection(string $connectionName, array $config): void
    {
        // Store config
        Config::set("database.connections.{$connectionName}", $config);

        // Override PDO resolver to use custom DSN
        DB::extend($connectionName, function($config, $name) {
            $dsn = $config['dsn'] ?? "sqlsrv:Server={$config['host']},{$config['port']};Database={$config['database']};TrustServerCertificate=yes;Encrypt=no;ConnectionPooling=0;LoginTimeout=5";
            $username = $config['username'];
            $password = $config['password'];

            $pdo = new \PDO($dsn, $username, $password, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ]);

            return new \Illuminate\Database\SqlServerConnection($pdo, $config['database'], $config['prefix'] ?? '', $config);
        });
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

            $dbType = strtolower($credentials['database_type']);

            // For SQL Server, use direct PDO connection to handle SSL properly
            if ($dbType === 'sqlsrv') {
                return $this->testSQLServerConnection($credentials);
            }

            // For other databases, use Laravel connection manager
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
                'message' => 'Connection failed - testConnection',
                'details' => [
                    'error' => $e->getMessage(),
                    'code' => $e->getCode(),
                ],
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection test failed - testConnection',
                'details' => [
                    'error' => $e->getMessage(),
                ],
            ];
        }
    }

    /**
     * Test SQL Server connection using direct PDO
     * This bypasses Laravel's connection manager to properly handle SSL options
     *
     * @param array $credentials
     * @return array
     */
    private function testSQLServerConnection(array $credentials): array
    {
        try {
            $host = $credentials['hostname'];
            $port = $credentials['port'] ?? 1433;
            $database = $credentials['database'];
            $username = $credentials['username'];
            $password = $credentials['password'];

            // Build DSN with self-signed certificate trust and timeout settings
            // Timeout must be in DSN for SQL Server, not as PDO attribute
            $dsn = "sqlsrv:Server={$host},{$port};Database={$database};TrustServerCertificate=yes;Encrypt=no;ConnectionPooling=0;LoginTimeout=5";

            // Create direct PDO connection
            $pdo = new \PDO($dsn, $username, $password);

            // Test the connection
            $result = $pdo->query('SELECT 1 as test')->fetch(\PDO::FETCH_ASSOC);

            // Get server version
            $versionResult = $pdo->query('SELECT @@version as version')->fetch(\PDO::FETCH_ASSOC);
            $serverVersion = $versionResult['version'] ?? 'Unknown';

            $pdo = null; // Close connection

            return [
                'success' => true,
                'message' => 'Connection successful',
                'details' => [
                    'database_type' => 'sqlsrv',
                    'hostname' => $host,
                    'database' => $database,
                    'server_version' => $serverVersion,
                ],
            ];
        } catch (\PDOException $e) {
            return [
                'success' => false,
                'message' => 'Connection failed - testSQLServerConnection',
                'details' => [
                    'error' => $e->getMessage(),
                    'code' => $e->getCode(),
                ],
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection test failed - testSQLServerConnection',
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
