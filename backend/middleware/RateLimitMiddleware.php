<?php
declare(strict_types=1);

namespace Hey\Middleware;

use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Services\RateLimiter;

final class RateLimitMiddleware
{
    public function handle(Request $request): void
    {
        $limiter = new RateLimiter();
        if (!$limiter->checkApi($request->ip())) {
            Response::error('تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد تلاش کنید.', 429, [], 'RATE_LIMITED');
        }
    }
}
