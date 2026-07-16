<?php
declare(strict_types=1);

namespace Hey\Middleware;

use Hey\Core\Request;

final class CorsMiddleware
{
    public function handle(Request $request): void
    {
        $origin = $request->header('origin') ?? '*';
        header('Access-Control-Allow-Origin: ' . ($origin ?: '*'));
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, X-App-Version, X-Platform, X-Device-Id, X-CSRF-Token, X-HTTP-Method-Override');
        header('Access-Control-Max-Age: 86400');
        header('Vary: Origin');

        if ($request->method() === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
