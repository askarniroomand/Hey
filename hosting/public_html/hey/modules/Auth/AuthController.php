<?php
declare(strict_types=1);

namespace Hey\Modules\Auth;

use Hey\Core\Database;
use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Core\Validator;
use Hey\Services\JwtService;
use Hey\Services\PasswordService;
use Hey\Services\RateLimiter;
use function Hey\Core\now_utc;
use function Hey\Core\uuid_v4;
use function Hey\Core\client_ip;
use function Hey\Core\user_agent;

final class AuthController
{
    public function register(Request $request): void
    {
        $limiter = new RateLimiter();
        if (!$limiter->checkAuth($request->ip())) {
            Response::error('تعداد تلاش‌ها زیاد است', 429, [], 'RATE_LIMITED');
        }

        $v = Validator::make($request->all())->validate([
            'full_name' => 'required|min:2|max:100',
            'mobile' => 'required|mobile',
            'password' => 'required|password|min:6',
            'age' => 'integer|min:1|max:120',
            'gender' => 'in:male,female,prefer_not',
            'city' => 'max:80',
        ]);
        $v->abortIfFailed();
        $data = $v->validated();

        $exists = Database::fetch('SELECT id FROM users WHERE mobile = ? AND deleted_at IS NULL', [$data['mobile']]);
        if ($exists) {
            Response::error('این شماره موبایل قبلاً ثبت شده است', 409, [], 'MOBILE_EXISTS');
        }

        $passwordService = new PasswordService();
        $uuid = uuid_v4();
        $userId = Database::insert('users', [
            'uuid' => $uuid,
            'mobile' => $data['mobile'],
            'password_hash' => $passwordService->hash((string) $data['password']),
            'full_name' => trim((string) $data['full_name']),
            'age' => isset($data['age']) ? (int) $data['age'] : null,
            'gender' => $data['gender'] ?? 'prefer_not',
            'city' => $data['city'] ?? null,
            'is_active' => 1,
            'is_verified' => 0,
            'onboarding_done' => 0,
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);

        Database::insert('user_settings', [
            'user_id' => $userId,
            'theme_mode' => 'system',
            'theme_color' => 'purple',
            'assistant_persona' => 'friendly',
            'calendar_type' => 'jalali',
        ]);

        // copy default system categories for user (optional soft-link via null user_id defaults)
        $this->logActivity($userId, 'register', 'auth', 'ثبت‌نام کاربر جدید');

        $tokens = $this->issueTokens($userId, $request);
        $user = $this->userPayload($userId);

        Response::success([
            'user' => $user,
            'tokens' => $tokens,
        ], 'ثبت‌نام با موفقیت انجام شد', 201);
    }

    public function login(Request $request): void
    {
        $limiter = new RateLimiter();
        if (!$limiter->checkAuth($request->ip())) {
            Response::error('تعداد تلاش‌ها زیاد است', 429, [], 'RATE_LIMITED');
        }

        $v = Validator::make($request->all())->validate([
            'mobile' => 'required|mobile',
            'password' => 'required',
        ]);
        $v->abortIfFailed();
        $data = $v->validated();

        $user = Database::fetch(
            'SELECT * FROM users WHERE mobile = ? AND deleted_at IS NULL',
            [$data['mobile']]
        );
        if (!$user) {
            Response::error('موبایل یا رمز عبور اشتباه است', 401, [], 'INVALID_CREDENTIALS');
        }

        $passwordService = new PasswordService();
        if (!$passwordService->verify((string) $data['password'], $user['password_hash'])) {
            Response::error('موبایل یا رمز عبور اشتباه است', 401, [], 'INVALID_CREDENTIALS');
        }
        if (!(int) $user['is_active']) {
            Response::error('حساب کاربری غیرفعال است', 403, [], 'USER_INACTIVE');
        }

        Database::update('users', ['last_seen_at' => now_utc()], 'id = :id', ['id' => (int) $user['id']]);

        // device / FCM optional
        $deviceId = (string) ($request->input('device_id') ?? $request->header('x-device-id') ?? '');
        $fcm = (string) ($request->input('fcm_token') ?? '');
        if ($deviceId !== '') {
            $this->upsertDevice((int) $user['id'], $deviceId, $fcm, $request);
        }

        $tokens = $this->issueTokens((int) $user['id'], $request);
        $this->logActivity((int) $user['id'], 'login', 'auth', 'ورود موفق');

        Response::success([
            'user' => $this->userPayload((int) $user['id']),
            'tokens' => $tokens,
        ], 'ورود موفق');
    }

    public function refresh(Request $request): void
    {
        $refresh = (string) ($request->input('refresh_token') ?? '');
        if ($refresh === '') {
            Response::error('رفرش توکن الزامی است', 422);
        }

        $jwt = new JwtService();
        $payload = $jwt->decode($refresh);
        if (!$payload || ($payload['token_use'] ?? '') !== 'refresh') {
            Response::error('رفرش توکن نامعتبر است', 401, [], 'INVALID_TOKEN');
        }

        $hash = hash('sha256', $refresh);
        $session = Database::fetch(
            'SELECT * FROM user_sessions WHERE refresh_token_hash = ? AND revoked_at IS NULL',
            [$hash]
        );
        if (!$session || strtotime($session['expires_at']) < time()) {
            Response::error('نشست منقضی شده است', 401, [], 'SESSION_EXPIRED');
        }

        // rotate
        Database::update('user_sessions', [
            'revoked_at' => now_utc(),
        ], 'id = :id', ['id' => (int) $session['id']]);

        $userId = (int) $session['user_id'];
        $tokens = $this->issueTokens($userId, $request);
        Response::success(['tokens' => $tokens], 'توکن تمدید شد');
    }

    public function logout(Request $request): void
    {
        $refresh = (string) ($request->input('refresh_token') ?? '');
        if ($refresh !== '') {
            $hash = hash('sha256', $refresh);
            Database::update('user_sessions', [
                'revoked_at' => now_utc(),
            ], 'refresh_token_hash = :h', ['h' => $hash]);
        }
        Response::success(null, 'خروج انجام شد');
    }

    public function me(Request $request): void
    {
        $userId = (int) $request->userId();
        Response::success($this->userPayload($userId));
    }

    private function issueTokens(int $userId, Request $request): array
    {
        $jwt = new JwtService();
        $access = $jwt->issueAccessToken($userId, 'user');
        $refresh = $jwt->issueRefreshToken($userId, 'user');
        // نشست دائمی: ۱۰ سال (۰ در env = دائمی)
        $ttl = (int) \Hey\Core\Env::int('JWT_REFRESH_TTL', \Hey\Services\JwtService::PERMANENT_TTL);
        if ($ttl <= 0) {
            $ttl = \Hey\Services\JwtService::PERMANENT_TTL;
        }
        $accessTtl = (int) \Hey\Core\Env::int('JWT_ACCESS_TTL', \Hey\Services\JwtService::PERMANENT_TTL);
        if ($accessTtl <= 0) {
            $accessTtl = \Hey\Services\JwtService::PERMANENT_TTL;
        }

        Database::insert('user_sessions', [
            'user_id' => $userId,
            'refresh_token_hash' => hash('sha256', $refresh),
            'device_id' => $request->header('x-device-id'),
            'ip_address' => client_ip(),
            'user_agent' => user_agent(),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + $ttl),
            'created_at' => now_utc(),
        ]);

        return [
            'access_token' => $access,
            'refresh_token' => $refresh,
            'token_type' => 'Bearer',
            'expires_in' => $accessTtl,
        ];
    }

