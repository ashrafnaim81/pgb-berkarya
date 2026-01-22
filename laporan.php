<?php
/**
 * Laporan Page
 * View completed programs and submit reports
 */

require_once __DIR__ . '/bootstrap.php';

use Core\App;
use Core\Auth;
use Core\Database;
use Core\FileUpload;

Auth::requireLogin();

$db = Database::getInstance();
$kodSekolah = App::user('kod_sekolah');
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        App::setFlash('danger', 'Sesi tamat tempoh. Sila cuba lagi.');
        App::redirect('laporan.php');
    }

    $permohonanId = (int)($_POST['permohonan_id'] ?? 0);
    $catatan = App::sanitize($_POST['catatan'] ?? '');

    // Verify this permohonan belongs to user and is completed
    $stmt = $db->prepare("SELECT id, nama_program FROM permohonan WHERE id = ? AND kod_sekolah = ? AND status >= 8");
    $stmt->execute([$permohonanId, $kodSekolah]);
    $permohonan = $stmt->fetch();

    if (!$permohonan) {
        App::setFlash('danger', 'Permohonan tidak sah atau belum diluluskan.');
        App::redirect('laporan.php');
    }

    // Handle file upload
    if (empty($_FILES['fail_laporan']['name'])) {
        App::setFlash('danger', 'Sila muat naik fail laporan.');
        App::redirect('laporan.php?action=new&pid=' . $permohonanId);
    }

    $uploader = new FileUpload('document');
    $uploadDir = 'laporan/' . $kodSekolah;
    $filename = $uploader->upload($_FILES['fail_laporan'], $uploadDir);

    if (!$filename) {
        App::setFlash('danger', 'Gagal muat naik laporan: ' . implode(', ', $uploader->getErrors()));
        App::redirect('laporan.php?action=new&pid=' . $permohonanId);
    }

    // Insert laporan
    $stmt = $db->prepare("
        INSERT INTO laporan (permohonan_id, kod_sekolah, fail_laporan, catatan, status)
        VALUES (?, ?, ?, ?, 0)
    ");
    $stmt->execute([$permohonanId, $kodSekolah, $filename, $catatan]);

    // Update permohonan status to completed
    $stmt = $db->prepare("UPDATE permohonan SET status = 9, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$permohonanId]);

    App::setFlash('success', 'Laporan berjaya dihantar.');
    App::redirect('laporan.php');
}

// Get completed permohonan without laporan (for creating new laporan)
$stmt = $db->prepare("
    SELECT p.*
    FROM permohonan p
    LEFT JOIN laporan l ON p.id = l.permohonan_id
    WHERE p.kod_sekolah = ? AND p.status >= 8 AND l.id IS NULL
    ORDER BY p.tarikh_tamat DESC
");
$stmt->execute([$kodSekolah]);
$pendingLaporan = $stmt->fetchAll();

// Get all laporan
$stmt = $db->prepare("
    SELECT l.*, p.nama_program, p.no_rujukan, p.tarikh_mula, p.tarikh_tamat, p.peringkat
    FROM laporan l
    JOIN permohonan p ON l.permohonan_id = p.id
    WHERE l.kod_sekolah = ?
    ORDER BY l.created_at DESC
");
$stmt->execute([$kodSekolah]);
$laporanList = $stmt->fetchAll();

$pageTitle = 'Laporan';
$currentPage = 'laporan';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <h1 class="page-title">Laporan Program</h1>
        <p class="page-subtitle mb-0">Hantar laporan selepas program selesai</p>
    </div>
</div>

<div class="row g-4">
    <!-- Pending Laporan -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-warning text-dark">
                <h5 class="card-title mb-0">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Perlu Hantar Laporan (<?= count($pendingLaporan) ?>)
                </h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($pendingLaporan)): ?>
                <div class="empty-state py-4">
                    <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                    <p class="mb-0 mt-2">Semua laporan telah dihantar</p>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($pendingLaporan as $p): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1 text-uppercase"><?= htmlspecialchars($p['nama_program']) ?></h6>
                                <small class="text-muted">
                                    <?= htmlspecialchars($p['no_rujukan']) ?> |
                                    <?= App::formatDate($p['tarikh_mula']) ?> - <?= App::formatDate($p['tarikh_tamat']) ?>
                                </small>
                            </div>
                            <a href="#formLaporan" class="btn btn-sm btn-primary"
                               onclick="selectPermohonan(<?= $p['id'] ?>, '<?= htmlspecialchars($p['nama_program'], ENT_QUOTES) ?>')">
                                <i class="bi bi-upload me-1"></i> Hantar
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Form Hantar Laporan -->
    <div class="col-lg-7">
        <div class="card" id="formLaporan">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-cloud-upload me-2"></i>
                    Hantar Laporan Program
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($pendingLaporan)): ?>
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle me-2"></i>
                    Tiada program yang memerlukan laporan buat masa ini.
                </div>
                <?php else: ?>
                <form method="POST" action="<?= App::baseUrl('laporan.php') ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">

                    <div class="mb-3">
                        <label for="permohonan_id" class="form-label">Pilih Program <span class="text-danger">*</span></label>
                        <select class="form-select" name="permohonan_id" id="permohonan_id" required>
                            <option value="">-- Pilih Program --</option>
                            <?php foreach ($pendingLaporan as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama_program']) ?> (<?= $p['no_rujukan'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fail Laporan (PDF) <span class="text-danger">*</span></label>
                        <div class="file-upload-wrapper">
                            <input type="file" name="fail_laporan" accept=".pdf" required>
                            <i class="bi bi-cloud-upload file-upload-icon"></i>
                            <p class="file-upload-text mb-0">Klik atau seret fail PDF ke sini</p>
                            <small class="text-muted">Format PDF sahaja, maksimum 10MB</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="catatan" class="form-label">Catatan (Pilihan)</label>
                        <textarea class="form-control" name="catatan" id="catatan" rows="3"
                                  placeholder="Masukkan catatan tambahan jika ada..."></textarea>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-send me-2"></i> Hantar Laporan
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Senarai Laporan Dihantar -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-list-check me-2"></i>
            Senarai Laporan Dihantar
        </h5>
    </div>
    <div class="card-body p-0">
        <?php if (empty($laporanList)): ?>
        <div class="empty-state">
            <i class="bi bi-inbox empty-state-icon"></i>
            <h5>Tiada Laporan</h5>
            <p class="text-muted mb-0">Anda belum menghantar sebarang laporan.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>No. Rujukan</th>
                        <th>Nama Program</th>
                        <th>Peringkat</th>
                        <th>Tarikh Program</th>
                        <th>Tarikh Hantar</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($laporanList as $l): ?>
                    <tr>
                        <td><span class="fw-medium"><?= htmlspecialchars($l['no_rujukan']) ?></span></td>
                        <td class="text-uppercase"><?= htmlspecialchars($l['nama_program']) ?></td>
                        <td>
                            <span class="badge bg-<?= $l['peringkat'] === 'negeri' ? 'primary' : 'secondary' ?>">
                                <?= ucfirst($l['peringkat']) ?>
                            </span>
                        </td>
                        <td>
                            <?= App::formatDate($l['tarikh_mula']) ?>
                            <?php if ($l['tarikh_mula'] !== $l['tarikh_tamat']): ?>
                            - <?= App::formatDate($l['tarikh_tamat']) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= App::formatDateTime($l['created_at']) ?></td>
                        <td>
                            <?php
                            $statusLaporan = [
                                0 => ['label' => 'Dihantar', 'class' => 'primary'],
                                1 => ['label' => 'Diterima PPD', 'class' => 'success'],
                                2 => ['label' => 'Diterima JPN', 'class' => 'success'],
                            ];
                            $st = $statusLaporan[$l['status']] ?? $statusLaporan[0];
                            ?>
                            <span class="badge bg-<?= $st['class'] ?>"><?= $st['label'] ?></span>
                        </td>
                        <td>
                            <a href="<?= App::baseUrl('uploads/' . $l['fail_laporan']) ?>"
                               target="_blank" class="btn btn-sm btn-outline-primary" title="Muat Turun">
                                <i class="bi bi-download"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function selectPermohonan(id, nama) {
    document.getElementById('permohonan_id').value = id;
    document.getElementById('formLaporan').scrollIntoView({ behavior: 'smooth' });
}
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>
