<?php
/**
 * PPD Verification - District Level Programs
 * Verifikasi dan kelulusan permohonan program peringkat daerah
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
        App::redirect('admin/verifikasi-daerah.php');
    }

    $permohonanId = (int)($_POST['permohonan_id'] ?? 0);
    $postAction = $_POST['action'] ?? '';

    // Verify ownership
    $stmt = $db->prepare("
        SELECT p.*, s.ppd FROM permohonan p
        JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
        WHERE p.id = ? AND s.ppd = ? AND p.peringkat = 'daerah'
    ");
    $stmt->execute([$permohonanId, $userPPD]);
    $permohonan = $stmt->fetch();

    if (!$permohonan) {
        App::setFlash('danger', 'Permohonan tidak dijumpai.');
        App::redirect('admin/verifikasi-daerah.php');
    }

    if ($postAction === 'luluskan') {
        $komen = App::sanitize($_POST['komen'] ?? '');

        // Handle surat kelulusan upload
        $suratPath = null;
        if (!empty($_FILES['fail_surat']['name'])) {
            $uploader = new FileUpload('document');
            $suratPath = $uploader->upload($_FILES['fail_surat'], 'surat/ppd');
            if (!$suratPath) {
                App::setFlash('danger', 'Gagal muat naik surat: ' . implode(', ', $uploader->getErrors()));
                App::redirect('admin/verifikasi-daerah.php?action=view&id=' . $permohonanId);
            }
        }

        // Update status
        $stmt = $db->prepare("
            UPDATE permohonan SET
                status = 3,
                ppd_verifikasi_oleh = ?,
                ppd_verifikasi_tarikh = NOW(),
                ppd_komen = ?,
                ppd_fail_surat = COALESCE(?, ppd_fail_surat),
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$userId, $komen, $suratPath, $permohonanId]);

        App::setFlash('success', 'Permohonan berjaya diluluskan.');
        App::redirect('admin/verifikasi-daerah.php');

    } elseif ($postAction === 'tolak') {
        $komen = App::sanitize($_POST['komen'] ?? '');

        if (empty($komen)) {
            App::setFlash('danger', 'Sila masukkan sebab penolakan.');
            App::redirect('admin/verifikasi-daerah.php?action=view&id=' . $permohonanId);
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
        App::redirect('admin/verifikasi-daerah.php');

    } elseif ($postAction === 'surat_keluar') {
        // Generate/upload surat kelulusan
        if (empty($_FILES['fail_surat']['name'])) {
            App::setFlash('danger', 'Sila muat naik surat kelulusan.');
            App::redirect('admin/verifikasi-daerah.php?action=view&id=' . $permohonanId);
        }

        $uploader = new FileUpload('document');
        $suratPath = $uploader->upload($_FILES['fail_surat'], 'surat/ppd');

        if (!$suratPath) {
            App::setFlash('danger', 'Gagal muat naik surat: ' . implode(', ', $uploader->getErrors()));
            App::redirect('admin/verifikasi-daerah.php?action=view&id=' . $permohonanId);
        }

        $stmt = $db->prepare("
            UPDATE permohonan SET
                status = 8,
                ppd_fail_surat = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$suratPath, $permohonanId]);

        App::setFlash('success', 'Surat kelulusan berjaya dimuat naik.');
        App::redirect('admin/verifikasi-daerah.php?action=view&id=' . $permohonanId);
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
        WHERE p.id = ? AND s.ppd = ? AND p.peringkat = 'daerah'
    ");
    $stmt->execute([$id, $userPPD]);
    $permohonan = $stmt->fetch();

    if (!$permohonan) {
        App::setFlash('danger', 'Permohonan tidak dijumpai.');
        App::redirect('admin/verifikasi-daerah.php');
    }
}

if ($action === 'list') {
    // Build filter
    $statusFilter = match($filter) {
        'pending' => 'p.status IN (1, 2)',
        'approved' => 'p.status IN (3, 8, 9)',
        'rejected' => 'p.status = 4',
        default => 'p.status >= 1'
    };

    $sql = "SELECT p.*, s.nama_sekolah, s.ppd
            FROM permohonan p
            JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
            WHERE s.ppd = ? AND p.peringkat = 'daerah' AND $statusFilter
            ORDER BY p.tarikh_hantar DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute([$userPPD]);
    $permohonanList = $stmt->fetchAll();
}

$pageTitle = 'Verifikasi Program Daerah';
$currentPage = 'verifikasi-daerah';
include __DIR__ . '/templates/header.php';
?>

<?php if ($action === 'list'): ?>
<!-- List View -->
<div class="page-header d-flex justify-content-between align-items-center flex-wrap mb-4">
    <div>
        <h1 class="page-title">Verifikasi Program Daerah</h1>
        <p class="page-subtitle mb-0">Permohonan program peringkat daerah dari sekolah di <?= htmlspecialchars($userPPD) ?></p>
    </div>
</div>

<!-- Filter Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'pending' ? 'active' : '' ?>" href="?status=pending">
            <i class="bi bi-hourglass-split me-1"></i> Menunggu Verifikasi
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'approved' ? 'active' : '' ?>" href="?status=approved">
            <i class="bi bi-check-circle me-1"></i> Diluluskan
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
            <p class="text-muted mb-0">Tiada permohonan dalam kategori ini.</p>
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
                        // Check if deadline approaching (within 7 days) and still pending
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
            <li class="breadcrumb-item"><a href="<?= App::baseUrl('admin/verifikasi-daerah.php') ?>">Verifikasi Daerah</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($permohonan['no_rujukan']) ?></li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-start flex-wrap">
        <div>
            <h1 class="page-title text-uppercase"><?= htmlspecialchars($permohonan['nama_program']) ?></h1>
            <p class="page-subtitle mb-0">
                <span class="badge bg-<?= $statusInfo['class'] ?> me-2"><?= $statusInfo['label'] ?></span>
                <?= htmlspecialchars($permohonan['no_rujukan']) ?>
            </p>
        </div>
        <a href="<?= App::baseUrl('admin/verifikasi-daerah.php') ?>" class="btn btn-outline-secondary mt-2 mt-md-0">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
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
                    <div class="col-md-6">
                        <label class="text-muted small">Telefon</label>
                        <p class="mb-0"><?= htmlspecialchars($permohonan['tel_sekolah'] ?: '-') ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Email</label>
                        <p class="mb-0"><?= htmlspecialchars($permohonan['email_sekolah'] ?: '-') ?></p>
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
                        <p class="mb-0"><span class="badge bg-secondary">Peringkat Daerah</span></p>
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
                    <div class="col-12">
                        <label class="text-muted small">Kategori Sekolah Peserta</label>
                        <p class="mb-0">
                            <?php
                            $kategori = json_decode($permohonan['kategori_peserta'], true) ?: [];
                            foreach ($kategori as $k):
                            ?>
                            <span class="badge bg-light text-dark me-1"><?= App::config('kategori_sekolah.' . $k) ?></span>
                            <?php endforeach; ?>
                        </p>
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

        <!-- Maklumat Pemohon -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-people me-2"></i>Maklumat Pemohon</h5>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <h6 class="text-muted mb-3">Pengetua / Guru Besar</h6>
                            <p class="fw-medium mb-1"><?= htmlspecialchars($permohonan['nama_pengetua']) ?></p>
                            <p class="small mb-1"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($permohonan['telefon_pengetua']) ?></p>
                            <p class="small mb-0"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($permohonan['email_pengetua']) ?></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <h6 class="text-muted mb-3">GPK Kokurikulum</h6>
                            <p class="fw-medium mb-1"><?= htmlspecialchars($permohonan['nama_gpk']) ?></p>
                            <p class="small mb-1"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($permohonan['telefon_gpk']) ?></p>
                            <p class="small mb-0"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($permohonan['email_gpk']) ?></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <h6 class="text-muted mb-3">Guru Penyelaras</h6>
                            <p class="fw-medium mb-1"><?= htmlspecialchars($permohonan['nama_penyelaras']) ?></p>
                            <p class="small mb-1"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($permohonan['telefon_penyelaras']) ?></p>
                            <p class="small mb-0"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($permohonan['email_penyelaras']) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dokumen -->
        <div class="card mb-4">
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
            <div class="card-header bg-warning text-dark">
                <h5 class="card-title mb-0"><i class="bi bi-check2-square me-2"></i>Tindakan Verifikasi</h5>
            </div>
            <div class="card-body">
                <!-- Approve Form -->
                <form method="POST" enctype="multipart/form-data" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                    <input type="hidden" name="permohonan_id" value="<?= $permohonan['id'] ?>">
                    <input type="hidden" name="action" value="luluskan">

                    <div class="mb-3">
                        <label class="form-label">Komen (Pilihan)</label>
                        <textarea class="form-control" name="komen" rows="2" placeholder="Masukkan komen kelulusan..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Surat Kelulusan (PDF)</label>
                        <input type="file" class="form-control" name="fail_surat" accept=".pdf">
                        <div class="form-text">Boleh dimuat naik sekarang atau kemudian</div>
                    </div>

                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-check-lg me-2"></i> Luluskan Permohonan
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

        <!-- Upload Surat Kelulusan (for approved but no letter yet) -->
        <?php if ($permohonan['status'] == 3 && empty($permohonan['ppd_fail_surat'])): ?>
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0"><i class="bi bi-envelope-paper me-2"></i>Surat Kelulusan</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                    <input type="hidden" name="permohonan_id" value="<?= $permohonan['id'] ?>">
                    <input type="hidden" name="action" value="surat_keluar">

                    <div class="mb-3">
                        <label class="form-label">Muat Naik Surat Kelulusan <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="fail_surat" accept=".pdf" required>
                    </div>

                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-upload me-2"></i> Muat Naik Surat
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Status Info -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-info-circle me-2"></i>Status Permohonan</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item">
                        <strong>Permohonan Dihantar</strong>
                        <p class="text-muted small mb-0"><?= App::formatDateTime($permohonan['tarikh_hantar']) ?></p>
                    </div>

                    <?php if ($permohonan['ppd_verifikasi_tarikh']): ?>
                    <div class="timeline-item">
                        <strong><?= $permohonan['status'] == 4 ? 'Ditolak PPD' : 'Diluluskan PPD' ?></strong>
                        <p class="text-muted small mb-0"><?= App::formatDateTime($permohonan['ppd_verifikasi_tarikh']) ?></p>
                        <?php if ($permohonan['ppd_komen']): ?>
                        <p class="small mt-1 mb-0 fst-italic">"<?= htmlspecialchars($permohonan['ppd_komen']) ?>"</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Surat Kelulusan Download -->
        <?php if (!empty($permohonan['ppd_fail_surat'])): ?>
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0"><i class="bi bi-envelope-paper me-2"></i>Surat Kelulusan</h5>
            </div>
            <div class="card-body text-center">
                <i class="bi bi-file-earmark-pdf text-danger fs-1 mb-3"></i>
                <p class="mb-3">Surat kelulusan telah dijana</p>
                <a href="<?= App::baseUrl('uploads/' . $permohonan['ppd_fail_surat']) ?>"
                   target="_blank" class="btn btn-success">
                    <i class="bi bi-download me-2"></i> Muat Turun Surat
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<!-- Document Preview Modal with Checklist -->
<div class="modal fade" id="documentPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="documentPreviewTitle">Pratonton Dokumen</h5>
                <div class="ms-auto me-3">
                    <a href="#" id="documentDownloadBtn" class="btn btn-sm btn-primary" download>
                        <i class="bi bi-download me-1"></i> Muat Turun
                    </a>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="row g-0 h-100">
                    <!-- Document Preview Area -->
                    <div id="documentPreviewCol" class="col-12 col-lg-8 h-100">
                        <div id="documentPreviewContent" class="w-100 h-100"></div>
                    </div>
                    <!-- Checklist Panel (only for Kertas Kerja) -->
                    <div id="checklistPanel" class="col-12 col-lg-4 border-start bg-light d-none" style="overflow-y: auto; max-height: calc(100vh - 120px);">
                        <div class="p-3">
                            <h6 class="mb-3"><i class="bi bi-check2-square text-info me-2"></i>Semakan Kertas Kerja</h6>
                            <p class="text-muted small mb-3">Tandakan item yang lengkap dalam Kertas Kerja:</p>

                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_0">
                                <label class="form-check-label small" for="chk_0"><span class="badge bg-secondary me-1">1</span> Muka Hadapan (nama program, tarikh, lokasi, anjuran)</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_1">
                                <label class="form-check-label small" for="chk_1"><span class="badge bg-secondary me-1">2</span> Pendahuluan</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_2">
                                <label class="form-check-label small" for="chk_2"><span class="badge bg-secondary me-1">3</span> Kaedah Pelaksanaan</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_3">
                                <label class="form-check-label small" for="chk_3"><span class="badge bg-secondary me-1">4</span> Sasaran Penyertaan</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_4">
                                <label class="form-check-label small" for="chk_4"><span class="badge bg-secondary me-1">5</span> Objektif</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_5">
                                <label class="form-check-label small" for="chk_5"><span class="badge bg-secondary me-1">6</span> Strategi Pelaksanaan</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_6">
                                <label class="form-check-label small" for="chk_6"><span class="badge bg-secondary me-1">7</span> Implikasi Kewangan</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_7">
                                <label class="form-check-label small" for="chk_7"><span class="badge bg-secondary me-1">8</span> Syarat-syarat Pertandingan / Penyertaan</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_8">
                                <label class="form-check-label small" for="chk_8"><span class="badge bg-secondary me-1">9</span> Jawatankuasa Program</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_9">
                                <label class="form-check-label small" for="chk_9"><span class="badge bg-secondary me-1">10</span> Cadangan Lantikan / Tugas AJK</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_10">
                                <label class="form-check-label small" for="chk_10"><span class="badge bg-secondary me-1">11</span> Rubrik Pemarkahan</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_11">
                                <label class="form-check-label small" for="chk_11"><span class="badge bg-secondary me-1">12</span> Kaedah Pengukuran Keberhasilan</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_12">
                                <label class="form-check-label small" for="chk_12"><span class="badge bg-secondary me-1">13</span> Pelan Pengurusan Risiko</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_13">
                                <label class="form-check-label small" for="chk_13"><span class="badge bg-secondary me-1">14</span> Penutup</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input checklist-item" type="checkbox" id="chk_14">
                                <label class="form-check-label small" for="chk_14"><span class="badge bg-secondary me-1">15</span> Pengesahan</label>
                            </div>

                            <hr>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <span class="text-muted small">Lengkap:</span>
                                    <strong id="checklistCount">0</strong> / 15
                                </div>
                                <div id="checklistStatus">
                                    <span class="badge bg-secondary"><i class="bi bi-hourglass-split me-1"></i>Belum Disemak</span>
                                </div>
                            </div>

                            <!-- Selesai Semakan Button -->
                            <button type="button" id="btnSelesaiSemakan" class="btn btn-info w-100 mb-2">
                                <i class="bi bi-check2-all me-1"></i> Selesai Semakan
                            </button>
                            <div class="mt-2">
                                <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Klik butang di atas untuk memasukkan item tidak lengkap ke ruangan komen.</small>
                            </div>
                        </div>
                    </div>
                </div>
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
    const checklistPanel = document.getElementById('checklistPanel');
    const previewCol = document.getElementById('documentPreviewCol');

    // Show checklist only for Kertas Kerja
    const isKertasKerja = title === 'Kertas Kerja';

    if (isKertasKerja) {
        checklistPanel.classList.remove('d-none');
        previewCol.classList.remove('col-lg-12');
        previewCol.classList.add('col-lg-8');
    } else {
        checklistPanel.classList.add('d-none');
        previewCol.classList.remove('col-lg-8');
        previewCol.classList.add('col-lg-12');
    }

    if (type === 'pdf') {
        container.innerHTML = `<iframe src="${url}" class="w-100" style="height: calc(100vh - 60px); border: none;"></iframe>`;
    } else if (type === 'image') {
        container.innerHTML = `<div class="d-flex align-items-center justify-content-center h-100 bg-dark"><img src="${url}" class="img-fluid" style="max-height: calc(100vh - 80px);"></div>`;
    } else {
        container.innerHTML = `<div class="d-flex flex-column align-items-center justify-content-center h-100 p-5">
            <i class="bi bi-file-earmark fs-1 text-muted mb-3"></i>
            <p class="text-muted">Pratonton tidak tersedia untuk jenis fail ini.</p>
            <a href="${url}" class="btn btn-primary" download><i class="bi bi-download me-1"></i> Muat Turun</a>
        </div>`;
    }

    modal.show();
}

// Checklist Kertas Kerja functionality
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.checklist-item');
    const countEl = document.getElementById('checklistCount');
    const statusEl = document.getElementById('checklistStatus');
    const totalItems = 15;

    // Checklist item labels
    const checklistLabels = [
        'Muka Hadapan (nama program, tarikh, lokasi, anjuran)',
        'Pendahuluan',
        'Kaedah Pelaksanaan',
        'Sasaran Penyertaan',
        'Objektif',
        'Strategi Pelaksanaan',
        'Implikasi Kewangan',
        'Syarat-syarat Pertandingan / Penyertaan',
        'Jawatankuasa Program',
        'Cadangan Lantikan / Tugas AJK',
        'Rubrik Pemarkahan',
        'Kaedah Pengukuran Keberhasilan',
        'Pelan Pengurusan Risiko',
        'Penutup',
        'Pengesahan'
    ];

    function updateChecklistStatus() {
        const checked = document.querySelectorAll('.checklist-item:checked').length;
        if (countEl) countEl.textContent = checked;

        if (statusEl) {
            if (checked === totalItems) {
                statusEl.innerHTML = '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Lengkap</span>';
            } else if (checked > 0) {
                statusEl.innerHTML = '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Tidak Lengkap (' + (totalItems - checked) + ' item)</span>';
            } else {
                statusEl.innerHTML = '<span class="badge bg-secondary"><i class="bi bi-hourglass-split me-1"></i>Belum Disemak</span>';
            }
        }
    }

    checkboxes.forEach(function(cb) {
        cb.addEventListener('change', updateChecklistStatus);
    });

    // Selesai Semakan button handler
    const btnSelesai = document.getElementById('btnSelesaiSemakan');
    if (btnSelesai) {
        btnSelesai.addEventListener('click', function() {
            const uncheckedItems = [];
            checkboxes.forEach(function(cb, index) {
                if (!cb.checked) {
                    uncheckedItems.push((index + 1) + '. ' + checklistLabels[index]);
                }
            });

            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('documentPreviewModal'));
            if (modal) modal.hide();

            // Find the rejection textarea
            const tolakTextarea = document.querySelector('form input[name="action"][value="tolak"]');
            if (tolakTextarea) {
                const form = tolakTextarea.closest('form');
                const komenTextarea = form.querySelector('textarea[name="komen"]');

                if (komenTextarea) {
                    if (uncheckedItems.length > 0) {
                        const existingText = komenTextarea.value.trim();
                        const newText = 'Kertas Kerja tidak lengkap. Item yang tiada/tidak lengkap:\\n' + uncheckedItems.join('\\n');
                        komenTextarea.value = existingText ? existingText + '\\n\\n' + newText : newText;

                        // Scroll to the form section
                        komenTextarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        komenTextarea.focus();

                        // Show alert
                        alert('Semakan selesai. ' + uncheckedItems.length + ' item tidak lengkap telah dimasukkan ke ruangan sebab penolakan. Anda boleh edit sebelum menghantar keputusan.');
                    } else {
                        alert('Semakan selesai. Semua item dalam Kertas Kerja adalah lengkap!');
                    }
                }
            }
        });
    }
});
</script>
JS;
?>

<?php include __DIR__ . '/templates/footer.php'; ?>
