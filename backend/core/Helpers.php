<?php
declare(strict_types=1);

namespace Hey\Core;

function uuid_v4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function now_utc(): string
{
    return gmdate('Y-m-d H:i:s');
}

function json_response(mixed $data, int $status = 200): void
{
    Response::json($data, $status);
}

function abort_json(int $status, string $message, array $errors = []): never
{
    Response::error($message, $status, $errors);
}

function client_ip(): string
{
    $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = explode(',', (string) $_SERVER[$key])[0];
            return trim($ip);
        }
    }
    return '0.0.0.0';
}

function user_agent(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

function storage_path(string $sub = ''): string
{
    $base = Env::get('STORAGE_PATH') ?: (HEY_ROOT . '/storage');
    return rtrim($base, '/') . ($sub !== '' ? '/' . ltrim($sub, '/') : '');
}

function config_path(string $file): string
{
    return HEY_ROOT . '/config/' . ltrim($file, '/');
}

function mask_mobile(string $mobile): string
{
    if (strlen($mobile) < 7) {
        return '***';
    }
    return substr($mobile, 0, 4) . '***' . substr($mobile, -3);
}

function sanitize_string(?string $value, int $max = 500): string
{
    $value = trim((string) $value);
    $value = strip_tags($value);
    if (mb_strlen($value) > $max) {
        $value = mb_substr($value, 0, $max);
    }
    return $value;
}
