<?php
/**
 * PPD Verification - State Level Programs
 * Verifikasi dan surat sokongan untuk program peringkat negeri
 */

require_once __DIR__ . '/bootstrap-ppd.php';

use Core\App;
use Core\Auth;
use Core\Database;
use Core\FileUpload;

Auth::requirePPD();

$db = Database::getInstance();
$userPPD = App::user('ppd');
$userId = App::user('id');
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        App::setFlash('danger', 'Sesi tamat tempoh.');
        App::redirect('admin/verifikasi-negeri.php');
    }

    $permohonanId = (int)($_POST['permohonan_id'] ?? 0);
    $postAction = $_POST['action'] ?? '';

    // Verify ownership
    $stmt = $db->prepare("
        SELECT p.*, s.ppd FROM permohonan p
        JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
        WHERE p.id = ? AND s.ppd = ? AND p.peringkat = 'negeri'
    ");
    $stmt->execute([$permohonanId, $userPPD]);
    $permohonan = $stmt->fetch();

    if (!$permohonan) {
        App::setFlash('danger', 'Permohonan tidak dijumpai.');
        App::redirect('admin/verifikasi-negeri.php');
    }

    if ($postAction === 'sokong') {
        // PPD supports and forwards to JPN
        $komen = App::sanitize($_POST['komen'] ?? '');

        // Handle surat sokongan upload
        if (empty($_FILES['fail_surat']['name'])) {
            App::setFlash('danger', 'Sila muat naik surat sokongan PPD.');
            App::redirect('admin/verifikasi-negeri.php?action=view&id=' . $permohonanId);
        }

        $uploader = new FileUpload('document');
        $suratPath = $uploader->upload($_FILES['fail_surat'], 'surat/ppd');
        if (!$suratPath) {
            App::setFlash('danger', 'Gagal muat naik surat: ' . implode(', ', $uploader->getErrors()));
            App::redirect('admin/verifikasi-negeri.php?action=view&id=' . $permohonanId);
        }

        // Update status to "Semakan JPN"
        $stmt = $db->prepare("
            UPDATE permohonan SET
                status = 5,
                ppd_verifikasi_oleh = ?,
                ppd_verifikasi_tarikh = NOW(),
                ppd_komen = ?,
                ppd_fail_surat = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$userId, $komen, $suratPath, $permohonanId]);

        App::setFlash('success', 'Permohonan berjaya disokong dan dihantar ke JPN.');
        App::redirect('admin/verifikasi-negeri.php');

    } elseif ($postAction === 'tolak') {
        $komen = App::sanitize($_POST['komen'] ?? '');

        if (empty($komen)) {
            App::setFlash('danger', 'Sila masukkan sebab penolakan.');
            App::redirect('admin/verifikasi-negeri.php?action=view&id=' . $permohonanId);
        }

        $stmt = $db->prepare("
            UPDATE permohonan SET
                status = 4,
                ppd_verifikasi_oleh = ?,
                ppd_verifikasi_tarikh = NOW(),
                ppd_komen = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$userId, $komen, $permohonanId]);

        App::setFlash('warning', 'Permohonan telah ditolak.');
        App::redirect('admin/verifikasi-negeri.php');
    }
}

// Get data based on action
$permohonan = null;
$permohonanList = [];
$filter = $_GET['status'] ?? 'pending';

