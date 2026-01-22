<?php
/**
 * JPN Verification Page for State-level Programs
 * JPN can approve/reject programs that have been supported by PPD
 */

require_once __DIR__ . '/bootstrap-jpn.php';

use Core\App;
use Core\Auth;
use Core\Database;
use Core\FileUpload;

Auth::requireJPN();

$db = Database::getInstance();
$currentPage = 'jpn-verifikasi';
$pageTitle = 'Verifikasi Program Negeri';

// Get PPD list for filter
$ppdList = App::config('ppd_list');

// Get filter parameters
$filterPPD = $_GET['ppd'] ?? '';
$filterStatus = $_GET['status'] ?? '5'; // Default: Dalam Semakan JPN
$search = trim($_GET['search'] ?? '');

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $permohonanId = (int)($_POST['permohonan_id'] ?? 0);

    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        App::setFlash('danger', 'Sesi tamat tempoh. Sila cuba lagi.');
        App::redirect('admin/jpn-verifikasi.php');
    }

    // Get application details
    $stmt = $db->prepare("
        SELECT p.*, s.nama_sekolah, s.ppd
        FROM permohonan p
        JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
        WHERE p.id = ? AND p.peringkat = 'negeri' AND p.status = 5
    ");
    $stmt->execute([$permohonanId]);
    $permohonan = $stmt->fetch();

    if (!$permohonan) {
        App::setFlash('danger', 'Permohonan tidak dijumpai atau tidak layak untuk tindakan ini.');
        App::redirect('admin/jpn-verifikasi.php');
    }

    if ($action === 'approve') {
        // Handle file upload for approval letter
        $failSurat = null;

        if (!empty($_FILES['fail_surat']['name'])) {
            $uploader = new FileUpload('document');
            $failSurat = $uploader->upload($_FILES['fail_surat'], 'surat/jpn');

            if (!$failSurat) {
                App::setFlash('danger', 'Gagal muat naik fail: ' . implode(', ', $uploader->getErrors()));
                App::redirect('admin/jpn-verifikasi.php');
            }
        }

        $catatan = trim($_POST['catatan'] ?? '');

        // Update status to approved
        $stmt = $db->prepare("
            UPDATE permohonan SET
                status = 6,
                jpn_verifikasi_tarikh = NOW(),
                jpn_verifikasi_oleh = ?,
                jpn_komen = ?,
                jpn_fail_surat = COALESCE(?, jpn_fail_surat),
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            App::user('id'),
            $catatan,
            $failSurat,
            $permohonanId
        ]);

        App::setFlash('success', 'Permohonan telah diluluskan oleh JPN.');

    } elseif ($action === 'reject') {
        $sebabTolak = trim($_POST['sebab_tolak'] ?? '');

        if (empty($sebabTolak)) {
            App::setFlash('danger', 'Sila nyatakan sebab penolakan.');
            App::redirect('admin/jpn-verifikasi.php');
        }

        // Update status to rejected
        $stmt = $db->prepare("
            UPDATE permohonan SET
                status = 7,
                jpn_verifikasi_tarikh = NOW(),
                jpn_verifikasi_oleh = ?,
                jpn_komen = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            App::user('id'),
            $sebabTolak,
            $permohonanId
        ]);

        App::setFlash('warning', 'Permohonan telah ditolak.');
    }

    App::redirect('admin/jpn-verifikasi.php');
}

// Build query for applications
$where = ["p.peringkat = 'negeri'"];
$params = [];

if ($filterStatus !== '') {
    $where[] = "p.status = ?";
    $params[] = (int)$filterStatus;
} else {
    // Show relevant statuses for JPN
    $where[] = "p.status IN (5, 6, 7)";
}

if ($filterPPD !== '') {
    $where[] = "s.ppd = ?";
    $params[] = $filterPPD;
}

