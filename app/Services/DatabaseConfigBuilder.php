<?php

namespace App\Services;

class DatabaseConfigBuilder
{
    /**
     * Build database configuration array from user credentials
     *
     * @param array $credentials
     * @return array
     * @throws \InvalidArgumentException
     */
    public function build(array $credentials): array
    {
        $driver = strtolower($credentials['database_type'] ?? '');

        return match ($driver) {
            'mysql' => $this->buildMySQLConfig($credentials),
            'sqlsrv' => $this->buildSQLServerConfig($credentials),
            'oracle' => $this->buildOracleConfig($credentials),
            default => throw new \InvalidArgumentException("Unsupported database type: {$driver}")
        };
    }

    /**
     * Build MySQL configuration
     *
     * @param array $credentials
     * @return array
     */
    private function buildMySQLConfig(array $credentials): array
    {
        return [
            'driver' => 'mysql',
            'host' => $credentials['hostname'],
            'port' => $credentials['port'] ?? 3306,
            'database' => $credentials['database'],
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'charset' => $credentials['charset'] ?? 'utf8mb4',
            'collation' => $credentials['collation'] ?? 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
            'options' => [
                \PDO::ATTR_TIMEOUT => 5,
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ],
        ];
    }

    /**
     * Build SQL Server configuration
     *
     * @param array $credentials
     * @return array
     */
    private function buildSQLServerConfig(array $credentials): array
    {
        $host = $credentials['hostname'];
        $port = $credentials['port'] ?? 1433;
        $database = $credentials['database'];

        return [
            'driver' => 'sqlsrv',
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'dsn' => "sqlsrv:Server={$host},{$port};Database={$database};TrustServerCertificate=yes;Encrypt=no;ConnectionPooling=0;LoginTimeout=5",
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'charset' => $credentials['charset'] ?? 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'options' => [
                \PDO::ATTR_TIMEOUT => 5,
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ],
        ];
    }

    /**
     * Build Oracle configuration
     *
     * @param array $credentials
     * @return array
     */
    private function buildOracleConfig(array $credentials): array
    {
        return [
            'driver' => 'oracle',
            'host' => $credentials['hostname'],
            'port' => $credentials['port'] ?? 1521,
            'database' => $credentials['service_name'] ?? $credentials['database'],
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'charset' => $credentials['charset'] ?? 'AL32UTF8',
            'prefix' => '',
            'prefix_schema' => '',
            'options' => [
                \PDO::ATTR_TIMEOUT => 5,
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ],
        ];
    }
}
