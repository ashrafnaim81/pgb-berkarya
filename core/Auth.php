<?php
/**
 * Authentication Class
 * Handles user login, logout, and session management
 */

declare(strict_types=1);

namespace Core;

use PDO;

class Auth
{
    /**
     * Attempt login for school users (kod_sekolah)
     */
    public static function attempt(string $kodSekolah, string $password): bool
    {
        $db = Database::getInstance();

        // Check in users table with kod_sekolah
        $stmt = $db->prepare("
            SELECT u.*, s.nama_sekolah, s.ppd, s.alamat, s.poskod, s.bandar, s.telefon, s.email as email_sekolah
            FROM users u
            LEFT JOIN sekolah s ON u.kod_sekolah = s.kod_sekolah
            WHERE u.kod_sekolah = ? AND u.status = 1
            LIMIT 1
        ");
        $stmt->execute([$kodSekolah]);
        $user = $stmt->fetch();

        if (!$user) {
            return false;
        }

        // Verify password
        if (!password_verify($password, $user['password'])) {
            return false;
        }

        // Update last login
        $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);

        // Set session
        self::setUserSession($user);

        return true;
    }

    /**
     * Attempt login for admin users (PPD/JPN) using username
     */
    public static function attemptAdmin(string $username, string $password): bool
    {
        $db = Database::getInstance();

        // Check in users table with username (for admin, PPD, JPN)
        $stmt = $db->prepare("
            SELECT * FROM users
            WHERE username = ? AND status = 1 AND level >= 50
            LIMIT 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user) {
            return false;
        }

        // Verify password
        if (!password_verify($password, $user['password'])) {
            return false;
        }

        // Update last login
        $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);

        // Set admin session
        self::setAdminSession($user);

        return true;
    }

    /**
     * Set admin session data
     */
    private static function setAdminSession(array $user): void
    {
        $_SESSION['user'] = [
            'id'            => $user['id'],
            'username'      => $user['username'],
            'kod_sekolah'   => null,
            'nama_sekolah'  => null,
            'ppd'           => $user['ppd'] ?? null,
            'nama'          => $user['nama'] ?? '',
            'level'         => (int)$user['level'],
            'level_name'    => self::getLevelName((int)$user['level']),
            'email'         => $user['email'] ?? '',
            'telefon'       => $user['telefon'] ?? '',
            'is_admin'      => true,
        ];
    }

    /**
     * Check if user is PPD admin
     */
    public static function isPPD(): bool
    {
        $level = App::user('level') ?? 0;
        return $level >= 50 && $level < 80;
    }

    /**
     * Check if user is JPN admin
     */
    public static function isJPN(): bool
    {
        $level = App::user('level') ?? 0;
        return $level >= 80;
    }

    /**
     * Check if user is any admin
     */
    public static function isAdmin(): bool
    {
        return (App::user('level') ?? 0) >= 50;
    }

    /**
     * Require PPD level
     */
    public static function requirePPD(): void
    {
        self::requireLogin();

        if (!self::isPPD() && !self::isJPN()) {
            App::setFlash('danger', 'Akses ditolak. Halaman ini untuk PPD/JPN sahaja.');
            App::redirect('index.php');
        }
    }

    /**
     * Require JPN level
     */
    public static function requireJPN(): void
    {
        // Check login - redirect to JPN login if not logged in
        if (!self::check()) {
            App::setFlash('warning', 'Sila log masuk untuk mengakses halaman ini.');
            App::redirect('admin/jpn-login.php');
        }

        if (!self::isJPN()) {
            App::setFlash('danger', 'Akses ditolak. Halaman ini untuk JPN sahaja.');
            App::redirect('admin/jpn-login.php');
        }
    }

    /**
     * Set user session data
     */
    private static function setUserSession(array $user): void
    {
        $_SESSION['user'] = [
            'id'            => $user['id'],
            'kod_sekolah'   => $user['kod_sekolah'],
            'nama_sekolah'  => $user['nama_sekolah'] ?? '',
            'ppd'           => $user['ppd'] ?? '',
            'nama'          => $user['nama'] ?? '',
            'level'         => (int)$user['level'],
            'level_name'    => self::getLevelName((int)$user['level']),
            'email'         => $user['email'] ?? '',
            'telefon'       => $user['telefon'] ?? '',
            'alamat'        => $user['alamat'] ?? '',
            'poskod'        => $user['poskod'] ?? '',
            'bandar'        => $user['bandar'] ?? '',
        ];
    }

    /**
     * Get level name from level number
     */
    private static function getLevelName(int $level): string
    {
        $levels = App::config('user_levels');
        // Sort by value descending to match highest level first
        arsort($levels);
        foreach ($levels as $name => $value) {
            if ($level >= $value) {
                return strtoupper($name);
            }
        }
        return 'Pengguna';
    }

    /**
     * Logout user
     */
    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Check if authenticated
     */
    public static function check(): bool
    {
        return App::isLoggedIn();
    }

    /**
     * Require authentication
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            App::setFlash('warning', 'Sila log masuk untuk mengakses halaman ini.');
            App::redirect('login.php');
        }
    }

    /**
     * Require specific level
     */
    public static function requireLevel(string $level): void
    {
        self::requireLogin();

        if (!App::hasLevel($level)) {
            App::setFlash('danger', 'Anda tidak mempunyai akses ke halaman ini.');
            App::redirect('index.php');
        }
    }

    /**
     * Change password
     */
    public static function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        $db = Database::getInstance();

        // Verify current password
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return false;
        }

        // Update password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        return $stmt->execute([$hashedPassword, $userId]);
    }

    /**
     * Reset password to default
     */
    public static function resetPassword(int $userId): bool
    {
        $db = Database::getInstance();
        $defaultPassword = App::config('default_password');
        $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

        $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        return $stmt->execute([$hashedPassword, $userId]);
    }
}
