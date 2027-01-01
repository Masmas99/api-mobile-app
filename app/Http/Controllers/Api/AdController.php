<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdRequest;
use App\Http\Requests\UpdateAdRequest;
use App\Http\Resources\AdResource;
use App\Models\Ad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;

class AdController extends Controller
{
    #[OA\Get(
        path: '/api/ads/active',
        summary: 'List active ads for the mobile app carousel',
        tags: ['Ads'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Active ads ordered by id',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/Ad'),
                        ),
                    ],
                ),
            ),
        ],
    )]
    public function active(): AnonymousResourceCollection
    {
        $ads = Ad::query()->active()->ordered()->get();

        return AdResource::collection($ads);
    }

    #[OA\Get(
        path: '/api/ads',
        summary: 'List ads (admin)',
        security: [['sanctum' => []]],
        tags: ['Ads'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: 'Promo')),
            new OA\Parameter(name: 'is_active', in: 'query', required: false, schema: new OA\Schema(type: 'boolean', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated list of ads',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/Ad'),
                        ),
                        new OA\Property(
                            property: 'links',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'first', type: 'string', nullable: true),
                                new OA\Property(property: 'last', type: 'string', nullable: true),
                                new OA\Property(property: 'prev', type: 'string', nullable: true),
                                new OA\Property(property: 'next', type: 'string', nullable: true),
                            ],
                        ),
                        new OA\Property(
                            property: 'meta',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'current_page', type: 'integer', example: 1),
                                new OA\Property(property: 'per_page', type: 'integer', example: 15),
                                new OA\Property(property: 'total', type: 'integer', example: 4),
                                new OA\Property(property: 'last_page', type: 'integer', example: 1),
                            ],
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (ads.view permission required)'),
        ],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $request->string('search')->trim()->toString();

        $ads = Ad::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('summary', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('is_active'), function (Builder $query) use ($request): void {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        return AdResource::collection($ads);
    }

    #[OA\Post(
        path: '/api/ads',
        summary: 'Create an ad (upload image)',
        security: [['sanctum' => []]],
        tags: ['Ads'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['category', 'title', 'summary', 'image'],
                    properties: [
                        new OA\Property(property: 'category', type: 'string', maxLength: 100, example: 'Promo'),
                        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Diskon Spesial Akhir Tahun'),
                        new OA\Property(property: 'summary', type: 'string', maxLength: 500, example: 'Nikmati diskon hingga 50% untuk semua layanan.'),
                        new OA\Property(property: 'image', type: 'string', format: 'binary', description: 'File gambar (jpg, jpeg, png, webp), maksimal 2 MB'),
                        new OA\Property(property: 'link', type: 'string', format: 'uri', maxLength: 2048, nullable: true, example: 'https://example.com/promo'),
                        new OA\Property(property: 'is_active', type: 'boolean', default: true, example: true),
                    ],
                ),
            ),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Ad created',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Ad'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (ads.create permission required)'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function store(StoreAdRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['image'] = $request->file('image')->store('ads', 'public');
        $data['is_active'] ??= true;

        $ad = Ad::query()->create($data);

        return (new AdResource($ad))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/api/ads/{ad}',
        summary: 'Get an ad',
        security: [['sanctum' => []]],
        tags: ['Ads'],
        parameters: [
            new OA\Parameter(name: 'ad', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Ad detail',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Ad'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (ads.view permission required)'),
            new OA\Response(response: 404, description: 'Ad not found'),
        ],
    )]
    public function show(Ad $ad): AdResource
    {
        return new AdResource($ad);
    }

    #[OA\Post(
        path: '/api/ads/{ad}',
        summary: 'Update an ad (use _method=PATCH/PUT for multipart)',
        security: [['sanctum' => []]],
        tags: ['Ads'],
        parameters: [
            new OA\Parameter(name: 'ad', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    properties: [
                        new OA\Property(property: '_method', type: 'string', example: 'PATCH'),
                        new OA\Property(property: 'category', type: 'string', maxLength: 100, example: 'Promo'),
                        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Diskon Spesial Akhir Tahun'),
                        new OA\Property(property: 'summary', type: 'string', maxLength: 500, example: 'Nikmati diskon hingga 50% untuk semua layanan.'),
                        new OA\Property(property: 'image', type: 'string', format: 'binary', description: 'File gambar pengganti (opsional, jpg/jpeg/png/webp, maks 2 MB)'),
                        new OA\Property(property: 'link', type: 'string', format: 'uri', maxLength: 2048, nullable: true, example: 'https://example.com/promo'),
                        new OA\Property(property: 'is_active', type: 'boolean', example: true),
                    ],
                ),
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Ad updated',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Ad'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (ads.update permission required)'),
            new OA\Response(response: 404, description: 'Ad not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    #[OA\Patch(
        path: '/api/ads/{ad}',
        summary: 'Partially update an ad (JSON)',
        security: [['sanctum' => []]],
        tags: ['Ads'],
        parameters: [
            new OA\Parameter(name: 'ad', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Ad updated'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (ads.update permission required)'),
            new OA\Response(response: 404, description: 'Ad not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function update(UpdateAdRequest $request, Ad $ad): AdResource
    {
        $data = $request->validated();
        $previousImage = null;

        if ($request->hasFile('image')) {
            $previousImage = $ad->image;
            $data['image'] = $request->file('image')->store('ads', 'public');
        }

        $ad->update($data);

        if ($previousImage !== null && $previousImage !== $ad->image) {
            Storage::disk('public')->delete($previousImage);
        }

        return new AdResource($ad->refresh());
    }

    #[OA\Delete(
        path: '/api/ads/{ad}',
        summary: 'Delete an ad',
        security: [['sanctum' => []]],
        tags: ['Ads'],
        parameters: [
            new OA\Parameter(name: 'ad', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Ad deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden (ads.delete permission required)'),
            new OA\Response(response: 404, description: 'Ad not found'),
        ],
    )]
    public function destroy(Ad $ad): Response
    {
        $image = $ad->image;

        $ad->delete();

        Storage::disk('public')->delete($image);

        return response()->noContent();
    }
}
