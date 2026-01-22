<?php
/**
 * Login Page
 * Sistem Permohonan Program PGB Berkarya
 */

require_once __DIR__ . '/bootstrap.php';

use Core\App;
use Core\Auth;

// Redirect if already logged in
if (Auth::check()) {
    App::redirect('index.php');
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodSekolah = trim($_POST['kod_sekolah'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate CSRF
    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi tamat tempoh. Sila cuba lagi.';
    } elseif (empty($kodSekolah) || empty($password)) {
        $error = 'Sila masukkan Kod Sekolah dan Kata Laluan.';
    } elseif (Auth::attempt($kodSekolah, $password)) {
        App::setFlash('success', 'Selamat datang ke Sistem PGB Berkarya!');
        App::redirect('index.php');
    } else {
        $error = 'Kod Sekolah atau Kata Laluan tidak sah.';
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Masuk - <?= App::config('short_name') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0d6efd;
        }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
        }
        .login-container {
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
            padding: 1rem;
        }
        .login-card {
            background: #fff;
            border-radius: 1rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            color: #fff;
            padding: 2rem;
            text-align: center;
        }
        .login-header .icon {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2.5rem;
        }
        .login-body {
            padding: 2rem;
        }
        .form-floating {
            margin-bottom: 1rem;
        }
        .form-floating .form-control {
            border-radius: 0.5rem;
        }
        .btn-login {
            width: 100%;
            padding: 0.75rem;
            font-weight: 600;
            border-radius: 0.5rem;
        }
        .login-footer {
            text-align: center;
            padding: 1rem 2rem 2rem;
            color: #6c757d;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="icon">
                    <i class="bi bi-award-fill"></i>
                </div>
                <h4 class="mb-1">Sistem PGB Berkarya</h4>
                <p class="mb-0 opacity-75">Jabatan Pendidikan Negeri Johor</p>
            </div>

            <div class="login-body">
                <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <?php
                $flash = App::getFlash();
                if ($flash):
                ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">

                    <div class="form-floating">
                        <input type="text"
                               class="form-control"
                               id="kod_sekolah"
                               name="kod_sekolah"
                               placeholder="Kod Sekolah"
                               value="<?= htmlspecialchars($_POST['kod_sekolah'] ?? '') ?>"
                               required
                               autofocus>
                        <label for="kod_sekolah">
                            <i class="bi bi-building me-1"></i> Kod Sekolah
                        </label>
                    </div>

                    <div class="form-floating">
                        <input type="password"
                               class="form-control"
                               id="password"
                               name="password"
                               placeholder="Kata Laluan"
                               required>
                        <label for="password">
                            <i class="bi bi-lock me-1"></i> Kata Laluan
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-login mt-3">
                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        Log Masuk
                    </button>
                </form>
            </div>

            <div class="login-footer">
                <p class="mb-2 text-muted small">Log masuk sebagai Pentadbir:</p>
                <a href="<?= App::baseUrl('admin/ppd-login.php') ?>" class="btn btn-outline-success btn-sm me-2">
                    <i class="bi bi-building me-1"></i> PPD
                </a>
                <a href="<?= App::baseUrl('admin/jpn-login.php') ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-bank me-1"></i> JPN
                </a>
            </div>
        </div>

        <p class="text-center text-white mt-4 mb-0">
            <small>&copy; <?= date('Y') ?> JPN Johor. Hak Cipta Terpelihara.</small>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
