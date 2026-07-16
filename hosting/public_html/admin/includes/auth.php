<?php
declare(strict_types=1);

use Hey\Core\Database;

function admin_require_login(): void
{
    if (empty($_SESSION['admin_id']) || empty($_SESSION['admin_token'])) {
        header('Location: login.php');
        exit;
    }
    $row = Database::fetch(
        'SELECT s.*, a.is_active, a.full_name, a.username, a.role_id, r.slug AS role_slug, r.name AS role_name
         FROM admin_sessions s
         JOIN admin_users a ON a.id = s.admin_id
         JOIN roles r ON r.id = a.role_id
         WHERE s.session_token = ? AND s.admin_id = ? AND s.expires_at > UTC_TIMESTAMP()',
        [$_SESSION['admin_token'], $_SESSION['admin_id']]
    );
    if (!$row || !(int) $row['is_active']) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
    $GLOBALS['admin'] = $row;
}

function admin_csrf(): string
{
    return $_SESSION['csrf_token'] ?? '';
}

function admin_verify_csrf(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function admin_user(): array
{
    return $GLOBALS['admin'] ?? [];
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
