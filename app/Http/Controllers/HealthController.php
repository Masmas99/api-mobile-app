<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use OpenApi\Attributes as OA;
use Throwable;

class HealthController extends Controller
{
    public function index(): View
    {
        return view('health', [
            'isHealthy' => $this->isDatabaseHealthy(),
            'appName' => config('app.name'),
            'environment' => config('app.env'),
            'laravelVersion' => app()->version(),
            'phpVersion' => PHP_VERSION,
            'checkedAt' => now()->toDateTimeString(),
        ]);
    }

    #[OA\Get(
        path: '/api/health',
        summary: 'Check API health status',
        tags: ['Health'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'API is healthy',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'status', type: 'string', example: 'ok'),
                        new OA\Property(property: 'message', type: 'string', example: 'API is healthy'),
                        new OA\Property(property: 'database', type: 'string', example: 'connected'),
                        new OA\Property(property: 'environment', type: 'string', example: 'local'),
                        new OA\Property(property: 'timestamp', type: 'string', format: 'date-time'),
                    ],
                ),
            ),
            new OA\Response(response: 503, description: 'API is unhealthy (database connection failed)'),
        ],
    )]
    public function api(): JsonResponse
    {
        $isHealthy = $this->isDatabaseHealthy();

        return response()->json([
            'status' => $isHealthy ? 'ok' : 'error',
            'message' => $isHealthy ? 'API is healthy' : 'Database connection failed',
            'database' => $isHealthy ? 'connected' : 'disconnected',
            'environment' => config('app.env'),
            'timestamp' => now()->toIso8601String(),
        ], $isHealthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }

    private function isDatabaseHealthy(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
