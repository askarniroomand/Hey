<?php
declare(strict_types=1);

namespace Hey\Modules\Admin;

use Hey\Core\Database;
use Hey\Core\Env;
use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Core\Validator;
use Hey\Services\JwtService;
use Hey\Services\PasswordService;
use Hey\Services\RateLimiter;
use function Hey\Core\now_utc;
use function Hey\Core\client_ip;
use function Hey\Core\user_agent;

final class AdminAuthController
{
    public function login(Request $request): void
    {
        $limiter = new RateLimiter();
        if (!$limiter->checkAuth($request->ip())) {
            Response::error('تعداد تلاش زیاد است', 429);
        }

        $v = Validator::make($request->all())->validate([
            'username' => 'required|min:3|max:50',
            'password' => 'required',
        ]);
        $v->abortIfFailed();

        $admin = Database::fetch(
            'SELECT a.*, r.slug AS role_slug, r.name AS role_name
             FROM admin_users a JOIN roles r ON r.id = a.role_id
             WHERE a.username = ?',
            [$request->input('username')]
        );
        if (!$admin || !(int) $admin['is_active']) {
            Response::error('نام کاربری یا رمز اشتباه است', 401);
        }

        $ps = new PasswordService();
        if (!$ps->verify((string) $request->input('password'), $admin['password_hash'])) {
            Response::error('نام کاربری یا رمز اشتباه است', 401);
        }

        Database::update('admin_users', [
            'last_login_at' => now_utc(),
            'last_login_ip' => client_ip(),
        ], 'id = :id', ['id' => (int) $admin['id']]);

        $jwt = new JwtService();
        $access = $jwt->issueAccessToken((int) $admin['id'], 'admin', ['role' => $admin['role_slug']]);

        $sessionToken = bin2hex(random_bytes(32));
        $csrf = bin2hex(random_bytes(32));
        $ttl = Env::int('ADMIN_SESSION_TTL', 28800);
        Database::insert('admin_sessions', [
            'admin_id' => (int) $admin['id'],
            'session_token' => $sessionToken,
            'csrf_token' => $csrf,
            'ip_address' => client_ip(),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + $ttl),
            'created_at' => now_utc(),
        ]);

        Database::insert('activity_logs', [
            'actor_type' => 'admin',
            'actor_id' => (int) $admin['id'],
            'action' => 'admin_login',
            'module' => 'admin',
            'description' => 'ورود مدیر',
            'ip_address' => client_ip(),
            'user_agent' => user_agent(),
            'created_at' => now_utc(),
        ]);

        Response::success([
            'admin' => [
                'id' => (int) $admin['id'],
                'username' => $admin['username'],
                'full_name' => $admin['full_name'],
                'role' => $admin['role_slug'],
                'role_name' => $admin['role_name'],
            ],
            'tokens' => [
                'access_token' => $access,
                'token_type' => 'Bearer',
                'expires_in' => Env::int('JWT_ACCESS_TTL', 604800),
            ],
            'session_token' => $sessionToken,
            'csrf_token' => $csrf,
        ], 'ورود مدیر موفق');
    }
}
