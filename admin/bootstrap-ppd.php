<?php
/**
 * PPD Bootstrap File
 * Uses separate session for PPD portal
 */

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

spl_autoload_register(function (string $class): void {
    $baseDir = BASE_PATH . '/';
    $relativeClass = str_replace('\\', '/', $class);
    $parts = explode('/', $relativeClass);
    if (count($parts) > 1) {
        $parts[0] = strtolower($parts[0]);
        $file = $baseDir . implode('/', $parts) . '.php';
    }
    if (file_exists($file)) {
        require $file;
    }
});

\Core\App::initPPD();
