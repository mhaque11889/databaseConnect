<?php

namespace App\Services;

class ConnectionValidator
{
    /**
     * Validate connection credentials for all database types
     *
     * @param array $credentials
     * @return array Returns empty array if valid, or array of errors
     */
    public function validate(array $credentials): array
    {
        $errors = [];

        // Check required fields
        if (empty($credentials['database_type'])) {
            $errors['database_type'] = 'Database type is required';
        } elseif (!in_array(strtolower($credentials['database_type']), ['mysql', 'sqlsrv', 'oracle'])) {
            $errors['database_type'] = 'Database type must be one of: mysql, sqlsrv, oracle';
        }

        if (empty($credentials['hostname'])) {
            $errors['hostname'] = 'Hostname is required';
        }

        if (empty($credentials['username'])) {
            $errors['username'] = 'Username is required';
        }

        if (!isset($credentials['password'])) {
            $errors['password'] = 'Password is required (can be empty string)';
        }

        if (empty($credentials['database'])) {
            $errors['database'] = 'Database/Schema name is required';
        }

        // Validate port if provided
        if (isset($credentials['port'])) {
            if (!is_numeric($credentials['port']) || $credentials['port'] < 1 || $credentials['port'] > 65535) {
                $errors['port'] = 'Port must be a valid number between 1 and 65535';
            }
        }

        // Validate hostname format (basic check)
        if (!empty($credentials['hostname'])) {
            if (!$this->isValidHostname($credentials['hostname'])) {
                $errors['hostname'] = 'Invalid hostname format';
            }
        }

        return $errors;
    }

    /**
     * Check if hostname is valid (IP address or domain name)
     *
     * @param string $hostname
     * @return bool
     */
    private function isValidHostname(string $hostname): bool
    {
        // Check if it's a valid IP address
        if (filter_var($hostname, FILTER_VALIDATE_IP)) {
            return true;
        }

        // Check if it's a valid domain name or localhost
        if ($hostname === 'localhost' || preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?)*$/', $hostname)) {
            return true;
        }

        return false;
    }

    /**
     * Validate specific requirements for each database type
     *
     * @param array $credentials
     * @return array
     */
    public function validateDatabaseSpecific(array $credentials): array
    {
        $errors = [];
        $type = strtolower($credentials['database_type'] ?? '');

        switch ($type) {
            case 'oracle':
                // Oracle can use either database or service_name
                if (empty($credentials['database']) && empty($credentials['service_name'])) {
                    $errors['database'] = 'Oracle requires either database (SID) or service_name';
                }
                break;

            case 'mysql':
                // MySQL specific validations can go here
                break;

            case 'sqlsrv':
                // SQL Server specific validations can go here
                break;
        }

        return $errors;
    }
}
