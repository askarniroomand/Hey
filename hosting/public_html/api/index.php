<?php
declare(strict_types=1);

/**
 * Hey API Front Controller
 * URL base: https://lms.askarniroomand.ir/api/
 */

// App root = public_html/hey
require_once dirname(__DIR__) . '/hey/bootstrap.php';

use Hey\Core\Request;
use Hey\Core\Router;
use Hey\Core\Response;
use Hey\Middleware\CorsMiddleware;

try {
    $request = new Request();
    (new CorsMiddleware())->handle($request);

    $router = new Router();
    require dirname(__DIR__) . '/hey/routes/api.php';

    $router->dispatch($request);
} catch (Throwable $e) {
    error_log('[Hey] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $debug = \Hey\Core\Env::bool('APP_DEBUG', false);
    Response::error(
        $debug ? $e->getMessage() : 'خطای داخلی سرور',
        500,
        $debug ? ['trace' => $e->getTraceAsString()] : [],
        'INTERNAL_ERROR'
    );
}
