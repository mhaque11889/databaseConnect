<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DynamicConnectionManager;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Exception;

class ConnectionController extends Controller
{
    use ApiResponseTrait;

    protected DynamicConnectionManager $connectionManager;

    public function __construct(DynamicConnectionManager $connectionManager)
    {
        $this->connectionManager = $connectionManager;
    }

    /**
     * Test database connection
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function test(Request $request)
    {
        try {
            $credentials = $request->validate([
                'database_type' => 'required|string|in:mysql,sqlsrv,oracle',
                'hostname' => 'required|string',
                'port' => 'nullable|integer|min:1|max:65535',
                'username' => 'required|string',
                'password' => 'required|string',
                'database' => 'required|string',
                'service_name' => 'nullable|string', // For Oracle
            ]);

            $result = $this->connectionManager->testConnection($credentials);

            if ($result['success']) {
                return $this->successResponse($result['details'], $result['message']);
            } else {
                return $this->errorResponse($result['message'], 400, $result['details']);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationErrorResponse($e->errors());
        } catch (Exception $e) {
            return $this->serverErrorResponse('Connection test failed', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Validate connection credentials without actually connecting
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function validate(Request $request)
    {
        try {
            $credentials = $request->validate([
                'database_type' => 'required|string|in:mysql,sqlsrv,oracle',
                'hostname' => 'required|string',
                'port' => 'nullable|integer|min:1|max:65535',
                'username' => 'required|string',
                'password' => 'required|string',
                'database' => 'required|string',
                'service_name' => 'nullable|string',
            ]);

            return $this->successResponse(
                ['credentials' => 'Valid'],
                'Credentials validation passed'
            );

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationErrorResponse($e->errors());
        } catch (Exception $e) {
            return $this->serverErrorResponse('Validation failed', [
                'error' => $e->getMessage()
            ]);
        }
    }
}
