<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Role',
    type: 'object',
    properties: [
        new OA\Property(property: 'name', type: 'string', example: 'superadmin'),
        new OA\Property(property: 'label', type: 'string', example: 'Superadmin'),
        new OA\Property(property: 'description', type: 'string', example: 'Akses penuh ke semua fitur.'),
        new OA\Property(
            property: 'permissions',
            type: 'array',
            items: new OA\Items(type: 'string', example: 'users.view'),
        ),
    ],
)]
class RoleController extends Controller
{
    #[OA\Get(
        path: '/api/roles',
        summary: 'List roles and their permissions (static config)',
        security: [['sanctum' => []]],
        tags: ['RBAC'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of roles',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/Role'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (roles.view permission required)'),
        ],
    )]
    public function index(): JsonResponse
    {
        $roles = collect(config('rbac.roles', []))
            ->map(fn (array $role, string $name): array => $this->formatRole($name, $role))
            ->values()
            ->all();

        return response()->json(['data' => $roles]);
    }

    #[OA\Get(
        path: '/api/roles/{role}',
        summary: 'Get a role with its permissions',
        security: [['sanctum' => []]],
        tags: ['RBAC'],
        parameters: [
            new OA\Parameter(name: 'role', in: 'path', required: true, schema: new OA\Schema(type: 'string', enum: ['superadmin', 'user'], example: 'superadmin')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Role detail',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Role'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (roles.view permission required)'),
            new OA\Response(response: 404, description: 'Role not found'),
        ],
    )]
    public function show(string $role): JsonResponse
    {
        $roles = config('rbac.roles', []);

        if (! array_key_exists($role, $roles)) {
            return response()->json([
                'message' => 'Role tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => $this->formatRole($role, $roles[$role]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $role
     * @return array<string, mixed>
     */
    private function formatRole(string $name, array $role): array
    {
        $permissions = $role['permissions'] ?? [];

        if (in_array('*', $permissions, true)) {
            $permissions = array_keys(config('rbac.permissions', []));
        }

        return [
            'name' => $name,
            'label' => $role['label'] ?? Str::headline($name),
            'description' => $role['description'] ?? '',
            'permissions' => array_values($permissions),
        ];
    }
}
