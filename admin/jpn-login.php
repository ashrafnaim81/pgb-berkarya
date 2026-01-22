<?php
/**
 * JPN Login Page
 * For JPN administrators
 */

require_once __DIR__ . '/bootstrap-jpn.php';

use Core\App;
use Core\Auth;

// Redirect if already logged in as JPN
if (Auth::check() && Auth::isJPN()) {
    App::redirect('admin/jpn-index.php');
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi tamat tempoh. Sila cuba lagi.';
    } elseif (empty($username) || empty($password)) {
        $error = 'Sila masukkan Username dan Kata Laluan.';
    } elseif (Auth::attemptAdmin($username, $password)) {
        // Check if user is JPN level
        if (Auth::isJPN()) {
            App::setFlash('success', 'Selamat datang ke Panel JPN!');
            App::redirect('admin/jpn-index.php');
        } else {
            Auth::logout();
            $error = 'Akaun ini bukan akaun JPN.';
        }
    } else {
        $error = 'Username atau Kata Laluan tidak sah.';
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Masuk JPN - <?= App::config('short_name') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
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
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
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
        .btn-login {
            width: 100%;
            padding: 0.75rem;
            font-weight: 600;
            border-radius: 0.5rem;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border: none;
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #162d54 0%, #1e3c72 100%);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="icon">
                    <i class="bi bi-bank"></i>
                </div>
                <h4 class="mb-1">Panel JPN</h4>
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
                               id="username"
                               name="username"
                               placeholder="Username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                               required
                               autofocus>
                        <label for="username">
                            <i class="bi bi-person me-1"></i> Username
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
                        Log Masuk JPN
                    </button>
                </form>

                <hr class="my-4">

                <div class="text-center">
                    <a href="<?= App::baseUrl('login.php') ?>" class="text-decoration-none">
                        <i class="bi bi-arrow-left me-1"></i>
                        Log masuk sebagai Sekolah
                    </a>
                    <span class="mx-2">|</span>
                    <a href="<?= App::baseUrl('admin/ppd-login.php') ?>" class="text-decoration-none">
                        Log masuk sebagai PPD
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <p class="text-center text-white mt-4 mb-0">
            <small>&copy; <?= date('Y') ?> JPN Johor. Hak Cipta Terpelihara.</small>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
