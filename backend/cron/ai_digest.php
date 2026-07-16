<?php
declare(strict_types=1);

/**
 * Placeholder daily AI digest job — can precompute digests for active users.
 * Disabled heavy processing by default on shared hosting.
 */
use Hey\Core\Database;

// Mark active users count for metrics only
$active = Database::fetch(
    'SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL AND last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)'
);
error_log('[Hey cron] active users 7d: ' . ($active['c'] ?? 0));
