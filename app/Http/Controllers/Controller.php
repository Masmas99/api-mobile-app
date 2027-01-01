<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'Khusus API',
    version: '1.0.0',
    description: 'API documentation for Khusus API.',
)]
#[OA\Server(
    url: 'http://localhost:8000',
    description: 'Local development server',
)]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum',
    description: 'Enter a Sanctum personal access token.',
)]
abstract class Controller
{
    //
}
