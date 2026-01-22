<?php
/**
 * JPN PPD Management Page
 * List of PPDs with their statistics
 */

require_once __DIR__ . '/bootstrap-jpn.php';

use Core\App;
use Core\Auth;
use Core\Database;

Auth::requireJPN();

$db = Database::getInstance();
$currentPage = 'jpn-ppd';
$pageTitle = 'Senarai PPD';

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        App::setFlash('danger', 'Sesi tamat tempoh. Sila cuba lagi.');
    } else {
        $userId = (int)($_POST['user_id'] ?? 0);
        $ppdName = $_POST['ppd_name'] ?? '';

        // Verify user is PPD level
        $checkStmt = $db->prepare("SELECT id, username, nama FROM users WHERE id = ? AND level = 50");
        $checkStmt->execute([$userId]);
        $ppdUser = $checkStmt->fetch();

        if ($ppdUser) {
            if (Auth::resetPassword($ppdUser['id'])) {
                App::setFlash('success', "Kata laluan untuk {$ppdUser['nama']} ({$ppdUser['username']}) telah direset ke '123456'.");
            } else {
                App::setFlash('danger', 'Gagal reset kata laluan.');
            }
        } else {
            App::setFlash('danger', 'Pengguna PPD tidak dijumpai.');
        }
    }
    App::redirect('admin/jpn-ppd.php');
}

// Get PPD list with statistics
$ppdStats = $db->query("
    SELECT
        s.ppd,
        COUNT(DISTINCT s.kod_sekolah) as jumlah_sekolah,
        COUNT(DISTINCT p.id) as jumlah_permohonan,
        COUNT(DISTINCT CASE WHEN p.peringkat = 'daerah' THEN p.id END) as program_daerah,
        COUNT(DISTINCT CASE WHEN p.peringkat = 'negeri' THEN p.id END) as program_negeri,
        COUNT(DISTINCT CASE WHEN p.status IN (3, 6) THEN p.id END) as diluluskan,
        COUNT(DISTINCT CASE WHEN p.status IN (1, 2, 5) THEN p.id END) as dalam_proses
    FROM sekolah s
    LEFT JOIN permohonan p ON s.kod_sekolah = p.kod_sekolah AND p.status > 0
    WHERE s.ppd IS NOT NULL AND s.ppd != ''
    GROUP BY s.ppd
    ORDER BY s.ppd
")->fetchAll();

// Get PPD admins
$ppdAdmins = $db->query("
    SELECT id, ppd, username, nama, email, telefon
    FROM users
    WHERE level = 50 AND status = 1
    ORDER BY ppd
")->fetchAll();

// Create admin lookup by PPD
$adminByPPD = [];
foreach ($ppdAdmins as $admin) {
    $adminByPPD[$admin['ppd']] = $admin;
}

require_once __DIR__ . '/templates/header-jpn.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Senarai PPD</h4>
        <p class="text-muted mb-0">Pejabat Pendidikan Daerah Negeri Johor</p>
    </div>
</div>

<div class="row g-4">
    <?php foreach ($ppdStats as $ppd): ?>
    <?php $admin = $adminByPPD[$ppd['ppd']] ?? null; ?>
    <div class="col-md-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-gradient text-white py-3" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                <h6 class="mb-0">
                    <i class="bi bi-building me-2"></i>
                    <?= htmlspecialchars($ppd['ppd']) ?>
                </h6>
            </div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="border rounded p-2 text-center">
                            <div class="fs-5 fw-bold text-primary"><?= $ppd['jumlah_sekolah'] ?></div>
                            <div class="text-muted small">Sekolah</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-2 text-center">
                            <div class="fs-5 fw-bold"><?= $ppd['jumlah_permohonan'] ?></div>
                            <div class="text-muted small">Permohonan</div>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="text-center">
                            <div class="fw-bold text-info"><?= $ppd['program_daerah'] ?></div>
                            <div class="text-muted" style="font-size: 0.7rem;">Daerah</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="text-center">
                            <div class="fw-bold text-purple"><?= $ppd['program_negeri'] ?></div>
                            <div class="text-muted" style="font-size: 0.7rem;">Negeri</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="text-center">
                            <div class="fw-bold text-success"><?= $ppd['diluluskan'] ?></div>
                            <div class="text-muted" style="font-size: 0.7rem;">Lulus</div>
                        </div>
                    </div>
                </div>

                <?php if ($admin): ?>
                <hr>
                <div class="small">
                    <div class="d-flex align-items-center mb-1">
                        <i class="bi bi-person text-muted me-2"></i>
                        <span><?= htmlspecialchars($admin['nama']) ?></span>
                    </div>
                    <div class="d-flex align-items-center mb-1">
                        <i class="bi bi-envelope text-muted me-2"></i>
                        <a href="mailto:<?= htmlspecialchars($admin['email']) ?>" class="text-decoration-none">
                            <?= htmlspecialchars($admin['email']) ?>
                        </a>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="bi bi-telephone text-muted me-2"></i>
                        <span><?= htmlspecialchars($admin['telefon']) ?></span>
                    </div>
                </div>
                <?php else: ?>
                <hr>
                <div class="text-muted small">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    Tiada admin berdaftar
                </div>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white">
                <div class="d-flex gap-2">
                    <a href="<?= App::baseUrl('admin/jpn-laporan.php?ppd=' . urlencode($ppd['ppd'])) ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
                        <i class="bi bi-graph-up me-1"></i> Laporan
                    </a>
                    <?php if ($admin): ?>
                    <button type="button" class="btn btn-sm btn-outline-warning"
                            onclick="confirmReset(<?= $admin['id'] ?>, '<?= htmlspecialchars(addslashes($admin['nama'])) ?>', '<?= htmlspecialchars(addslashes($admin['username'])) ?>', '<?= htmlspecialchars(addslashes($ppd['ppd'])) ?>')"
                            title="Reset Kata Laluan PPD">
                        <i class="bi bi-key"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<style>
    .text-purple { color: #6f42c1; }
</style>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-key text-warning me-2"></i>
                    Reset Kata Laluan PPD
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                <input type="hidden" name="reset_password" value="1">
                <input type="hidden" name="user_id" id="resetUserId">
                <input type="hidden" name="ppd_name" id="resetPpdName">
                <div class="modal-body">
                    <p>Adakah anda pasti untuk reset kata laluan admin PPD berikut?</p>
                    <div class="alert alert-light border">
                        <strong id="resetNamaAdmin"></strong><br>
                        <small class="text-muted">Username: <span class="font-monospace" id="resetUsername"></span></small><br>
                        <small class="text-muted" id="resetPpdDisplay"></small>
                    </div>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Kata laluan akan direset ke <code>123456</code>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key me-1"></i> Reset Kata Laluan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmReset(userId, nama, username, ppd) {
    document.getElementById('resetUserId').value = userId;
    document.getElementById('resetPpdName').value = ppd;
    document.getElementById('resetNamaAdmin').textContent = nama;
    document.getElementById('resetUsername').textContent = username;
    document.getElementById('resetPpdDisplay').textContent = ppd;
    new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
}
</script>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
