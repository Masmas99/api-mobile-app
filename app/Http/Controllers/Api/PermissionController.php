<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class PermissionController extends Controller
{
    #[OA\Get(
        path: '/api/permissions',
        summary: 'List all available permissions (static config)',
        security: [['sanctum' => []]],
        tags: ['RBAC'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of permissions',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'name', type: 'string', example: 'users.view'),
                                    new OA\Property(property: 'description', type: 'string', example: 'Lihat daftar dan detail user'),
                                ],
                            ),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (permissions.view permission required)'),
        ],
    )]
    public function index(): JsonResponse
    {
        $permissions = collect(config('rbac.permissions', []))
            ->map(fn (string $description, string $name): array => [
                'name' => $name,
                'description' => $description,
            ])
            ->values()
            ->all();

        return response()->json(['data' => $permissions]);
    }
}