    private function userPayload(int $userId): array
    {
        $user = Database::fetch(
            'SELECT id, uuid, mobile, full_name, age, gender, city, avatar, onboarding_done, is_verified, created_at
             FROM users WHERE id = ?',
            [$userId]
        );
        $settings = Database::fetch('SELECT * FROM user_settings WHERE user_id = ?', [$userId]);
        unset($settings['user_id']);
        return [
            'id' => (int) $user['id'],
            'uuid' => $user['uuid'],
            'mobile' => $user['mobile'],
            'full_name' => $user['full_name'],
            'age' => $user['age'] !== null ? (int) $user['age'] : null,
            'gender' => $user['gender'],
            'city' => $user['city'],
            'avatar' => $user['avatar'],
            'onboarding_done' => (bool) $user['onboarding_done'],
            'is_verified' => (bool) $user['is_verified'],
            'settings' => $settings,
            'created_at' => $user['created_at'],
        ];
    }

    private function upsertDevice(int $userId, string $deviceId, string $fcm, Request $request): void
    {
        $existing = Database::fetch(
            'SELECT id FROM user_devices WHERE user_id = ? AND device_id = ?',
            [$userId, $deviceId]
        );
        $payload = [
            'fcm_token' => $fcm !== '' ? $fcm : null,
            'platform' => 'android',
            'os_version' => $request->input('os_version'),
            'app_version' => $request->header('x-app-version') ?? $request->input('app_version'),
            'model' => $request->input('device_model'),
            'is_active' => 1,
            'last_seen_at' => now_utc(),
            'updated_at' => now_utc(),
        ];
        if ($existing) {
            Database::update('user_devices', $payload, 'id = :id', ['id' => (int) $existing['id']]);
        } else {
            Database::insert('user_devices', array_merge($payload, [
                'user_id' => $userId,
                'device_id' => $deviceId,
                'created_at' => now_utc(),
            ]));
        }
    }

    private function logActivity(int $userId, string $action, string $module, string $desc): void
    {
        Database::insert('activity_logs', [
            'actor_type' => 'user',
            'actor_id' => $userId,
            'action' => $action,
            'module' => $module,
            'description' => $desc,
            'ip_address' => client_ip(),
            'user_agent' => user_agent(),
            'created_at' => now_utc(),
        ]);
    }
}
