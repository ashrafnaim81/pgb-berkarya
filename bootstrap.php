<?php
/**
 * Bootstrap File
 * Autoloader and initialization
 */

declare(strict_types=1);

// Define base path
define('BASE_PATH', __DIR__);

// Simple PSR-4 style autoloader
spl_autoload_register(function (string $class): void {
    // Convert namespace to file path
    $prefix = '';
    $baseDir = BASE_PATH . '/';

    // Replace namespace separators with directory separators
    $relativeClass = str_replace('\\', '/', $class);
    $file = $baseDir . $relativeClass . '.php';

    // Convert first letter to lowercase for directory (Core -> core)
    $parts = explode('/', $relativeClass);
    if (count($parts) > 1) {
        $parts[0] = strtolower($parts[0]);
        $file = $baseDir . implode('/', $parts) . '.php';
    }

    if (file_exists($file)) {
        require $file;
    }
});

// Initialize application
\Core\App::init();
