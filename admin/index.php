<?php
/**
 * Admin Dashboard
 * For PPD and JPN administrators
 */

require_once __DIR__ . '/bootstrap-ppd.php';

use Core\App;
use Core\Auth;
use Core\Database;

// Require admin access
Auth::requirePPD();

$db = Database::getInstance();
$isPPD = Auth::isPPD();
$isJPN = Auth::isJPN();
$userPPD = App::user('ppd');

// Build query based on user level
if ($isPPD) {
    // PPD only sees their district
    $whereClause = "s.ppd = ?";
    $params = [$userPPD];
} else {
    // JPN sees all
    $whereClause = "1=1";
    $params = [];
}

// Get statistics
$stats = [
    'total_sekolah' => 0,
    'total_permohonan' => 0,
    'menunggu_verifikasi' => 0,
    'diluluskan' => 0,
    'ditolak' => 0,
    'program_daerah' => 0,
    'program_negeri' => 0,
];

// Total sekolah
$sql = "SELECT COUNT(*) as total FROM sekolah s WHERE $whereClause";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$stats['total_sekolah'] = $stmt->fetch()['total'];

// Permohonan stats
if ($isPPD) {
    $sql = "SELECT
                COUNT(*) as total,
                SUM(CASE WHEN p.status IN (1, 2) AND p.peringkat = 'daerah' THEN 1 ELSE 0 END) as menunggu_daerah,
                SUM(CASE WHEN p.status IN (1, 2) AND p.peringkat = 'negeri' THEN 1 ELSE 0 END) as menunggu_negeri,
                SUM(CASE WHEN p.status IN (3, 6, 8, 9) THEN 1 ELSE 0 END) as diluluskan,
                SUM(CASE WHEN p.status IN (4, 7) THEN 1 ELSE 0 END) as ditolak,
                SUM(CASE WHEN p.peringkat = 'daerah' THEN 1 ELSE 0 END) as program_daerah,
                SUM(CASE WHEN p.peringkat = 'negeri' THEN 1 ELSE 0 END) as program_negeri
            FROM permohonan p
            JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
            WHERE s.ppd = ? AND p.status >= 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([$userPPD]);
} else {
    $sql = "SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status IN (5) THEN 1 ELSE 0 END) as menunggu_jpn,
                SUM(CASE WHEN status IN (6, 8, 9) THEN 1 ELSE 0 END) as diluluskan,
                SUM(CASE WHEN status = 7 THEN 1 ELSE 0 END) as ditolak,
                SUM(CASE WHEN peringkat = 'daerah' THEN 1 ELSE 0 END) as program_daerah,
                SUM(CASE WHEN peringkat = 'negeri' THEN 1 ELSE 0 END) as program_negeri
            FROM permohonan
            WHERE status >= 1";
    $stmt = $db->prepare($sql);
    $stmt->execute();
}
$result = $stmt->fetch();
if ($result) {
    $stats['total_permohonan'] = $result['total'];
    $stats['menunggu_verifikasi'] = $result['menunggu_daerah'] ?? $result['menunggu_jpn'] ?? 0;
    $stats['menunggu_negeri'] = $result['menunggu_negeri'] ?? 0;
    $stats['diluluskan'] = $result['diluluskan'];
    $stats['ditolak'] = $result['ditolak'];
    $stats['program_daerah'] = $result['program_daerah'];
    $stats['program_negeri'] = $result['program_negeri'];
}

// Recent permohonan pending verification
if ($isPPD) {
    $sql = "SELECT p.*, s.nama_sekolah, s.ppd
            FROM permohonan p
            JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
            WHERE s.ppd = ? AND p.status IN (1, 2)
            ORDER BY p.tarikh_hantar ASC
            LIMIT 10";
    $stmt = $db->prepare($sql);
    $stmt->execute([$userPPD]);
} else {
    $sql = "SELECT p.*, s.nama_sekolah, s.ppd
            FROM permohonan p
            JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
            WHERE p.status = 5 AND p.peringkat = 'negeri'
            ORDER BY p.ppd_verifikasi_tarikh ASC
            LIMIT 10";
    $stmt = $db->prepare($sql);
    $stmt->execute();
}
$pendingList = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
include __DIR__ . '/templates/header.php';
?>

