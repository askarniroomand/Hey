<?php
declare(strict_types=1);

/**
 * Minimal test bootstrap without full HTTP stack.
 */
define('HEY_ROOT', dirname(__DIR__));
define('HEY_START', microtime(true));
define('HEY_TESTING', true);

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'Hey\\Core\\' => HEY_ROOT . '/core/',
        'Hey\\Middleware\\' => HEY_ROOT . '/middleware/',
        'Hey\\Services\\' => HEY_ROOT . '/services/',
        'Hey\\Utils\\' => HEY_ROOT . '/utils/',
        'Hey\\Modules\\' => HEY_ROOT . '/modules/',
        'Hey\\Tests\\' => HEY_ROOT . '/tests/',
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

// Use .env if present; tests that need DB should skip when unavailable
if (is_file(HEY_ROOT . '/config/.env')) {
    Hey\Core\Env::load(HEY_ROOT . '/config/.env');
}
