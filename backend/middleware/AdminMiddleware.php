<?php
declare(strict_types=1);

namespace Hey\Middleware;

use Hey\Core\Request;
use Hey\Core\Response;

final class AdminMiddleware
{
    public function handle(Request $request): void
    {
        // Must run after AuthMiddleware
        if ($request->getAttribute('auth_type') !== 'admin' && !$request->adminId()) {
            // Allow if admin_id set via admin session bridge
            Response::error('دسترسی فقط برای مدیر', 403, [], 'FORBIDDEN');
        }
    }
}
