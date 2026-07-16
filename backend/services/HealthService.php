<?php
declare(strict_types=1);

namespace Hey\Services;

use Hey\Core\Database;
use Hey\Core\Env;

final class HealthService
{
    public function checkAll(): array
    {
        return [
            'api' => $this->api(),
            'database' => $this->database(),
            'server' => $this->server(),
            'one_api' => (new OneApiService())->health(),
        ];
    }

    public function api(): array
    {
        return [
            'service' => 'api',
            'status' => 'up',
            'latency_ms' => 0,
            'message' => 'API فعال است',
            'version' => 'v1',
        ];
    }

    public function database(): array
    {
        $start = microtime(true);
        try {
            Database::fetch('SELECT 1 AS ok');
            $ms = (int) ((microtime(true) - $start) * 1000);
            return ['service' => 'database', 'status' => 'up', 'latency_ms' => $ms, 'message' => 'دیتابیس سالم است'];
        } catch (\Throwable $e) {
            return ['service' => 'database', 'status' => 'down', 'latency_ms' => null, 'message' => 'خطای دیتابیس'];
        }
    }

    public function server(): array
    {
        $free = @disk_free_space(HEY_ROOT);
        $total = @disk_total_space(HEY_ROOT);
        $usedPct = ($free && $total) ? round((1 - $free / $total) * 100, 1) : null;
        $status = 'up';
        if ($usedPct !== null && $usedPct > 90) {
            $status = 'degraded';
        }
        return [
            'service' => 'server',
            'status' => $status,
            'message' => 'سرور',
            'meta' => [
                'php' => PHP_VERSION,
                'disk_used_percent' => $usedPct,
                'memory_limit' => ini_get('memory_limit'),
                'env' => Env::get('APP_ENV', 'production'),
            ],
        ];
    }

    public function persist(array $checks): void
    {
        foreach ($checks as $c) {
            if (!is_array($c) || !isset($c['service'])) {
                continue;
            }
            Database::insert('health_checks', [
                'service' => $c['service'],
                'status' => $c['status'] ?? 'down',
                'latency_ms' => $c['latency_ms'] ?? null,
                'message' => $c['message'] ?? null,
                'meta' => isset($c['meta']) ? json_encode($c['meta'], JSON_UNESCAPED_UNICODE) : null,
                'checked_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }
    }
}
