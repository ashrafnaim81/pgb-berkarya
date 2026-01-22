<?php
/**
 * Application Core Class
 * Handles initialization and common functions
 */

declare(strict_types=1);

namespace Core;

class App
{
    private static ?array $config = null;
    private static bool $initialized = false;
    private static string $sessionType = 'session';

    /**
     * Check if running in production environment
     */
    private static function isProduction(): bool
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        return str_contains($host, 'pgb-berkarya.tsan.tech');
    }

    /**
     * Initialize application
     */
    public static function init(string $sessionType = 'session'): void
    {
        if (self::$initialized) {
            return;
        }

        self::$sessionType = $sessionType;

        // Load config based on environment
        $configFile = self::isProduction()
            ? __DIR__ . '/../config/app.production.php'
            : __DIR__ . '/../config/app.php';
        self::$config = require $configFile;

        // Set timezone
        date_default_timezone_set(self::$config['timezone']);

        // Set error reporting
        error_reporting(E_ALL);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        // Start session
        self::startSession();

        self::$initialized = true;
    }

    /**
     * Initialize for PPD portal
     */
    public static function initPPD(): void
    {
        self::init('ppd_session');
    }

    /**
     * Initialize for JPN portal
     */
    public static function initJPN(): void
    {
        self::init('jpn_session');
    }

    /**
     * Initialize for Admin portal
     */
    public static function initAdmin(): void
    {
        self::init('admin_session');
    }

    /**
     * Start secure session
     */
    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            // Use admin_session config if admin, otherwise use regular session
            $sessionConfig = self::$config[self::$sessionType] ?? self::$config['session'];

            ini_set('session.name', $sessionConfig['name']);
            ini_set('session.gc_maxlifetime', (string)$sessionConfig['lifetime']);
            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_strict_mode', '1');

            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                ini_set('session.cookie_secure', '1');
            }

            session_start();
        }
    }

    /**
     * Get config value
     */
    public static function config(string $key, $default = null)
    {
        if (self::$config === null) {
            $configFile = self::isProduction()
                ? __DIR__ . '/../config/app.production.php'
                : __DIR__ . '/../config/app.php';
            self::$config = require $configFile;
        }

        $keys = explode('.', $key);
        $value = self::$config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * Get base URL
     */
    public static function baseUrl(string $path = ''): string
    {
        $baseUrl = self::config('base_url');

        if (empty($baseUrl)) {
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
            $baseUrl = $protocol . '://' . $host . $scriptDir;
        }

        $baseUrl = rtrim($baseUrl, '/');

        if (!empty($path)) {
            $path = '/' . ltrim($path, '/');
        }

        return $baseUrl . $path;
    }

    /**
     * Get asset URL
     */
    public static function asset(string $path): string
    {
        return self::baseUrl('assets/' . ltrim($path, '/'));
    }

    /**
     * Redirect to URL
     */
    public static function redirect(string $url, int $statusCode = 302): void
    {
        if (!str_starts_with($url, 'http')) {
            $url = self::baseUrl($url);
        }
        header('Location: ' . $url, true, $statusCode);
        exit;
    }

    /**
     * Set flash message
     */
    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message
        ];
    }

    /**
     * Get and clear flash message
     */
    public static function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    /**
     * Check if user is logged in
     */
    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    /**
     * Get current user data
     */
    public static function user(string $key = null)
    {
        if (!self::isLoggedIn()) {
            return null;
        }

        if ($key === null) {
            return $_SESSION['user'];
        }

        return $_SESSION['user'][$key] ?? null;
    }

    /**
     * Check user level
     */
    public static function hasLevel(string $level): bool
    {
        $userLevel = self::user('level') ?? 0;
        $requiredLevel = self::config('user_levels.' . $level) ?? 999;
        return $userLevel >= $requiredLevel;
    }

    /**
     * Generate CSRF token
     */
    public static function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify CSRF token
     */
    public static function verifyCsrf(string $token): bool
    {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Sanitize input
     */
    public static function sanitize($input)
    {
        if (is_array($input)) {
            return array_map([self::class, 'sanitize'], $input);
        }
        return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Format date to Malaysian format
     */
    public static function formatDate(?string $date, string $format = 'd/m/Y'): string
    {
        if ($date === null || $date === '') {
            return '-';
        }
        return date($format, strtotime($date));
    }

    /**
     * Format datetime
     */
    public static function formatDateTime(?string $datetime): string
    {
        if ($datetime === null || $datetime === '') {
            return '-';
        }
        return date('d/m/Y H:i', strtotime($datetime));
    }

    /**
     * Get status info
     */
    public static function getStatus(int $status): array
    {
        return self::config('status_permohonan.' . $status) ?? [
            'label' => 'Tidak Diketahui',
            'class' => 'secondary',
            'icon' => 'question-circle'
        ];
    }

    /**
     * Get upload path
     */
    public static function uploadPath(string $folder = ''): string
    {
        $basePath = dirname(__DIR__) . '/uploads';

        if (!empty($folder)) {
            $basePath .= '/' . trim($folder, '/');
        }

        // Create directory if not exists
        if (!is_dir($basePath)) {
            mkdir($basePath, 0755, true);
        }

        return $basePath;
    }

    /**
     * Get upload URL
     */
    public static function uploadUrl(string $path = ''): string
    {
        return self::baseUrl('uploads/' . ltrim($path, '/'));
    }
}