if ($action === 'view' && $id > 0) {
    $stmt = $db->prepare("
        SELECT p.*, s.nama_sekolah, s.ppd, s.alamat, s.telefon as tel_sekolah, s.email as email_sekolah
        FROM permohonan p
        JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
        WHERE p.id = ? AND s.ppd = ? AND p.peringkat = 'negeri'
    ");
    $stmt->execute([$id, $userPPD]);
    $permohonan = $stmt->fetch();

    if (!$permohonan) {
        App::setFlash('danger', 'Permohonan tidak dijumpai.');
        App::redirect('admin/verifikasi-negeri.php');
    }
}

if ($action === 'list') {
    $statusFilter = match($filter) {
        'pending' => 'p.status IN (1, 2)',
        'forwarded' => 'p.status IN (5, 6, 8, 9)',
        'rejected' => 'p.status IN (4, 7)',
        default => 'p.status >= 1'
    };

    $sql = "SELECT p.*, s.nama_sekolah, s.ppd
            FROM permohonan p
            JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
            WHERE s.ppd = ? AND p.peringkat = 'negeri' AND $statusFilter
            ORDER BY p.tarikh_hantar DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute([$userPPD]);
    $permohonanList = $stmt->fetchAll();
}

$pageTitle = 'Verifikasi Program Negeri';
$currentPage = 'verifikasi-negeri';
include __DIR__ . '/templates/header.php';
?>

<?php if ($action === 'list'): ?>
<!-- List View -->
<div class="page-header d-flex justify-content-between align-items-center flex-wrap mb-4">
    <div>
        <h1 class="page-title">Verifikasi Program Negeri</h1>
        <p class="page-subtitle mb-0">
            Permohonan program peringkat negeri - PPD perlu menyokong sebelum dihantar ke JPN
        </p>
    </div>
</div>

<!-- Filter Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'pending' ? 'active' : '' ?>" href="?status=pending">
            <i class="bi bi-hourglass-split me-1"></i> Menunggu Sokongan
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'forwarded' ? 'active' : '' ?>" href="?status=forwarded">
            <i class="bi bi-send me-1"></i> Dihantar ke JPN
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'rejected' ? 'active' : '' ?>" href="?status=rejected">
            <i class="bi bi-x-circle me-1"></i> Ditolak
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'all' ? 'active' : '' ?>" href="?status=all">
            <i class="bi bi-list me-1"></i> Semua
        </a>
    </li>
</ul>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($permohonanList)): ?>
        <div class="empty-state py-5">
            <i class="bi bi-inbox empty-state-icon"></i>
            <h5>Tiada Permohonan</h5>
            <p class="text-muted mb-0">Tiada permohonan program negeri dalam kategori ini.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:120px">No. Rujukan</th>
                        <th style="min-width:200px">Sekolah</th>
                        <th style="min-width:250px">Nama Program</th>
                        <th style="min-width:130px">Tarikh Mula</th>
                        <th style="min-width:100px">Status</th>
                        <th style="width:100px"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($permohonanList as $p):
                        $statusInfo = App::getStatus($p['status']);
                        $tarikhMula = strtotime($p['tarikh_mula']);
                        $today = strtotime('today');
                        $daysUntil = floor(($tarikhMula - $today) / 86400);
                        $isUrgent = ($p['status'] <= 2) && ($daysUntil >= 0 && $daysUntil <= 7);
                        $isOverdue = ($p['status'] <= 2) && ($daysUntil < 0);
                    ?>
                    <tr class="<?= $isOverdue ? 'table-danger' : ($isUrgent ? 'table-warning' : '') ?>">
                        <td>
                            <span class="fw-medium"><?= htmlspecialchars($p['no_rujukan']) ?></span>
                            <?php if ($isOverdue): ?>
                            <br><span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i>Sudah Lepas</span>
                            <?php elseif ($isUrgent): ?>
                            <br><span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i><?= $daysUntil ?> hari lagi</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-medium"><?= htmlspecialchars($p['nama_sekolah']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($p['kod_sekolah']) ?></small>
                        </td>
                        <td>
                            <div class="fw-medium text-uppercase"><?= htmlspecialchars($p['nama_program']) ?></div>
                            <?php if ($p['tarikh_mula'] !== $p['tarikh_tamat']): ?>
                            <small class="text-muted"><?= App::formatDate($p['tarikh_mula']) ?> - <?= App::formatDate($p['tarikh_tamat']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-medium"><?= App::formatDate($p['tarikh_mula'], 'd M Y') ?></div>
                            <small class="text-muted">Hantar: <?= App::formatDate($p['tarikh_hantar'], 'd/m/Y') ?></small>
                        </td>
                        <td>
                            <span class="badge bg-<?= $statusInfo['class'] ?>">
                                <?= $statusInfo['label'] ?>
                            </span>
                        </td>
                        <td>
                            <a href="?action=view&id=<?= $p['id'] ?>" class="btn btn-sm btn-primary">
                                <i class="bi bi-eye me-1"></i>
                                <?= $p['status'] <= 2 ? 'Semak' : 'Lihat' ?>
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

<?php else: ?>
<!-- View Single Permohonan -->
<?php $statusInfo = App::getStatus($permohonan['status']); ?>

<div class="page-header mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
            <li class="breadcrumb-item"><a href="<?= App::baseUrl('admin/verifikasi-negeri.php') ?>">Verifikasi Negeri</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($permohonan['no_rujukan']) ?></li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-start flex-wrap">
        <div>
            <h1 class="page-title text-uppercase"><?= htmlspecialchars($permohonan['nama_program']) ?></h1>
            <p class="page-subtitle mb-0">
                <span class="badge bg-primary me-2">Peringkat Negeri</span>
                <span class="badge bg-<?= $statusInfo['class'] ?> me-2"><?= $statusInfo['label'] ?></span>
                <?= htmlspecialchars($permohonan['no_rujukan']) ?>
            </p>
        </div>
        <a href="<?= App::baseUrl('admin/verifikasi-negeri.php') ?>" class="btn btn-outline-secondary mt-2 mt-md-0">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Alert for State Level -->
        <div class="alert alert-info mb-4">
            <i class="bi bi-info-circle me-2"></i>
            <strong>Program Peringkat Negeri:</strong> PPD perlu menyokong permohonan ini dengan surat sokongan sebelum dihantar ke JPN untuk kelulusan.
        </div>

        <!-- Maklumat Sekolah -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0"><i class="bi bi-building me-2"></i>Maklumat Sekolah</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Nama Sekolah</label>
                        <p class="mb-0 fw-medium"><?= htmlspecialchars($permohonan['nama_sekolah']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Kod Sekolah</label>
                        <p class="mb-0 fw-medium"><?= htmlspecialchars($permohonan['kod_sekolah']) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Maklumat Program -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-calendar-event me-2"></i>Maklumat Program</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Peringkat</label>
                        <p class="mb-0"><span class="badge bg-primary">Peringkat Negeri</span></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Kaedah Program</label>
                        <p class="mb-0 fw-medium"><?= App::config('kaedah.' . $permohonan['kaedah']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Tarikh Mula</label>
                        <p class="mb-0 fw-medium"><?= App::formatDate($permohonan['tarikh_mula'], 'd F Y') ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Tarikh Tamat</label>
                        <p class="mb-0 fw-medium"><?= App::formatDate($permohonan['tarikh_tamat'], 'd F Y') ?></p>
                    </div>
                    <div class="col-12">
                        <label class="text-muted small">Tempat Program</label>
                        <p class="mb-0 fw-medium"><?= htmlspecialchars($permohonan['tempat']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Penganjur Utama</label>
                        <p class="mb-0 fw-medium"><?= htmlspecialchars($permohonan['penganjur_utama']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Penganjur Bersama</label>
                        <p class="mb-0 fw-medium"><?= htmlspecialchars($permohonan['penganjur_bersama'] ?: '-') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dokumen -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-folder me-2"></i>Dokumen Lampiran</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php
                    $docs = [
                        'fail_kertas_kerja' => 'Kertas Kerja',
                        'fail_template_sijil' => 'Template Sijil',
                        'fail_poster' => 'Poster Program'
                    ];
                    foreach ($docs as $field => $label):
                        $fileUrl = !empty($permohonan[$field]) ? App::uploadUrl($permohonan[$field]) : '';
                        $fileExt = !empty($permohonan[$field]) ? strtolower(pathinfo($permohonan[$field], PATHINFO_EXTENSION)) : '';
                        $isPdf = $fileExt === 'pdf';
                        $isImage = in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif']);
                    ?>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center h-100">
                            <?php if (!empty($permohonan[$field])): ?>
                            <i class="bi bi-file-earmark-<?= $isPdf ? 'pdf text-danger' : ($isImage ? 'image text-primary' : 'text-secondary') ?> fs-1 mb-2"></i>
                            <p class="mb-2 small fw-medium"><?= $label ?></p>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" onclick="previewDocument('<?= $fileUrl ?>', '<?= $label ?>', '<?= $isPdf ? 'pdf' : ($isImage ? 'image' : 'other') ?>')">
                                    <i class="bi bi-eye"></i> Lihat
                                </button>
                                <a href="<?= $fileUrl ?>" download class="btn btn-outline-secondary">
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                            <?php else: ?>
                            <i class="bi bi-file-earmark text-muted fs-1 mb-2"></i>
                            <p class="mb-0 small text-muted"><?= $label ?><br>Tidak dimuat naik</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Verification Actions -->
        <?php if ($permohonan['status'] <= 2): ?>
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0"><i class="bi bi-send me-2"></i>Sokong & Hantar ke JPN</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                    <input type="hidden" name="permohonan_id" value="<?= $permohonan['id'] ?>">
                    <input type="hidden" name="action" value="sokong">

                    <div class="mb-3">
                        <label class="form-label">Komen Sokongan</label>
                        <textarea class="form-control" name="komen" rows="2" placeholder="Masukkan komen sokongan..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Surat Sokongan PPD <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="fail_surat" accept=".pdf" required>
                        <div class="form-text">Surat sokongan PPD ke JPN (PDF)</div>
                    </div>

                    <button type="submit" class="btn btn-info w-100 text-white">
                        <i class="bi bi-send me-2"></i> Sokong & Hantar ke JPN
                    </button>
                </form>

                <hr>

                <!-- Reject Form -->
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                    <input type="hidden" name="permohonan_id" value="<?= $permohonan['id'] ?>">
                    <input type="hidden" name="action" value="tolak">

                    <div class="mb-3">
                        <label class="form-label">Sebab Penolakan <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="komen" rows="2" placeholder="Masukkan sebab penolakan..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-danger w-100" onclick="return confirm('Adakah anda pasti untuk menolak permohonan ini?')">
                        <i class="bi bi-x-lg me-2"></i> Tolak Permohonan
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Status Timeline -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-clock-history me-2"></i>Status Permohonan</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item">
                        <strong>Permohonan Dihantar</strong>
                        <p class="text-muted small mb-0"><?= App::formatDateTime($permohonan['tarikh_hantar']) ?></p>
                    </div>

                    <?php if ($permohonan['ppd_verifikasi_tarikh']): ?>
                    <div class="timeline-item">
                        <strong><?= $permohonan['status'] == 4 ? 'Ditolak PPD' : 'Disokong PPD' ?></strong>
                        <p class="text-muted small mb-0"><?= App::formatDateTime($permohonan['ppd_verifikasi_tarikh']) ?></p>
                        <?php if ($permohonan['ppd_komen']): ?>
                        <p class="small mt-1 mb-0 fst-italic">"<?= htmlspecialchars($permohonan['ppd_komen']) ?>"</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($permohonan['jpn_verifikasi_tarikh']): ?>
                    <div class="timeline-item">
                        <strong><?= $permohonan['status'] == 7 ? 'Ditolak JPN' : 'Diluluskan JPN' ?></strong>
                        <p class="text-muted small mb-0"><?= App::formatDateTime($permohonan['jpn_verifikasi_tarikh']) ?></p>
                        <?php if ($permohonan['jpn_komen']): ?>
                        <p class="small mt-1 mb-0 fst-italic">"<?= htmlspecialchars($permohonan['jpn_komen']) ?>"</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Surat Downloads -->
        <?php if (!empty($permohonan['ppd_fail_surat']) || !empty($permohonan['jpn_fail_surat'])): ?>
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0"><i class="bi bi-envelope-paper me-2"></i>Surat</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($permohonan['ppd_fail_surat'])): ?>
                <a href="<?= App::baseUrl('uploads/' . $permohonan['ppd_fail_surat']) ?>"
                   target="_blank" class="btn btn-outline-success w-100 mb-2">
                    <i class="bi bi-download me-2"></i> Surat Sokongan PPD
                </a>
                <?php endif; ?>
                <?php if (!empty($permohonan['jpn_fail_surat'])): ?>
                <a href="<?= App::baseUrl('uploads/' . $permohonan['jpn_fail_surat']) ?>"
                   target="_blank" class="btn btn-success w-100">
                    <i class="bi bi-download me-2"></i> Surat Kelulusan JPN
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<!-- Document Preview Modal -->
<div class="modal fade" id="documentPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="documentPreviewTitle">Pratonton Dokumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" style="min-height: 70vh;">
                <div id="documentPreviewContent" class="w-100 h-100"></div>
            </div>
            <div class="modal-footer">
                <a href="#" id="documentDownloadBtn" class="btn btn-primary" download>
                    <i class="bi bi-download me-1"></i> Muat Turun
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php
$pageScripts = <<<'JS'
<script>
function previewDocument(url, title, type) {
    const modal = new bootstrap.Modal(document.getElementById('documentPreviewModal'));
    document.getElementById('documentPreviewTitle').textContent = title;
    document.getElementById('documentDownloadBtn').href = url;

    const container = document.getElementById('documentPreviewContent');

    if (type === 'pdf') {
        container.innerHTML = `<iframe src="${url}" class="w-100" style="height: 70vh; border: none;"></iframe>`;
    } else if (type === 'image') {
        container.innerHTML = `<div class="d-flex align-items-center justify-content-center h-100 bg-dark"><img src="${url}" class="img-fluid" style="max-height: 70vh;"></div>`;
    } else {
        container.innerHTML = `<div class="d-flex flex-column align-items-center justify-content-center h-100 p-5">
            <i class="bi bi-file-earmark fs-1 text-muted mb-3"></i>
            <p class="text-muted">Pratonton tidak tersedia untuk jenis fail ini.</p>
            <a href="${url}" class="btn btn-primary" download><i class="bi bi-download me-1"></i> Muat Turun</a>
        </div>`;
    }

    modal.show();
}
</script>
JS;
?>

<?php include __DIR__ . '/templates/footer.php'; ?>
