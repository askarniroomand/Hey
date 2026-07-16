<?php
declare(strict_types=1);

use Hey\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'Hey'),
    'brand' => 'DevDasht',
    'assistant' => 'دشتی',
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => Env::get('APP_URL', ''),
    'timezone' => Env::get('APP_TIMEZONE', 'UTC'),
    'version' => '1.0.0',
];
