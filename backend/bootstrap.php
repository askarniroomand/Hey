<?php
declare(strict_types=1);

/**
 * Hey Backend Bootstrap — DevDasht
 */

define('HEY_ROOT', __DIR__);
define('HEY_START', microtime(true));

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', HEY_ROOT . '/storage/logs/php-error.log');

// Autoload (PSR-4 lite)
spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'Hey\\Core\\' => HEY_ROOT . '/core/',
        'Hey\\Middleware\\' => HEY_ROOT . '/middleware/',
        'Hey\\Services\\' => HEY_ROOT . '/services/',
        'Hey\\Utils\\' => HEY_ROOT . '/utils/',
        'Hey\\Modules\\' => HEY_ROOT . '/modules/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($class, $len));
        $file = $baseDir . $relative . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
        // Module nested: Auth/AuthController
        $parts = explode('/', $relative);
        if (count($parts) >= 2) {
            $alt = $baseDir . $parts[0] . '/' . implode('/', array_slice($parts, 1)) . '.php';
            if (is_file($alt)) {
                require_once $alt;
                return;
            }
        }
    }
});

require_once HEY_ROOT . '/core/Helpers.php';
require_once HEY_ROOT . '/core/Env.php';

Hey\Core\Env::load(HEY_ROOT . '/config/.env');

date_default_timezone_set(Hey\Core\Env::get('APP_TIMEZONE', 'UTC'));

if (Hey\Core\Env::get('APP_DEBUG', 'false') === 'true') {
    ini_set('display_errors', '1');
}