if ($search !== '') {
    $where[] = "(p.nama_program LIKE ? OR s.nama_sekolah LIKE ? OR p.no_rujukan LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = implode(' AND ', $where);

// Get statistics
$statsQuery = "
    SELECT
        COUNT(CASE WHEN p.status = 5 THEN 1 END) as pending,
        COUNT(CASE WHEN p.status = 6 THEN 1 END) as approved,
        COUNT(CASE WHEN p.status = 7 THEN 1 END) as rejected
    FROM permohonan p
    JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
    WHERE p.peringkat = 'negeri' AND p.status IN (5, 6, 7)
";
$stats = $db->query($statsQuery)->fetch();

// Get applications with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$countStmt = $db->prepare("
    SELECT COUNT(*) FROM permohonan p
    JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
    WHERE {$whereClause}
");
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

$stmt = $db->prepare("
    SELECT p.*, s.nama_sekolah, s.ppd,
           u_ppd.nama as ppd_pegawai
    FROM permohonan p
    JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
    LEFT JOIN users u_ppd ON p.ppd_verifikasi_oleh = u_ppd.id
    WHERE {$whereClause}
    ORDER BY
        CASE WHEN p.status = 5 THEN 0 ELSE 1 END,
        p.ppd_verifikasi_tarikh DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

require_once __DIR__ . '/templates/header-jpn.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Verifikasi Program Negeri</h4>
        <p class="text-muted mb-0">Semak dan luluskan permohonan program peringkat negeri</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-warning bg-opacity-10">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-warning bg-opacity-25 p-3 me-3">
                        <i class="bi bi-hourglass-split text-warning fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Menunggu Kelulusan</div>
                        <div class="fs-4 fw-bold text-warning"><?= $stats['pending'] ?? 0 ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-success bg-opacity-10">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success bg-opacity-25 p-3 me-3">
                        <i class="bi bi-check-circle text-success fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Diluluskan</div>
                        <div class="fs-4 fw-bold text-success"><?= $stats['approved'] ?? 0 ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-danger bg-opacity-10">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-danger bg-opacity-25 p-3 me-3">
                        <i class="bi bi-x-circle text-danger fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Ditolak</div>
                        <div class="fs-4 fw-bold text-danger"><?= $stats['rejected'] ?? 0 ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">PPD</label>
                <select name="ppd" class="form-select">
                    <option value="">Semua PPD</option>
                    <?php foreach ($ppdList as $ppd): ?>
                    <option value="<?= htmlspecialchars($ppd) ?>" <?= $filterPPD === $ppd ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ppd) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="5" <?= $filterStatus === '5' ? 'selected' : '' ?>>Menunggu Kelulusan JPN</option>
                    <option value="6" <?= $filterStatus === '6' ? 'selected' : '' ?>>Diluluskan</option>
                    <option value="7" <?= $filterStatus === '7' ? 'selected' : '' ?>>Ditolak</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Carian</label>
                <input type="text" name="search" class="form-control" placeholder="Nama program / Sekolah / No. Rujukan" value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Applications List -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <div class="d-flex justify-content-between align-items-center">
            <h6 class="mb-0">
                <i class="bi bi-list-ul me-2"></i>
                Senarai Permohonan (<?= $totalRecords ?>)
            </h6>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($applications)): ?>
        <div class="text-center py-5">
            <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
            <p class="text-muted mt-3">Tiada permohonan dijumpai</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:120px">No. Rujukan</th>
                        <th style="min-width:200px">Sekolah</th>
                        <th style="min-width:100px">PPD</th>
                        <th style="min-width:250px">Nama Program</th>
                        <th style="min-width:130px">Tarikh Mula</th>
                        <th style="min-width:100px">Status</th>
                        <th style="width:120px" class="text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app):
                        $tarikhMula = strtotime($app['tarikh_mula']);
                        $today = strtotime('today');
                        $daysUntil = floor(($tarikhMula - $today) / 86400);
                        $isUrgent = ((int)$app['status'] === 5) && ($daysUntil >= 0 && $daysUntil <= 7);
                        $isOverdue = ((int)$app['status'] === 5) && ($daysUntil < 0);
                    ?>
                    <tr class="<?= $isOverdue ? 'table-danger' : ($isUrgent ? 'table-warning' : '') ?>">
                        <td>
                            <span class="fw-medium"><?= htmlspecialchars($app['no_rujukan']) ?></span>
                            <?php if ($isOverdue): ?>
                            <br><span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i>Sudah Lepas</span>
                            <?php elseif ($isUrgent): ?>
                            <br><span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i><?= $daysUntil ?> hari lagi</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-medium"><?= htmlspecialchars($app['nama_sekolah']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($app['kod_sekolah']) ?></small>
                        </td>
                        <td>
                            <small class="fw-medium"><?= htmlspecialchars(str_replace('PPD ', '', $app['ppd'])) ?></small>
                        </td>
                        <td>
                            <div class="fw-medium text-uppercase"><?= htmlspecialchars($app['nama_program']) ?></div>
                            <small class="text-muted">Disokong: <?= htmlspecialchars($app['ppd_pegawai'] ?? '-') ?></small>
                        </td>
                        <td>
                            <div class="fw-medium"><?= App::formatDate($app['tarikh_mula'], 'd M Y') ?></div>
                            <?php if ($app['tarikh_tamat'] !== $app['tarikh_mula']): ?>
                            <small class="text-muted">- <?= App::formatDate($app['tarikh_tamat'], 'd M Y') ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $statusClass = match((int)$app['status']) {
                                5 => 'warning',
                                6 => 'success',
                                7 => 'danger',
                                default => 'secondary'
                            };
                            $statusText = match((int)$app['status']) {
                                5 => 'Menunggu JPN',
                                6 => 'Diluluskan',
                                7 => 'Ditolak',
                                default => 'N/A'
                            };
                            ?>
                            <span class="badge bg-<?= $statusClass ?>"><?= $statusText ?></span>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#detailModal<?= $app['id'] ?>">
                                <i class="bi bi-eye"></i>
                            </button>
                            <?php if ((int)$app['status'] === 5): ?>
                            <button type="button" class="btn btn-sm btn-success"
                                    data-bs-toggle="modal"
                                    data-bs-target="#approveModal<?= $app['id'] ?>">
                                <i class="bi bi-check-lg"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-danger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#rejectModal<?= $app['id'] ?>">
                                <i class="bi bi-x-lg"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- Detail Modal -->
                    <div class="modal fade" id="detailModal<?= $app['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Butiran Permohonan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label text-muted small">No. Rujukan</label>
                                            <p class="fw-medium mb-2"><?= htmlspecialchars($app['no_rujukan']) ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted small">Status</label>
                                            <p class="mb-2"><span class="badge bg-<?= $statusClass ?>"><?= $statusText ?></span></p>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label text-muted small">Sekolah</label>
                                            <p class="fw-medium mb-2"><?= htmlspecialchars($app['nama_sekolah']) ?> (<?= htmlspecialchars($app['kod_sekolah']) ?>)</p>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted small">PPD</label>
                                            <p class="mb-2"><?= htmlspecialchars($app['ppd']) ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted small">Peringkat</label>
                                            <p class="mb-2"><span class="badge bg-info">Negeri</span></p>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label text-muted small">Nama Program</label>
                                            <p class="fw-medium mb-2 text-uppercase"><?= htmlspecialchars($app['nama_program']) ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted small">Tarikh Program</label>
                                            <p class="mb-2"><?= App::formatDate($app['tarikh_mula']) ?> - <?= App::formatDate($app['tarikh_tamat']) ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted small">Kaedah</label>
                                            <p class="mb-2"><?= htmlspecialchars(ucfirst($app['kaedah'])) ?></p>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label text-muted small">Tempat</label>
                                            <p class="mb-2"><?= htmlspecialchars($app['tempat']) ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted small">Kategori Peserta</label>
                                            <p class="mb-2"><?= htmlspecialchars($app['kategori_peserta']) ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted small">Penganjur</label>
                                            <p class="mb-2"><?= htmlspecialchars($app['penganjur_utama']) ?></p>
                                        </div>

                                        <div class="col-12">
                                            <hr>
                                            <h6>Maklumat Pemohon</h6>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted small">Pengetua/Guru Besar</label>
                                            <p class="mb-1"><?= htmlspecialchars($app['nama_pengetua']) ?></p>
                                            <small class="text-muted"><?= htmlspecialchars($app['telefon_pengetua']) ?></small>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted small">GPK Kokurikulum</label>
                                            <p class="mb-1"><?= htmlspecialchars($app['nama_gpk']) ?></p>
                                            <small class="text-muted"><?= htmlspecialchars($app['telefon_gpk']) ?></small>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted small">Guru Penyelaras</label>
                                            <p class="mb-1"><?= htmlspecialchars($app['nama_penyelaras']) ?></p>
                                            <small class="text-muted"><?= htmlspecialchars($app['telefon_penyelaras']) ?></small>
                                        </div>

                                        <div class="col-12">
                                            <hr>
                                            <h6>Dokumen Lampiran</h6>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted small">Kertas Kerja</label>
                                            <?php if ($app['fail_kertas_kerja']):
                                                $kertasUrl = App::uploadUrl($app['fail_kertas_kerja']);
                                                $kertasExt = strtolower(pathinfo($app['fail_kertas_kerja'], PATHINFO_EXTENSION));
                                                $kertasType = in_array($kertasExt, ['jpg', 'jpeg', 'png', 'gif']) ? 'image' : 'pdf';
                                            ?>
                                            <div class="btn-group w-100">
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="previewDocument('<?= $kertasUrl ?>', 'Kertas Kerja', '<?= $kertasType ?>', <?= $app['id'] ?>)">
                                                    <i class="bi bi-eye me-1"></i> Lihat
                                                </button>
                                                <a href="<?= $kertasUrl ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </div>
                                            <?php else: ?>
                                            <p class="text-muted small mb-0">Tiada fail</p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted small">Template Sijil</label>
                                            <?php if ($app['fail_template_sijil']):
                                                $sijilUrl = App::uploadUrl($app['fail_template_sijil']);
                                                $sijilExt = strtolower(pathinfo($app['fail_template_sijil'], PATHINFO_EXTENSION));
                                                $sijilType = in_array($sijilExt, ['jpg', 'jpeg', 'png', 'gif']) ? 'image' : 'pdf';
                                            ?>
                                            <div class="btn-group w-100">
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="previewDocument('<?= $sijilUrl ?>', 'Template Sijil', '<?= $sijilType ?>')">
                                                    <i class="bi bi-eye me-1"></i> Lihat
                                                </button>
                                                <a href="<?= $sijilUrl ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </div>
                                            <?php else: ?>
                                            <p class="text-muted small mb-0">Tiada fail</p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted small">Poster</label>
                                            <?php if ($app['fail_poster']):
                                                $posterUrl = App::uploadUrl($app['fail_poster']);
                                                $posterExt = strtolower(pathinfo($app['fail_poster'], PATHINFO_EXTENSION));
                                                $posterType = in_array($posterExt, ['jpg', 'jpeg', 'png', 'gif']) ? 'image' : 'pdf';
                                            ?>
                                            <div class="btn-group w-100">
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="previewDocument('<?= $posterUrl ?>', 'Poster', '<?= $posterType ?>')">
                                                    <i class="bi bi-eye me-1"></i> Lihat
                                                </button>
                                                <a href="<?= $posterUrl ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </div>
                                            <?php else: ?>
                                            <p class="text-muted small mb-0">Tiada fail</p>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($app['ppd_fail_surat']):
                                            $ppdSuratUrl = App::uploadUrl($app['ppd_fail_surat']);
                                        ?>
                                        <div class="col-12 mt-3">
                                            <label class="form-label text-muted small">Surat Sokongan PPD</label>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-outline-success" onclick="previewDocument('<?= $ppdSuratUrl ?>', 'Surat Sokongan PPD', 'pdf')">
                                                    <i class="bi bi-eye me-1"></i> Lihat Surat
                                                </button>
                                                <a href="<?= $ppdSuratUrl ?>" target="_blank" class="btn btn-outline-secondary">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </div>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($app['ppd_komen']): ?>
                                        <div class="col-12 mt-3">
                                            <label class="form-label text-muted small">Catatan PPD</label>
                                            <div class="alert alert-info mb-0">
                                                <?= nl2br(htmlspecialchars($app['ppd_komen'])) ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ((int)$app['status'] >= 6 && $app['jpn_komen']): ?>
                                        <div class="col-12 mt-3">
                                            <label class="form-label text-muted small">Catatan JPN</label>
                                            <div class="alert alert-<?= (int)$app['status'] === 6 ? 'success' : 'danger' ?> mb-0">
                                                <?= nl2br(htmlspecialchars($app['jpn_komen'])) ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($app['jpn_fail_surat']):
                                            $jpnSuratUrl = App::uploadUrl($app['jpn_fail_surat']);
                                        ?>
                                        <div class="col-12 mt-3">
                                            <label class="form-label text-muted small">Surat Kelulusan JPN</label>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-success" onclick="previewDocument('<?= $jpnSuratUrl ?>', 'Surat Kelulusan JPN', 'pdf')">
                                                    <i class="bi bi-eye me-1"></i> Lihat Surat
                                                </button>
                                                <a href="<?= $jpnSuratUrl ?>" target="_blank" class="btn btn-outline-success">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ((int)$app['status'] === 5): ?>
                    <!-- Approve Modal -->
                    <div class="modal fade" id="approveModal<?= $app['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="permohonan_id" value="<?= $app['id'] ?>">

                                    <div class="modal-header bg-success text-white">
                                        <h5 class="modal-title">
                                            <i class="bi bi-check-circle me-2"></i>
                                            Luluskan Permohonan
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="alert alert-info">
                                            <strong class="text-uppercase"><?= htmlspecialchars($app['nama_program']) ?></strong><br>
                                            <small><?= htmlspecialchars($app['nama_sekolah']) ?></small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Surat Kelulusan JPN (PDF)</label>
                                            <input type="file" name="fail_surat" class="form-control" accept=".pdf">
                                            <div class="form-text">Muat naik surat kelulusan rasmi dari JPN</div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Catatan (Pilihan)</label>
                                            <textarea name="catatan" class="form-control" rows="3" placeholder="Catatan tambahan untuk kelulusan..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-success">
                                            <i class="bi bi-check-lg me-1"></i> Luluskan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Reject Modal -->
                    <div class="modal fade" id="rejectModal<?= $app['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="permohonan_id" value="<?= $app['id'] ?>">

                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title">
                                            <i class="bi bi-x-circle me-2"></i>
                                            Tolak Permohonan
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="alert alert-warning">
                                            <strong class="text-uppercase"><?= htmlspecialchars($app['nama_program']) ?></strong><br>
                                            <small><?= htmlspecialchars($app['nama_sekolah']) ?></small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Sebab Penolakan <span class="text-danger">*</span></label>
                                            <textarea name="sebab_tolak" class="form-control" rows="4" required placeholder="Nyatakan sebab permohonan ditolak..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-danger">
                                            <i class="bi bi-x-lg me-1"></i> Tolak Permohonan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white">
            <nav>
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&ppd=<?= urlencode($filterPPD) ?>&status=<?= urlencode($filterStatus) ?>&search=<?= urlencode($search) ?>">
                            <?= $i ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Document Preview Modal with Checklist -->
