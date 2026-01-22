<?php
/**
 * JPN Reports Page
 * Overview of all applications across PPDs
 */

require_once __DIR__ . '/bootstrap-jpn.php';

use Core\App;
use Core\Auth;
use Core\Database;

Auth::requireJPN();

$db = Database::getInstance();
$currentPage = 'jpn-laporan';
$pageTitle = 'Laporan Keseluruhan';

// Get PPD list
$ppdList = App::config('ppd_list');

// Get filter parameters
$filterPPD = $_GET['ppd'] ?? '';
$filterPeringkat = $_GET['peringkat'] ?? '';
$filterBulan = $_GET['bulan'] ?? '';
$filterTahun = $_GET['tahun'] ?? date('Y');

// Get overall statistics
$overallStats = $db->query("
    SELECT
        COUNT(*) as total,
        COUNT(CASE WHEN peringkat = 'daerah' THEN 1 END) as daerah,
        COUNT(CASE WHEN peringkat = 'negeri' THEN 1 END) as negeri,
        COUNT(CASE WHEN status IN (3, 6) THEN 1 END) as approved,
        COUNT(CASE WHEN status IN (4, 7) THEN 1 END) as rejected,
        COUNT(CASE WHEN status IN (1, 2, 5) THEN 1 END) as pending
    FROM permohonan
    WHERE status > 0
")->fetch();

// Get statistics by PPD
$ppdStats = $db->query("
    SELECT
        s.ppd,
        COUNT(*) as total,
        COUNT(CASE WHEN p.peringkat = 'daerah' THEN 1 END) as daerah,
        COUNT(CASE WHEN p.peringkat = 'negeri' THEN 1 END) as negeri,
        COUNT(CASE WHEN p.status IN (3, 6) THEN 1 END) as approved,
        COUNT(CASE WHEN p.status IN (4, 7) THEN 1 END) as rejected,
        COUNT(CASE WHEN p.status IN (1, 2, 5) THEN 1 END) as pending
    FROM permohonan p
    JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
    WHERE p.status > 0
    GROUP BY s.ppd
    ORDER BY s.ppd
")->fetchAll();

// Get statistics by month for current year
$monthlyStats = $db->prepare("
    SELECT
        MONTH(created_at) as bulan,
        COUNT(*) as total,
        COUNT(CASE WHEN status IN (3, 6) THEN 1 END) as approved
    FROM permohonan
    WHERE YEAR(created_at) = ? AND status > 0
    GROUP BY MONTH(created_at)
    ORDER BY bulan
");
$monthlyStats->execute([$filterTahun]);
$monthlyData = $monthlyStats->fetchAll();

// Convert to array for easy access
$monthlyArray = array_fill(1, 12, ['total' => 0, 'approved' => 0]);
foreach ($monthlyData as $row) {
    $monthlyArray[$row['bulan']] = ['total' => $row['total'], 'approved' => $row['approved']];
}

// Build query for detailed list
$where = ["p.status > 0"];
$params = [];

if ($filterPPD !== '') {
    $where[] = "s.ppd = ?";
    $params[] = $filterPPD;
}

if ($filterPeringkat !== '') {
    $where[] = "p.peringkat = ?";
    $params[] = $filterPeringkat;
}

if ($filterBulan !== '') {
    $where[] = "MONTH(p.created_at) = ?";
    $params[] = (int)$filterBulan;
}

if ($filterTahun !== '') {
    $where[] = "YEAR(p.created_at) = ?";
    $params[] = (int)$filterTahun;
}

$whereClause = implode(' AND ', $where);

// Get detailed applications with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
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
    SELECT p.*, s.nama_sekolah, s.ppd
    FROM permohonan p
    JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
    WHERE {$whereClause}
    ORDER BY p.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Get years for filter
$years = $db->query("SELECT DISTINCT YEAR(created_at) as tahun FROM permohonan ORDER BY tahun DESC")->fetchAll();

$bulanList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Mac', 4 => 'April',
    5 => 'Mei', 6 => 'Jun', 7 => 'Julai', 8 => 'Ogos',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Disember'
];

require_once __DIR__ . '/templates/header-jpn.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Laporan Keseluruhan</h4>
        <p class="text-muted mb-0">Statistik permohonan program seluruh negeri Johor</p>
    </div>
    <div>
        <button class="btn btn-outline-success" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
</div>

<!-- Overall Statistics -->
<div class="row g-3 mb-4">
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="fs-3 fw-bold text-primary"><?= $overallStats['total'] ?? 0 ?></div>
                <div class="text-muted small">Jumlah Permohonan</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="fs-3 fw-bold text-info"><?= $overallStats['daerah'] ?? 0 ?></div>
                <div class="text-muted small">Program Daerah</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="fs-3 fw-bold text-purple"><?= $overallStats['negeri'] ?? 0 ?></div>
                <div class="text-muted small">Program Negeri</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="fs-3 fw-bold text-success"><?= $overallStats['approved'] ?? 0 ?></div>
                <div class="text-muted small">Diluluskan</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="fs-3 fw-bold text-danger"><?= $overallStats['rejected'] ?? 0 ?></div>
                <div class="text-muted small">Ditolak</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="fs-3 fw-bold text-warning"><?= $overallStats['pending'] ?? 0 ?></div>
                <div class="text-muted small">Dalam Proses</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Monthly Chart -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0">
                    <i class="bi bi-graph-up me-2"></i>
                    Trend Permohonan <?= $filterTahun ?>
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Bulan</th>
                                <?php foreach ($bulanList as $num => $nama): ?>
                                <th class="text-center" style="font-size: 0.7rem;"><?= substr($nama, 0, 3) ?></th>
                                <?php endforeach; ?>
                                <th class="text-center">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Permohonan</td>
                                <?php
                                $totalPermohonan = 0;
                                foreach ($bulanList as $num => $nama):
                                    $totalPermohonan += $monthlyArray[$num]['total'];
                                ?>
                                <td class="text-center"><?= $monthlyArray[$num]['total'] ?></td>
                                <?php endforeach; ?>
                                <td class="text-center fw-bold"><?= $totalPermohonan ?></td>
                            </tr>
                            <tr>
                                <td>Diluluskan</td>
                                <?php
                                $totalLulus = 0;
                                foreach ($bulanList as $num => $nama):
                                    $totalLulus += $monthlyArray[$num]['approved'];
                                ?>
                                <td class="text-center text-success"><?= $monthlyArray[$num]['approved'] ?></td>
                                <?php endforeach; ?>
                                <td class="text-center fw-bold text-success"><?= $totalLulus ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- PPD Statistics -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0">
                    <i class="bi bi-building me-2"></i>
                    Statistik PPD
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>PPD</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Lulus</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ppdStats as $stat): ?>
                            <tr>
                                <td><?= htmlspecialchars(str_replace('PPD ', '', $stat['ppd'])) ?></td>
                                <td class="text-center"><?= $stat['total'] ?></td>
                                <td class="text-center text-success"><?= $stat['approved'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter and List -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-3">
                <select name="ppd" class="form-select form-select-sm">
                    <option value="">Semua PPD</option>
                    <?php foreach ($ppdList as $ppd): ?>
                    <option value="<?= htmlspecialchars($ppd) ?>" <?= $filterPPD === $ppd ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ppd) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="peringkat" class="form-select form-select-sm">
                    <option value="">Semua Peringkat</option>
                    <option value="daerah" <?= $filterPeringkat === 'daerah' ? 'selected' : '' ?>>Daerah</option>
                    <option value="negeri" <?= $filterPeringkat === 'negeri' ? 'selected' : '' ?>>Negeri</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="bulan" class="form-select form-select-sm">
                    <option value="">Semua Bulan</option>
                    <?php foreach ($bulanList as $num => $nama): ?>
                    <option value="<?= $num ?>" <?= $filterBulan == $num ? 'selected' : '' ?>><?= $nama ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="tahun" class="form-select form-select-sm">
                    <?php foreach ($years as $y): ?>
                    <option value="<?= $y['tahun'] ?>" <?= $filterTahun == $y['tahun'] ? 'selected' : '' ?>><?= $y['tahun'] ?></option>
                    <?php endforeach; ?>
                    <?php if (empty($years)): ?>
                    <option value="<?= date('Y') ?>" selected><?= date('Y') ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Tapis
                </button>
                <a href="<?= App::baseUrl('admin/jpn-laporan.php') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </a>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No. Rujukan</th>
                        <th>Sekolah</th>
                        <th>PPD</th>
                        <th>Program</th>
                        <th>Peringkat</th>
                        <th>Tarikh</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($applications)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Tiada data dijumpai</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($applications as $app): ?>
                    <tr>
                        <td><span class="fw-medium"><?= htmlspecialchars($app['no_rujukan']) ?></span></td>
                        <td>
                            <div><?= htmlspecialchars($app['nama_sekolah']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($app['kod_sekolah']) ?></small>
                        </td>
                        <td><small><?= htmlspecialchars(str_replace('PPD ', '', $app['ppd'])) ?></small></td>
                        <td class="text-uppercase"><?= htmlspecialchars($app['nama_program']) ?></td>
                        <td>
                            <span class="badge bg-<?= $app['peringkat'] === 'negeri' ? 'info' : 'secondary' ?>">
                                <?= ucfirst($app['peringkat']) ?>
                            </span>
                        </td>
                        <td><small><?= App::formatDate($app['tarikh_mula']) ?></small></td>
                        <td>
                            <?php
                            $statusInfo = App::getStatus($app['status']);
                            ?>
                            <span class="badge bg-<?= $statusInfo['class'] ?>"><?= $statusInfo['label'] ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white">
            <nav>
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&ppd=<?= urlencode($filterPPD) ?>&peringkat=<?= urlencode($filterPeringkat) ?>&bulan=<?= urlencode($filterBulan) ?>&tahun=<?= urlencode($filterTahun) ?>">
                            <?= $i ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .text-purple { color: #6f42c1; }
    @media print {
        .sidebar, .navbar-admin, .btn { display: none !important; }
        .main-content-admin { margin-left: 0 !important; margin-top: 0 !important; }
    }
</style>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
