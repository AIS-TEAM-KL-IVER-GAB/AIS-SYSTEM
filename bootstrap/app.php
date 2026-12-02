
<?php

/**
 * AIS Application Bootstrap
 */

// Project root directory.
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!defined('APP_PATH')) {
    define('APP_PATH', BASE_PATH . '/app');
}

/**
 * Load Composer dependencies when available.
 * This also supports packages such as Dompdf.
 */
$composerAutoload = BASE_PATH . '/vendor/autoload.php';

if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

/**
 * AIS class autoloader.
 *
 * Automatically searches:
 * - app/Http/Controllers/
 * - app/Http/Middleware/
 * - app/Models/
 * - app/Support/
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

        // Use the PHP filename as the global class name.
        $className = $file->getBasename('.php');

        $classMap[$className] = $file->getPathname();
    }
}

/**
 * Register the AIS autoloader.
 */
spl_autoload_register(
    function (string $class) use ($classMap): void {

        // This autoloader handles global AIS classes.
        $class = ltrim($class, '\\');

        if (str_contains($class, '\\')) {
            return;
        }

        if (isset($classMap[$class])) {
            require_once $classMap[$class];
        }
    }
);