<!-- Page Header -->
<div class="page-header d-flex justify-content-between align-items-center flex-wrap mb-4">
    <div>
        <h1 class="page-title">Dashboard <?= $isPPD ? 'PPD' : 'JPN' ?></h1>
        <p class="page-subtitle mb-0">
            <?php if ($isPPD): ?>
            <i class="bi bi-geo-alt me-1"></i> <?= htmlspecialchars($userPPD) ?>
            <?php else: ?>
            <i class="bi bi-building me-1"></i> Jabatan Pendidikan Negeri Johor
            <?php endif; ?>
        </p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <?php if ($isPPD): ?>
    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="stats-number text-warning"><?= number_format($stats['menunggu_verifikasi']) ?></div>
                <div class="stats-label">Menunggu Verifikasi (Daerah)</div>
                <i class="bi bi-hourglass-split stats-icon text-warning"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100 border-start border-4 border-info">
            <div class="card-body">
                <div class="stats-number text-info"><?= number_format($stats['menunggu_negeri'] ?? 0) ?></div>
                <div class="stats-label">Menunggu Verifikasi (Negeri)</div>
                <i class="bi bi-flag stats-icon text-info"></i>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="stats-number text-warning"><?= number_format($stats['menunggu_verifikasi']) ?></div>
                <div class="stats-label">Menunggu Verifikasi JPN</div>
                <i class="bi bi-hourglass-split stats-icon text-warning"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100 border-start border-4 border-primary">
            <div class="card-body">
                <div class="stats-number text-primary"><?= number_format($stats['program_negeri']) ?></div>
                <div class="stats-label">Program Peringkat Negeri</div>
                <i class="bi bi-flag stats-icon text-primary"></i>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="stats-number text-success"><?= number_format($stats['diluluskan']) ?></div>
                <div class="stats-label">Diluluskan</div>
                <i class="bi bi-check-circle stats-icon text-success"></i>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100 border-start border-4 border-secondary">
            <div class="card-body">
                <div class="stats-number text-secondary"><?= number_format($stats['total_permohonan']) ?></div>
                <div class="stats-label">Jumlah Permohonan</div>
                <i class="bi bi-files stats-icon text-secondary"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Pending Verification List -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-clock-history me-2"></i>
                    Permohonan Menunggu Verifikasi
                </h5>
                <?php if ($isPPD): ?>
                <a href="<?= App::baseUrl('admin/verifikasi-daerah.php') ?>" class="btn btn-sm btn-outline-primary">
                    Lihat Semua
                </a>
                <?php else: ?>
                <a href="<?= App::baseUrl('admin/jpn-verifikasi.php') ?>" class="btn btn-sm btn-outline-primary">
                    Lihat Semua
                </a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if (empty($pendingList)): ?>
                <div class="empty-state py-4">
                    <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                    <h5 class="mt-2">Tiada permohonan menunggu</h5>
                    <p class="text-muted mb-0">Semua permohonan telah diproses.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width:120px">No. Rujukan</th>
                                <th style="min-width:180px">Sekolah</th>
                                <th>Program</th>
                                <th style="min-width:80px">Peringkat</th>
                                <th style="min-width:90px">Tarikh Mohon</th>
                                <th style="min-width:110px">Tarikh Program</th>
                                <th style="width:90px"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingList as $p):
                                // Calculate deadline urgency
                                $tarikhMula = strtotime($p['tarikh_mula']);
                                $today = strtotime('today');
                                $daysUntil = floor(($tarikhMula - $today) / 86400);
                                $isUrgent = $daysUntil >= 0 && $daysUntil <= 7;
                                $isOverdue = $daysUntil < 0;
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
                                </td>
                                <td>
                                    <span class="badge bg-<?= $p['peringkat'] === 'negeri' ? 'primary' : 'secondary' ?>">
                                        <?= ucfirst($p['peringkat']) ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= App::formatDate($p['tarikh_hantar'], 'd/m/Y') ?></small>
                                </td>
                                <td>
                                    <div class="fw-medium"><?= App::formatDate($p['tarikh_mula'], 'd M Y') ?></div>
                                    <?php if ($p['tarikh_mula'] !== $p['tarikh_tamat']): ?>
                                    <small class="text-muted">- <?= App::formatDate($p['tarikh_tamat'], 'd/m/Y') ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isPPD): ?>
                                    <a href="<?= App::baseUrl('admin/verifikasi-' . $p['peringkat'] . '.php?action=view&id=' . $p['id']) ?>"
                                       class="btn btn-sm btn-primary">
                                        <i class="bi bi-eye me-1"></i> Semak
                                    </a>
                                    <?php else: ?>
                                    <a href="<?= App::baseUrl('admin/jpn-verifikasi.php?action=view&id=' . $p['id']) ?>"
                                       class="btn btn-sm btn-primary">
                                        <i class="bi bi-eye me-1"></i> Semak
                                    </a>
                                    <?php endif; ?>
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

    <!-- Quick Stats -->
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-pie-chart me-2"></i> Statistik Permohonan
                </h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span><i class="bi bi-building text-secondary me-2"></i>Program Daerah</span>
                    <span class="badge bg-secondary fs-6"><?= number_format($stats['program_daerah']) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span><i class="bi bi-flag text-primary me-2"></i>Program Negeri</span>
                    <span class="badge bg-primary fs-6"><?= number_format($stats['program_negeri']) ?></span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span><i class="bi bi-check-circle text-success me-2"></i>Diluluskan</span>
                    <span class="badge bg-success fs-6"><?= number_format($stats['diluluskan']) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-x-circle text-danger me-2"></i>Ditolak</span>
                    <span class="badge bg-danger fs-6"><?= number_format($stats['ditolak']) ?></span>
                </div>
            </div>
        </div>

        <?php if ($isPPD): ?>
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-lightning me-2"></i> Tindakan Pantas
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= App::baseUrl('admin/verifikasi-daerah.php') ?>" class="btn btn-outline-primary">
                        <i class="bi bi-building me-2"></i> Verifikasi Program Daerah
                    </a>
                    <a href="<?= App::baseUrl('admin/verifikasi-negeri.php') ?>" class="btn btn-outline-info">
                        <i class="bi bi-flag me-2"></i> Verifikasi Program Negeri
                    </a>
                    <a href="<?= App::baseUrl('admin/sekolah.php') ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-list-ul me-2"></i> Senarai Sekolah
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
