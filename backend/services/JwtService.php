<?php
declare(strict_types=1);

namespace Hey\Services;

use Hey\Core\Env;

/**
 * Pure PHP JWT (HS256) — no Composer dependency required.
 *
 * نشست اپ کاربر دائمی است: توکن access/refresh عملاً منقضی نمی‌شود
 * (پیش‌فرض ۱۰ سال). فقط با logout عمدی یا غیرفعال‌سازی حساب قطع می‌شود.
 */
final class JwtService
{
    /** ۱۰ سال — نشست دائمی برای اپ یادآور */
    public const PERMANENT_TTL = 315360000;

    public function issueAccessToken(int $userId, string $type = 'user', array $extra = []): string
    {
        $ttl = $this->resolveTtl('JWT_ACCESS_TTL');
        $now = time();
        $payload = array_merge([
            'iss' => Env::get('JWT_ISSUER', 'devdasht-hey'),
            'iat' => $now,
            'exp' => $now + $ttl,
            'sub' => (string) $userId,
            'type' => $type,
            'token_use' => 'access',
        ], $extra);

        return $this->encode($payload);
    }

    public function issueRefreshToken(int $userId, string $type = 'user'): string
    {
        $ttl = $this->resolveTtl('JWT_REFRESH_TTL');
        $now = time();
        return $this->encode([
            'iss' => Env::get('JWT_ISSUER', 'devdasht-hey'),
            'iat' => $now,
            'exp' => $now + $ttl,
            'sub' => (string) $userId,
            'type' => $type,
            'token_use' => 'refresh',
            'jti' => bin2hex(random_bytes(16)),
        ]);
    }

    public function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$h64, $p64, $s64] = $parts;
        $sig = $this->b64urlDecode($s64);
        if ($sig === null || !hash_equals($this->sign($h64 . '.' . $p64), $sig)) {
            return null;
        }

        $payload = json_decode($this->b64urlDecode($p64) ?: '', true);
        if (!is_array($payload)) {
            return null;
        }
        // اگر exp نبود → دائمی؛ اگر داشت فقط در صورت واقعاً گذشته رد کن
        if (isset($payload['exp']) && (int) $payload['exp'] > 0 && (int) $payload['exp'] < time()) {
            return null;
        }
        return $payload;
    }

    /** 0 یا منفی در env = دائمی (۱۰ سال) */
    private function resolveTtl(string $key): int
    {
        $ttl = Env::int($key, self::PERMANENT_TTL);
        if ($ttl <= 0) {
            return self::PERMANENT_TTL;
        }
        return $ttl;
    }

    private function encode(array $payload): string
    {
        $header = ['typ' => 'JWT', 'alg' => 'HS256'];
        $h = $this->b64urlEncode(json_encode($header, JSON_UNESCAPED_UNICODE));
        $p = $this->b64urlEncode(json_encode($payload, JSON_UNESCAPED_UNICODE));
        $s = $this->b64urlEncode($this->sign($h . '.' . $p));
        return $h . '.' . $p . '.' . $s;
    }

    private function sign(string $data): string
    {
        $secret = Env::get('JWT_SECRET', 'change-me');
        return hash_hmac('sha256', $data, $secret, true);
    }

    private function b64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function b64urlDecode(string $data): ?string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? null : $decoded;
    }
}
