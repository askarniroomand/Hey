<?php
declare(strict_types=1);

namespace Hey\Services;

use Hey\Core\Database;
use Hey\Core\Env;

final class RateLimiter
{
    public function hit(string $key, int $max, int $windowSeconds = 60): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $row = Database::fetch('SELECT * FROM rate_limits WHERE rate_key = ?', [$key]);

        if (!$row) {
            Database::insert('rate_limits', [
                'rate_key' => $key,
                'hits' => 1,
                'window_start' => $now,
                'expires_at' => gmdate('Y-m-d H:i:s', time() + $windowSeconds),
            ]);
            return true;
        }

        if (strtotime($row['expires_at']) < time()) {
            Database::update('rate_limits', [
                'hits' => 1,
                'window_start' => $now,
                'expires_at' => gmdate('Y-m-d H:i:s', time() + $windowSeconds),
            ], 'rate_key = :rate_key', ['rate_key' => $key]);
            return true;
        }

        if ((int) $row['hits'] >= $max) {
            return false;
        }

        Database::query('UPDATE rate_limits SET hits = hits + 1 WHERE rate_key = ?', [$key]);
        return true;
    }

    public function checkApi(string $ip): bool
    {
        return $this->hit('api:' . $ip, Env::int('RATE_LIMIT_API', 120), 60);
    }

    public function checkAuth(string $ip): bool
    {
        return $this->hit('auth:' . $ip, Env::int('RATE_LIMIT_AUTH', 10), 60);
    }

    public function checkAi(int $userId): bool
    {
        return $this->hit('ai:' . $userId, Env::int('RATE_LIMIT_AI', 20), 60);
    }
}
