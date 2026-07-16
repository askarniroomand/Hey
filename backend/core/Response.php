<?php
declare(strict_types=1);

namespace Hey\Core;

final class Response
{
    public static function json(mixed $data, int $status = 200, array $headers = []): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Powered-By: DevDasht-Hey');
        header('X-Content-Type-Options: nosniff');
        foreach ($headers as $k => $v) {
            header("{$k}: {$v}");
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(mixed $data = null, string $message = 'موفق', int $status = 200): never
    {
        self::json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => [
                'timestamp' => now_utc(),
                'version' => 'v1',
            ],
        ], $status);
    }

    public static function error(string $message, int $status = 400, array $errors = [], ?string $code = null): never
    {
        self::json([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => $errors ?: null,
            'meta' => [
                'timestamp' => now_utc(),
                'version' => 'v1',
            ],
        ], $status);
    }

    public static function paginated(array $items, int $page, int $perPage, int $total, string $message = 'موفق'): never
    {
        self::json([
            'success' => true,
            'message' => $message,
            'data' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => (int) ceil(max(1, $total) / max(1, $perPage)),
            ],
            'meta' => [
                'timestamp' => now_utc(),
                'version' => 'v1',
            ],
        ]);
    }
}