<div class="modal fade" id="documentPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="documentPreviewTitle">Pratonton Dokumen</h5>
                <div class="ms-auto me-3">
                    <a href="#" id="documentDownloadBtn" class="btn btn-sm btn-primary" target="_blank">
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

<script>
// Store current app ID for Selesai Semakan
let currentAppId = null;

function previewDocument(url, title, type, appId) {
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
        currentAppId = appId; // Store the app ID
    } else {
        checklistPanel.classList.add('d-none');
        previewCol.classList.remove('col-lg-8');
        previewCol.classList.add('col-lg-12');
        currentAppId = null;
    }

    if (type === 'pdf') {
        container.innerHTML = `<iframe src="${url}" class="w-100" style="height: calc(100vh - 60px); border: none;"></iframe>`;
    } else if (type === 'image') {
        container.innerHTML = `<div class="d-flex align-items-center justify-content-center h-100 bg-dark"><img src="${url}" class="img-fluid" style="max-height: calc(100vh - 80px);"></div>`;
    } else {
        container.innerHTML = `<div class="d-flex flex-column align-items-center justify-content-center h-100 p-5">
            <i class="bi bi-file-earmark fs-1 text-muted mb-3"></i>
            <p class="text-muted">Pratonton tidak tersedia untuk jenis fail ini.</p>
            <a href="${url}" class="btn btn-primary" target="_blank"><i class="bi bi-download me-1"></i> Muat Turun</a>
        </div>`;
    }

    modal.show();
}

