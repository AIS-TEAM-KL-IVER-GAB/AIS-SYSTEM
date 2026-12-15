
<?php

/**
 * AIS Application Bootstrap
 */

// Set application timezone.
date_default_timezone_set('Asia/Manila');

// Project root directory.
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!defined('APP_PATH')) {
    define('APP_PATH', BASE_PATH . '/app');
}

/**
 * Session security configuration.
 *
 * Local development:
 * HTTP cookie_secure = 0
 *
 * Production:
 * Set AIS_ENV=production and use HTTPS.
 */
if (!defined('AIS_SESSION_IDLE_TIMEOUT')) {
    define('AIS_SESSION_IDLE_TIMEOUT', 1800);
}

if (!defined('AIS_SESSION_ABSOLUTE_TIMEOUT')) {
    define('AIS_SESSION_ABSOLUTE_TIMEOUT', 28800);
}

if (session_status() === PHP_SESSION_NONE) {

    $isProduction = getenv('AIS_ENV') === 'production';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    ini_set(
        'session.cookie_secure',
        $isProduction ? '1' : '0'
    );

    ini_set('session.cookie_samesite', 'Lax');
}

/**
 * Load Composer dependencies when available.
 */
$composerAutoload = BASE_PATH . '/vendor/autoload.php';

if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

/**
 * AIS class autoloader.
 */
$autoloadDirectories = [
    APP_PATH . '/Http/Controllers',
    APP_PATH . '/Http/Middleware',
    APP_PATH . '/Models',
    APP_PATH . '/Support',
];

$classMap = [];

foreach ($autoloadDirectories as $directory) {

    if (!is_dir($directory)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $directory,
            FilesystemIterator::SKIP_DOTS
        )
    );

    foreach ($iterator as $file) {

        if (!$file->isFile()) {
            continue;
        }

        if (strtolower($file->getExtension()) !== 'php') {
            continue;
        }

        $className = $file->getBasename('.php');

        $classMap[$className] = $file->getPathname();
    }
}

/**
 * Register the AIS autoloader.
 */
spl_autoload_register(
    function (string $class) use ($classMap): void {

        $class = ltrim($class, '\\');

        if (str_contains($class, '\\')) {
            return;
        }

        if (isset($classMap[$class])) {
            require_once $classMap[$class];
        }
    }
);
