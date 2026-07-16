<?php
declare(strict_types=1);

/**
 * php scripts/set_admin_password.php 'NewStrongPass!'
 */
$pass = $argv[1] ?? null;
if (!$pass || strlen($pass) < 8) {
    fwrite(STDERR, "Usage: php set_admin_password.php 'password-min-8'\n");
    exit(1);
}

require dirname(__DIR__) . '/backend/bootstrap.php';

use Hey\Core\Database;
use Hey\Services\PasswordService;

$hash = (new PasswordService())->hash($pass);
Database::update('admin_users', ['password_hash' => $hash], 'username = :u', ['u' => 'admin']);
echo "Admin password updated.\n";
