<?php
/**
 * PPD School List Page
 * List of schools in the PPD's district
 */

require_once __DIR__ . '/bootstrap-ppd.php';

use Core\App;
use Core\Auth;
use Core\Database;

Auth::requirePPD();

$db = Database::getInstance();
$currentPage = 'sekolah';
$pageTitle = 'Senarai Sekolah';

$userPPD = App::user('ppd');

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        App::setFlash('danger', 'Sesi tamat tempoh. Sila cuba lagi.');
    } else {
        $kodSekolah = $_POST['kod_sekolah'] ?? '';

        // Verify school belongs to this PPD
        $checkStmt = $db->prepare("SELECT s.nama_sekolah, u.id FROM sekolah s JOIN users u ON s.kod_sekolah = u.kod_sekolah WHERE s.kod_sekolah = ? AND s.ppd = ?");
        $checkStmt->execute([$kodSekolah, $userPPD]);
        $school = $checkStmt->fetch();

        if ($school) {
            if (Auth::resetPassword($school['id'])) {
                App::setFlash('success', "Kata laluan untuk {$school['nama_sekolah']} ({$kodSekolah}) telah direset ke '123456'.");
            } else {
                App::setFlash('danger', 'Gagal reset kata laluan.');
            }
        } else {
            App::setFlash('danger', 'Sekolah tidak dijumpai atau bukan dalam daerah anda.');
        }
    }
    App::redirect('admin/sekolah.php');
}

// Get search and filter parameters
$search = trim($_GET['search'] ?? '');
$filterJenis = $_GET['jenis'] ?? '';

// Build query
$where = ["ppd = ?"];
$params = [$userPPD];

if ($search !== '') {
    $where[] = "(kod_sekolah LIKE ? OR nama_sekolah LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($filterJenis !== '') {
    $where[] = "jenis = ?";
    $params[] = $filterJenis;
}

$whereClause = implode(' AND ', $where);

// Get school types for filter
$jenisSekolah = $db->prepare("
    SELECT DISTINCT jenis FROM sekolah WHERE ppd = ? AND jenis IS NOT NULL ORDER BY jenis
");
$jenisSekolah->execute([$userPPD]);
$jenisList = $jenisSekolah->fetchAll(\PDO::FETCH_COLUMN);

// Get schools with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$countStmt = $db->prepare("SELECT COUNT(*) FROM sekolah WHERE {$whereClause}");
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

$stmt = $db->prepare("
    SELECT s.*,
           (SELECT COUNT(*) FROM permohonan p WHERE p.kod_sekolah = s.kod_sekolah AND p.status > 0) as jumlah_permohonan,
           (SELECT COUNT(*) FROM permohonan p WHERE p.kod_sekolah = s.kod_sekolah AND p.status IN (3, 6)) as diluluskan
    FROM sekolah s
    WHERE {$whereClause}
    ORDER BY s.nama_sekolah
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$schools = $stmt->fetchAll();

// Get statistics
$stats = $db->prepare("
    SELECT
        COUNT(*) as total,
        COUNT(CASE WHEN jenis LIKE '%RENDAH%' THEN 1 END) as rendah,
        COUNT(CASE WHEN jenis LIKE '%MENENGAH%' THEN 1 END) as menengah
    FROM sekolah WHERE ppd = ?
");
$stats->execute([$userPPD]);
$statsData = $stats->fetch();

require_once __DIR__ . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Senarai Sekolah</h4>
        <p class="text-muted mb-0"><?= htmlspecialchars($userPPD) ?></p>
    </div>
</div>

<!-- Statistics -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                        <i class="bi bi-building text-primary fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Jumlah Sekolah</div>
                        <div class="fs-4 fw-bold"><?= $statsData['total'] ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-info bg-opacity-10 p-3 me-3">
                        <i class="bi bi-book text-info fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Sekolah Rendah</div>
                        <div class="fs-4 fw-bold"><?= $statsData['rendah'] ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                        <i class="bi bi-mortarboard text-success fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Sekolah Menengah</div>
                        <div class="fs-4 fw-bold"><?= $statsData['menengah'] ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter and List -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Cari kod atau nama sekolah..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-4">
                <select name="jenis" class="form-select">
                    <option value="">Semua Jenis</option>
                    <?php foreach ($jenisList as $jenis): ?>
                    <option value="<?= htmlspecialchars($jenis) ?>" <?= $filterJenis === $jenis ? 'selected' : '' ?>>
                        <?= htmlspecialchars($jenis) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
                <a href="<?= App::baseUrl('admin/sekolah.php') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kod Sekolah</th>
                        <th>Nama Sekolah</th>
                        <th>Jenis</th>
                        <th class="text-center">Permohonan</th>
                        <th class="text-center">Diluluskan</th>
                        <th class="text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($schools)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Tiada sekolah dijumpai</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($schools as $school): ?>
                    <tr>
                        <td>
                            <span class="fw-medium font-monospace"><?= htmlspecialchars($school['kod_sekolah']) ?></span>
                        </td>
                        <td><?= htmlspecialchars($school['nama_sekolah']) ?></td>
                        <td>
                            <small class="text-muted"><?= htmlspecialchars($school['jenis'] ?? '-') ?></small>
                        </td>
                        <td class="text-center">
                            <?php if ($school['jumlah_permohonan'] > 0): ?>
                            <span class="badge bg-primary"><?= $school['jumlah_permohonan'] ?></span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($school['diluluskan'] > 0): ?>
                            <span class="badge bg-success"><?= $school['diluluskan'] ?></span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-warning"
                                    onclick="confirmReset('<?= htmlspecialchars($school['kod_sekolah']) ?>', '<?= htmlspecialchars(addslashes($school['nama_sekolah'])) ?>')"
                                    title="Reset Kata Laluan">
                                <i class="bi bi-key"></i>
                            </button>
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
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&jenis=<?= urlencode($filterJenis) ?>">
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

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-key text-warning me-2"></i>
                    Reset Kata Laluan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                <input type="hidden" name="reset_password" value="1">
                <input type="hidden" name="kod_sekolah" id="resetKodSekolah">
                <div class="modal-body">
                    <p>Adakah anda pasti untuk reset kata laluan sekolah berikut?</p>
                    <div class="alert alert-light border">
                        <strong id="resetNamaSekolah"></strong><br>
                        <small class="text-muted font-monospace" id="resetKodDisplay"></small>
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
function confirmReset(kodSekolah, namaSekolah) {
    document.getElementById('resetKodSekolah').value = kodSekolah;
    document.getElementById('resetKodDisplay').textContent = kodSekolah;
    document.getElementById('resetNamaSekolah').textContent = namaSekolah;
    new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
}
</script>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
