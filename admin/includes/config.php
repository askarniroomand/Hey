<?php
declare(strict_types=1);

/**
 * Admin panel config — connects to same backend env
 */
define('ADMIN_ROOT', dirname(__DIR__));
// هاست: public_html/hey  |  توسعه محلی: ../backend
$__hey = dirname(ADMIN_ROOT) . '/hey';
$__backend = dirname(ADMIN_ROOT) . '/backend';
define('BACKEND_ROOT', is_dir($__hey) ? $__hey : $__backend);

require_once BACKEND_ROOT . '/bootstrap.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

const ADMIN_BRAND = 'DevDasht';
const ADMIN_APP = 'Hey';
const ADMIN_TITLE = 'پنل مدیریت Hey | DevDasht';
