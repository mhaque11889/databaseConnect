<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DynamicConnectionManager;
use App\Services\QueryExecutor;
use App\Exceptions\DatabaseQueryException;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Exception;

class QueryController extends Controller
{
    use ApiResponseTrait;

    protected DynamicConnectionManager $connectionManager;
    protected QueryExecutor $queryExecutor;

    public function __construct(
        DynamicConnectionManager $connectionManager,
        QueryExecutor $queryExecutor
    ) {
        $this->connectionManager = $connectionManager;
        $this->queryExecutor = $queryExecutor;
    }

    /**
     * Execute a SQL query
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function execute(Request $request)
    {
        $connectionName = null;

        try {
            // Validate request
            $validated = $request->validate([
                'database_type' => 'required|string|in:mysql,sqlsrv,oracle',
                'hostname' => 'required|string',
                'port' => 'nullable|integer|min:1|max:65535',
                'username' => 'required|string',
                'password' => 'required|string',
                'database' => 'required|string',
                'service_name' => 'nullable|string', // For Oracle
                'query' => 'required|string',
                'timeout' => 'nullable|integer|min:1|max:300', // Optional timeout in seconds
            ]);

            // Create dynamic connection
            $connectionName = $this->connectionManager->createConnection($validated);

            // Execute query
            $timeout = $validated['timeout'] ?? 30;
            $result = $this->queryExecutor->executeWithTimeout(
                $connectionName,
                $validated['query'],
                $validated['database_type'],
                $timeout
            );

            // Close connection
            $this->connectionManager->closeConnection($connectionName);

            $responseData = [
                'rows' => $result['data'],
                'row_count' => $result['row_count'],
                'execution_time_ms' => $result['execution_time_ms'],
                'query_type' => $result['query_type'],
            ];

            // Check if compression is requested and beneficial
            $response = $this->successResponse($responseData, 'Query executed successfully');
            
            return $this->maybeCompressResponse($request, $response);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationErrorResponse($e->errors());
            
        } catch (DatabaseQueryException $e) {
            // Clean up connection if exists
            if ($connectionName) {
                $this->connectionManager->closeConnection($connectionName);
            }
            
            return $this->errorResponse(
                $e->getMessage(),
                400,
                $e->getDetails()
            );
            
        } catch (Exception $e) {
            // Clean up connection if exists
            if ($connectionName) {
                $this->connectionManager->closeConnection($connectionName);
            }
            
            return $this->serverErrorResponse(
                'Query execution failed',
                ['error' => $e->getMessage()]
            );
        }
    }

    /**
     * Compress response if client accepts gzip and response is large enough
     */
    private function maybeCompressResponse(Request $request, $response)
    {
        // Check if client accepts gzip
        $acceptEncoding = $request->header('Accept-Encoding', '');
        if (!str_contains($acceptEncoding, 'gzip')) {
            return $response;
        }

        // Get response content
        $content = $response->getContent();
        $contentLength = strlen($content);

        // Only compress if response is larger than 1KB (compression overhead not worth it for small responses)
        if ($contentLength < 1024) {
            return $response;
        }

        // Compress the content
        $compressed = gzencode($content, 6); // Compression level 6 (balance between speed and size)
        $compressedLength = strlen($compressed);

        // Only use compression if it actually reduces size significantly (at least 10%)
        if ($compressedLength >= $contentLength * 0.9) {
            return $response;
        }

        // Create compressed response
        $response->setContent($compressed);
        $response->header('Content-Encoding', 'gzip');
        $response->header('Content-Length', $compressedLength);
        $response->header('X-Original-Size', $contentLength);
        $response->header('X-Compressed-Size', $compressedLength);
        $response->header('X-Compression-Ratio', round(($contentLength - $compressedLength) / $contentLength * 100, 2) . '%');

        return $response;
    }
}
