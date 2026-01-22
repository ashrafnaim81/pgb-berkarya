<?php
/**
 * Profil Page
 * View and update user profile
 */

require_once __DIR__ . '/bootstrap.php';

use Core\App;
use Core\Auth;
use Core\Database;

Auth::requireLogin();

$db = Database::getInstance();
$userId = App::user('id');

// Get full user data
$stmt = $db->prepare("
    SELECT u.*, s.nama_sekolah, s.ppd, s.alamat, s.poskod, s.bandar, s.telefon as tel_sekolah, s.email as email_sekolah
    FROM users u
    LEFT JOIN sekolah s ON u.kod_sekolah = s.kod_sekolah
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        App::setFlash('danger', 'Sesi tamat tempoh. Sila cuba lagi.');
        App::redirect('profil.php');
    }

    $nama = App::sanitize($_POST['nama'] ?? '');
    $email = App::sanitize($_POST['email'] ?? '');
    $telefon = App::sanitize($_POST['telefon'] ?? '');

    $stmt = $db->prepare("UPDATE users SET nama = ?, email = ?, telefon = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$nama, $email, $telefon, $userId]);

    // Update session
    $_SESSION['user']['nama'] = $nama;
    $_SESSION['user']['email'] = $email;
    $_SESSION['user']['telefon'] = $telefon;

    App::setFlash('success', 'Profil berjaya dikemaskini.');
    App::redirect('profil.php');
}

$pageTitle = 'Profil';
$currentPage = 'profil';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Profil Pengguna</h1>
    <p class="page-subtitle mb-0">Lihat dan kemaskini maklumat profil anda</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <!-- Profile Card -->
        <div class="card text-center">
            <div class="card-body">
                <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3"
                     style="width: 100px; height: 100px; font-size: 2.5rem;">
                    <i class="bi bi-building"></i>
                </div>
                <h5 class="card-title mb-1"><?= htmlspecialchars($user['nama_sekolah']) ?></h5>
                <p class="text-muted mb-3"><?= htmlspecialchars($user['kod_sekolah']) ?></p>
                <span class="badge bg-primary"><?= htmlspecialchars(App::user('level_name')) ?></span>
            </div>
            <div class="card-footer bg-transparent">
                <small class="text-muted">
                    <i class="bi bi-geo-alt me-1"></i>
                    <?= htmlspecialchars($user['ppd']) ?>
                </small>
            </div>
        </div>

        <!-- School Info -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-building me-2"></i>Maklumat Sekolah</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted" style="width: 100px;">Alamat</td>
                        <td>
                            <?= htmlspecialchars($user['alamat'] ?: '-') ?>
                            <?php if ($user['poskod']): ?>
                            <br><?= htmlspecialchars($user['poskod']) ?> <?= htmlspecialchars($user['bandar']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Telefon</td>
                        <td><?= htmlspecialchars($user['tel_sekolah'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Email</td>
                        <td><?= htmlspecialchars($user['email_sekolah'] ?: '-') ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <!-- Edit Profile Form -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-person me-2"></i>Kemaskini Profil</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">

                    <div class="mb-3">
                        <label class="form-label">Kod Sekolah</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['kod_sekolah']) ?>" disabled>
                    </div>

                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Pengguna</label>
                        <input type="text" class="form-control" id="nama" name="nama"
                               value="<?= htmlspecialchars($user['nama'] ?? '') ?>">
                        <div class="form-text">Nama pengguna yang akan dipaparkan dalam sistem</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="telefon" class="form-label">No. Telefon</label>
                            <input type="tel" class="form-control" id="telefon" name="telefon"
                                   value="<?= htmlspecialchars($user['telefon'] ?? '') ?>">
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-2"></i>Simpan Perubahan
                        </button>
                        <a href="<?= App::baseUrl('tukar-password.php') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-key me-2"></i>Tukar Kata Laluan
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
