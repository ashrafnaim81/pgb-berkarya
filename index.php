<?php
/**
 * Dashboard Page
 * Sistem Permohonan Program PGB Berkarya
 */

require_once __DIR__ . '/bootstrap.php';

use Core\App;
use Core\Auth;
use Core\Database;

// Require login
Auth::requireLogin();

$db = Database::getInstance();
$kodSekolah = App::user('kod_sekolah');

// Get statistics for this school
$stats = [
    'total' => 0,
    'draf' => 0,
    'dihantar' => 0,
    'menunggu' => 0,
    'diluluskan' => 0,
    'surat_keluar' => 0,
    'selesai' => 0
];

// Count permohonan by status
$stmt = $db->prepare("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as draf,
        SUM(CASE WHEN status >= 1 THEN 1 ELSE 0 END) as dihantar,
        SUM(CASE WHEN status IN (1, 2, 5) THEN 1 ELSE 0 END) as menunggu,
        SUM(CASE WHEN status IN (3, 6) THEN 1 ELSE 0 END) as diluluskan,
        SUM(CASE WHEN status = 8 THEN 1 ELSE 0 END) as surat_keluar,
        SUM(CASE WHEN status = 9 THEN 1 ELSE 0 END) as selesai
    FROM permohonan
    WHERE kod_sekolah = ?
");
$stmt->execute([$kodSekolah]);
$result = $stmt->fetch();
if ($result) {
    $stats = array_merge($stats, $result);
}

// Get recent permohonan
$stmt = $db->prepare("
    SELECT id, no_rujukan, nama_program, peringkat, tarikh_mula, tarikh_tamat, status, created_at
    FROM permohonan
    WHERE kod_sekolah = ?
    ORDER BY created_at DESC
    LIMIT 10
");
$stmt->execute([$kodSekolah]);
$recentPermohonan = $stmt->fetchAll();

// Get laporan count
$stmt = $db->prepare("SELECT COUNT(*) as total FROM laporan WHERE kod_sekolah = ?");
$stmt->execute([$kodSekolah]);
$laporanCount = $stmt->fetch()['total'] ?? 0;

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
include __DIR__ . '/templates/header.php';
?>

<!-- Page Header -->
<div class="page-header d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle mb-0">
            <i class="bi bi-building me-1"></i>
            <?= htmlspecialchars(App::user('nama_sekolah')) ?>
            <span class="text-muted">(<?= htmlspecialchars($kodSekolah) ?>)</span>
        </p>
    </div>
    <div class="mt-2 mt-md-0">
        <a href="<?= App::baseUrl('permohonan.php?action=new') ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Permohonan Baru
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <?php if ($stats['draf'] > 0): ?>
    <div class="col-6 col-lg-3">
        <a href="<?= App::baseUrl('permohonan.php') ?>" class="text-decoration-none">
            <div class="card stats-card h-100 border-secondary">
                <div class="card-body">
                    <div class="stats-number text-secondary"><?= number_format($stats['draf']) ?></div>
                    <div class="stats-label">Draf Belum Hantar</div>
                    <i class="bi bi-file-earmark stats-icon text-secondary"></i>
                </div>
            </div>
        </a>
    </div>
    <?php endif; ?>
    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-number text-primary"><?= number_format($stats['dihantar']) ?></div>
                <div class="stats-label">Permohonan Dihantar</div>
                <i class="bi bi-send stats-icon text-primary"></i>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-number text-warning"><?= number_format($stats['menunggu']) ?></div>
                <div class="stats-label">Menunggu Kelulusan</div>
                <i class="bi bi-hourglass-split stats-icon text-warning"></i>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-number text-success"><?= number_format($stats['diluluskan']) ?></div>
                <div class="stats-label">Diluluskan</div>
                <i class="bi bi-check-circle stats-icon text-success"></i>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-number text-info"><?= number_format($stats['surat_keluar']) ?></div>
                <div class="stats-label">Surat Dikeluarkan</div>
                <i class="bi bi-envelope-paper stats-icon text-info"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Permohonan -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">
                    <i class="bi bi-list-ul me-2"></i>Senarai Permohonan Terkini
                </h5>
                <a href="<?= App::baseUrl('permohonan.php') ?>" class="btn btn-sm btn-outline-primary">
                    Lihat Semua
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentPermohonan)): ?>
                <div class="empty-state">
                    <i class="bi bi-inbox empty-state-icon"></i>
                    <h5>Tiada Permohonan</h5>
                    <p class="text-muted">Anda belum membuat sebarang permohonan.</p>
                    <a href="<?= App::baseUrl('permohonan.php?action=new') ?>" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i> Buat Permohonan Baru
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>No. Rujukan</th>
                                <th>Nama Program</th>
                                <th>Peringkat</th>
                                <th>Tarikh Mohon</th>
                                <th>Tarikh Program</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentPermohonan as $p): ?>
                            <?php $statusInfo = App::getStatus($p['status']); ?>
                            <tr>
                                <td>
                                    <?php if ($p['status'] == 0): ?>
                                    <span class="badge bg-secondary">DRAF</span>
                                    <?php else: ?>
                                    <span class="fw-medium"><?= htmlspecialchars($p['no_rujukan'] ?? '-') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-medium text-uppercase">
                                        <?= htmlspecialchars($p['nama_program']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $p['peringkat'] === 'negeri' ? 'primary' : 'secondary' ?>">
                                        <?= ucfirst($p['peringkat']) ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= App::formatDate($p['created_at'], 'd/m/Y') ?></small>
                                </td>
                                <td>
                                    <small>
                                        <?= App::formatDate($p['tarikh_mula'], 'd/m/Y') ?>
                                        <?php if ($p['tarikh_mula'] !== $p['tarikh_tamat']): ?>
                                        <br>- <?= App::formatDate($p['tarikh_tamat'], 'd/m/Y') ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $statusInfo['class'] ?>">
                                        <i class="bi bi-<?= $statusInfo['icon'] ?> me-1"></i>
                                        <?= $statusInfo['label'] ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= App::baseUrl('permohonan.php?action=view&id=' . $p['id']) ?>"
                                       class="btn btn-sm btn-outline-primary"
                                       title="Lihat">
                                        <i class="bi bi-eye"></i>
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
    </div>

    <!-- Quick Stats & Info -->
    <div class="col-lg-4">
        <!-- Laporan Stats -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-file-earmark-text me-2"></i>Laporan
                </h5>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span>Laporan Dihantar</span>
                    <span class="badge bg-primary fs-6"><?= $laporanCount ?></span>
                </div>
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span>Program Selesai</span>
                    <span class="badge bg-success fs-6"><?= $stats['selesai'] ?></span>
                </div>
                <hr>
                <a href="<?= App::baseUrl('laporan.php') ?>" class="btn btn-outline-primary w-100">
                    <i class="bi bi-arrow-right me-1"></i> Ke Halaman Laporan
                </a>
            </div>
        </div>

        <!-- Info Card -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0">
                    <i class="bi bi-info-circle me-2"></i>Maklumat Sekolah
                </h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted" style="width: 100px;">PPD</td>
                        <td><?= htmlspecialchars(App::user('ppd')) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Alamat</td>
                        <td>
                            <?= htmlspecialchars(App::user('alamat')) ?>
                            <?php if (App::user('poskod')): ?>
                            <br><?= htmlspecialchars(App::user('poskod')) ?> <?= htmlspecialchars(App::user('bandar')) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Telefon</td>
                        <td><?= htmlspecialchars(App::user('telefon') ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Email</td>
                        <td><?= htmlspecialchars(App::user('email') ?: '-') ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
