<?php
/**
 * Change Password Page
 */

require_once __DIR__ . '/bootstrap.php';

use Core\App;
use Core\Auth;

Auth::requireLogin();

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi tamat tempoh. Sila cuba lagi.';
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = 'Sila lengkapkan semua ruangan.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'Kata laluan baru mestilah sekurang-kurangnya 6 aksara.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Kata laluan baru tidak sepadan.';
        } elseif (Auth::changePassword(App::user('id'), $currentPassword, $newPassword)) {
            App::setFlash('success', 'Kata laluan berjaya ditukar.');
            App::redirect('profil.php');
        } else {
            $error = 'Kata laluan semasa tidak betul.';
        }
    }
}

$pageTitle = 'Tukar Kata Laluan';
$currentPage = 'profil';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
            <li class="breadcrumb-item"><a href="<?= App::baseUrl('profil.php') ?>">Profil</a></li>
            <li class="breadcrumb-item active">Tukar Kata Laluan</li>
        </ol>
    </nav>
    <h1 class="page-title">Tukar Kata Laluan</h1>
</div>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card">
            <div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Kata Laluan Semasa</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">Kata Laluan Baru</label>
                        <input type="password" class="form-control" id="new_password" name="new_password"
                               minlength="6" required>
                        <div class="form-text">Minimum 6 aksara</div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Sahkan Kata Laluan Baru</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-2"></i>Tukar Kata Laluan
                        </button>
                        <a href="<?= App::baseUrl('profil.php') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
