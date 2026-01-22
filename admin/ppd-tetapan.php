<?php
/**
 * PPD Settings Page
 * - Change own password
 * - Reset school passwords under this PPD
 */

require_once __DIR__ . '/bootstrap-ppd.php';

use Core\App;
use Core\Auth;
use Core\Database;

Auth::requirePPD();

$db = Database::getInstance();
$error = '';
$success = '';

// Get PPD info
$ppdName = App::user('ppd');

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

        // Reset school password
        if ($action === 'reset_school') {
            $schoolUserId = (int)($_POST['school_user_id'] ?? 0);

            if ($schoolUserId > 0) {
                // Verify school belongs to this PPD
                $stmt = $db->prepare("
                    SELECT u.id, u.kod_sekolah, s.nama_sekolah
                    FROM users u
                    JOIN sekolah s ON u.kod_sekolah = s.kod_sekolah
                    WHERE u.id = ? AND s.ppd = ? AND u.level < 50
                ");
                $stmt->execute([$schoolUserId, $ppdName]);
                $school = $stmt->fetch();

                if ($school && Auth::resetPassword($schoolUserId)) {
                    $defaultPassword = App::config('default_password');
                    $success = "Kata laluan untuk {$school['nama_sekolah']} ({$school['kod_sekolah']}) berjaya di-reset kepada '{$defaultPassword}'.";
                } else {
                    $error = 'Gagal reset kata laluan. Sekolah tidak dijumpai atau tidak di bawah PPD anda.';
                }
            }
        }
    }
}

// Get schools under this PPD
$stmt = $db->prepare("
    SELECT u.id as user_id, u.kod_sekolah, s.nama_sekolah, u.last_login, u.status
    FROM users u
    JOIN sekolah s ON u.kod_sekolah = s.kod_sekolah
    WHERE s.ppd = ? AND u.level < 50
    ORDER BY s.nama_sekolah ASC
");
$stmt->execute([$ppdName]);
$schools = $stmt->fetchAll();

$pageTitle = 'Tetapan';
$currentPage = 'tetapan';
include __DIR__ . '/templates/header.php';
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

    <!-- Reset School Passwords -->
    <div class="col-lg-7 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-arrow-counterclockwise me-2"></i>Reset Kata Laluan Sekolah
                </h5>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    <i class="bi bi-info-circle me-1"></i>
                    Kata laluan sekolah akan di-reset kepada kata laluan default: <code><?= htmlspecialchars(App::config('default_password')) ?></code>
                </p>

                <?php if (empty($schools)): ?>
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle me-2"></i>Tiada sekolah di bawah PPD ini.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kod Sekolah</th>
                                <th>Nama Sekolah</th>
                                <th>Log Masuk Terakhir</th>
                                <th class="text-center">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schools as $school): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($school['kod_sekolah']) ?></code></td>
                                <td><?= htmlspecialchars($school['nama_sekolah']) ?></td>
                                <td>
                                    <?php if ($school['last_login']): ?>
                                    <small class="text-muted"><?= date('d/m/Y H:i', strtotime($school['last_login'])) ?></small>
                                    <?php else: ?>
                                    <small class="text-muted">-</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="" class="d-inline"
                                          onsubmit="return confirm('Adakah anda pasti untuk reset kata laluan sekolah ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                                        <input type="hidden" name="action" value="reset_school">
                                        <input type="hidden" name="school_user_id" value="<?= $school['user_id'] ?>">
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
