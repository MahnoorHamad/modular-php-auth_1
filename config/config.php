<?php
// config/config.php - loads environment variables and exposes constants
// Simple .env loader
function env($key, $default = null) {
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $path = __DIR__ . '/.env';
        if (file_exists($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with(trim($line), '#')) continue;
                [$k, $v] = array_map('trim', explode('=', $line, 2));
                $vars[$k] = $v;
            }
        }
    }
    return $vars[$key] ?? $default;
}

define('APP_ENV', env('APP_ENV', 'development'));
define('APP_KEY', env('APP_KEY', 'change_this_to_a_long_random_secret_key'));
define('APP_URL', env('APP_URL', 'http://localhost'));

define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'authdb'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

define('JWT_TTL', intval(env('JWT_TTL', '3600')));
define('JWT_REMEMBER_TTL', intval(env('JWT_REMEMBER_TTL', '2592000')));