// Checklist functionality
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

            // Close document preview modal
            const docModal = bootstrap.Modal.getInstance(document.getElementById('documentPreviewModal'));
            if (docModal) docModal.hide();

            // Find the reject modal for this app
            if (currentAppId) {
                const rejectModal = document.getElementById('rejectModal' + currentAppId);
                if (rejectModal) {
                    const sebabTextarea = rejectModal.querySelector('textarea[name="sebab_tolak"]');
                    if (sebabTextarea && uncheckedItems.length > 0) {
                        const existingText = sebabTextarea.value.trim();
                        const newText = 'Kertas Kerja tidak lengkap. Item yang tiada/tidak lengkap:\n' + uncheckedItems.join('\n');
                        sebabTextarea.value = existingText ? existingText + '\n\n' + newText : newText;
                    }

                    // Open the reject modal
                    setTimeout(function() {
                        const rejectModalInstance = new bootstrap.Modal(rejectModal);
                        rejectModalInstance.show();

                        if (uncheckedItems.length > 0) {
                            alert('Semakan selesai. ' + uncheckedItems.length + ' item tidak lengkap telah dimasukkan ke ruangan sebab penolakan. Anda boleh edit sebelum menghantar keputusan.');
                        } else {
                            alert('Semakan selesai. Semua item dalam Kertas Kerja adalah lengkap! Modal ini dibuka untuk tindakan selanjutnya.');
                        }
                    }, 300);
                }
            } else {
                alert('Sila view Kertas Kerja terlebih dahulu sebelum menekan Selesai Semakan.');
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
