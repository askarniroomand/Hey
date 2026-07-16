<?php
declare(strict_types=1);

use Hey\Core\Database;

Database::query('DELETE FROM user_sessions WHERE expires_at < UTC_TIMESTAMP() OR revoked_at IS NOT NULL');
Database::query('DELETE FROM admin_sessions WHERE expires_at < UTC_TIMESTAMP()');
Database::query('DELETE FROM rate_limits WHERE expires_at < UTC_TIMESTAMP()');
Database::query('DELETE FROM health_checks WHERE checked_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)');
Database::query('DELETE FROM activity_logs WHERE created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 DAY)');

// rotate old log files
$logDir = dirname(__DIR__) . '/storage/logs';
foreach (glob($logDir . '/*.log') ?: [] as $file) {
    if (filemtime($file) < time() - 30 * 86400) {
        @unlink($file);
    }
}
