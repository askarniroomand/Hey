<?php
declare(strict_types=1);

/**
 * Master cron runner — call every minute from shared hosting:
 * * * * * * php /path/to/backend/cron/runner.php
 */

require_once dirname(__DIR__) . '/bootstrap.php';

$lockFile = dirname(__DIR__) . '/storage/cache/cron.lock';
$fp = fopen($lockFile, 'c+');
if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) {
    exit(0);
}

$minute = (int) gmdate('i');
$hour = (int) gmdate('G');

require __DIR__ . '/push_scheduled.php';
require __DIR__ . '/realert_hint.php';

if ($minute % 5 === 0) {
    require __DIR__ . '/health.php';
}

if ($hour === 2 && $minute === 0) {
    require __DIR__ . '/cleanup.php';
    require __DIR__ . '/backup.php';
}

if ($hour === 6 && $minute === 0) {
    require __DIR__ . '/ai_digest.php';
}

flock($fp, LOCK_UN);
fclose($fp);
