<?php
declare(strict_types=1);

namespace Hey\Modules\Health;

use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Services\HealthService;

final class HealthController
{
    public function ping(Request $request): void
    {
        Response::success([
            'status' => 'ok',
            'service' => 'Hey API',
            'brand' => 'DevDasht',
        ], 'سلام! API فعال است 🌟');
    }

    public function detailed(Request $request): void
    {
        $service = new HealthService();
        // skip live one-api on public health to save cost — only db+server
        Response::success([
            'api' => $service->api(),
            'database' => $service->database(),
            'server' => $service->server(),
        ]);
    }
}
