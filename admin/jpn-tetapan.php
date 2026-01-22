<?php
/**
 * JPN Settings Page
 * - Change own password
 * - Reset PPD passwords
 */

require_once __DIR__ . '/bootstrap-jpn.php';

use Core\App;
use Core\Auth;
use Core\Database;

Auth::requireJPN();

$db = Database::getInstance();
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi tamat tempoh. Sila cuba lagi.';
    } else {
        $action = $_POST['action'] ?? '';

        // Change own password
        if ($action === 'change_password') {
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
                $success = 'Kata laluan berjaya ditukar.';
            } else {
                $error = 'Kata laluan semasa tidak betul.';
            }
        }

        // Reset PPD password
        if ($action === 'reset_ppd') {
            $ppdUserId = (int)($_POST['ppd_user_id'] ?? 0);

            if ($ppdUserId > 0) {
                // Verify it's a PPD user (level 50-79)
                $stmt = $db->prepare("
                    SELECT id, username, nama, ppd
                    FROM users
                    WHERE id = ? AND level >= 50 AND level < 80
                ");
                $stmt->execute([$ppdUserId]);
                $ppdUser = $stmt->fetch();

                if ($ppdUser && Auth::resetPassword($ppdUserId)) {
                    $defaultPassword = App::config('default_password');
                    $success = "Kata laluan untuk PPD {$ppdUser['ppd']} ({$ppdUser['username']}) berjaya di-reset kepada '{$defaultPassword}'.";
                } else {
                    $error = 'Gagal reset kata laluan. Pengguna PPD tidak dijumpai.';
                }
            }
        }
    }
}

// Get all PPD users
$stmt = $db->prepare("
    SELECT id, username, nama, ppd, last_login, status
    FROM users
    WHERE level >= 50 AND level < 80
    ORDER BY ppd ASC
");
$stmt->execute();
$ppdUsers = $stmt->fetchAll();

$pageTitle = 'Tetapan';
$currentPage = 'tetapan';
include __DIR__ . '/templates/header-jpn.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">
        <i class="bi bi-gear me-2"></i>Tetapan
    </h1>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <!-- Change Own Password -->
    <div class="col-lg-5 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-key me-2"></i>Tukar Kata Laluan
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Kata Laluan Semasa</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">Kata Laluan Baru</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" required>
                        <div class="form-text">Minimum 6 aksara</div>
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Sahkan Kata Laluan Baru</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i> Tukar Kata Laluan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Reset PPD Passwords -->
    <div class="col-lg-7 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-arrow-counterclockwise me-2"></i>Reset Kata Laluan PPD
                </h5>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    <i class="bi bi-info-circle me-1"></i>
                    Kata laluan PPD akan di-reset kepada kata laluan default: <code><?= htmlspecialchars(App::config('default_password')) ?></code>
                </p>

                <?php if (empty($ppdUsers)): ?>
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle me-2"></i>Tiada pengguna PPD dalam sistem.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>PPD</th>
                                <th>Username</th>
                                <th>Nama</th>
                                <th>Log Masuk Terakhir</th>
                                <th class="text-center">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ppdUsers as $ppd): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($ppd['ppd'] ?? '-') ?></strong></td>
                                <td><code><?= htmlspecialchars($ppd['username']) ?></code></td>
                                <td><?= htmlspecialchars($ppd['nama'] ?? '-') ?></td>
                                <td>
                                    <?php if ($ppd['last_login']): ?>
                                    <small class="text-muted"><?= date('d/m/Y H:i', strtotime($ppd['last_login'])) ?></small>
                                    <?php else: ?>
                                    <small class="text-muted">-</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="" class="d-inline"
                                          onsubmit="return confirm('Adakah anda pasti untuk reset kata laluan PPD ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                                        <input type="hidden" name="action" value="reset_ppd">
                                        <input type="hidden" name="ppd_user_id" value="<?= $ppd['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-warning">
                                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
