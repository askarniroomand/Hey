<?php
declare(strict_types=1);

namespace Hey\Middleware;

use Hey\Core\Database;
use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Services\JwtService;
use function Hey\Core\now_utc;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        $token = $request->bearerToken();
        if (!$token) {
            Response::error('احراز هویت لازم است', 401, [], 'UNAUTHORIZED');
        }

        $jwt = new JwtService();
        $payload = $jwt->decode($token);
        if (!$payload || ($payload['token_use'] ?? '') !== 'access') {
            Response::error('توکن نامعتبر یا منقضی شده است', 401, [], 'INVALID_TOKEN');
        }

        $userId = (int) ($payload['sub'] ?? 0);
        $type = $payload['type'] ?? 'user';

        if ($type === 'admin') {
            $admin = Database::fetch('SELECT id, is_active FROM admin_users WHERE id = ?', [$userId]);
            if (!$admin || !(int) $admin['is_active']) {
                Response::error('دسترسی مدیر نامعتبر است', 401, [], 'UNAUTHORIZED');
            }
            $request->setAttribute('admin_id', $userId);
            $request->setAttribute('auth_type', 'admin');
            return;
        }

        $user = Database::fetch(
            'SELECT id, is_active, deleted_at FROM users WHERE id = ?',
            [$userId]
        );
        if (!$user || !(int) $user['is_active'] || $user['deleted_at'] !== null) {
            Response::error('کاربر یافت نشد یا غیرفعال است', 401, [], 'UNAUTHORIZED');
        }

        Database::update('users', ['last_seen_at' => now_utc()], 'id = :id', ['id' => $userId]);
        $request->setAttribute('user_id', $userId);
        $request->setAttribute('auth_type', 'user');
    }
}
