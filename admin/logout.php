<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';

use Hey\Core\Database;
use function Hey\Core\now_utc;

if (!empty($_SESSION['admin_token'])) {
    Database::update('admin_sessions', [
        // expire immediately
    ], 'session_token = :t', ['t' => $_SESSION['admin_token']]);
    Database::query('UPDATE admin_sessions SET expires_at = UTC_TIMESTAMP() WHERE session_token = ?', [$_SESSION['admin_token']]);
}
session_destroy();
header('Location: login.php');
exit;
