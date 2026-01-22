<?php
/**
 * Permohonan Page
 * List, Create, View, Edit permohonan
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
        App::setFlash('danger', 'Sesi tamat tempoh. Sila cuba lagi.');
        App::redirect('permohonan.php');
    }

    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'save' || $postAction === 'submit') {
        // Helper function to convert empty strings to null for database
        $nullIfEmpty = function($value) {
            $value = trim($value ?? '');
            return $value === '' ? null : $value;
        };

        // Sanitize inputs (empty values become NULL for proper draft saving)
        $data = [
            'kod_sekolah'       => $kodSekolah,
            'peringkat'         => $nullIfEmpty($_POST['peringkat'] ?? ''),
            'nama_program'      => $nullIfEmpty(App::sanitize($_POST['nama_program'] ?? '')),
            'tarikh_mula'       => $nullIfEmpty($_POST['tarikh_mula'] ?? ''),
            'tarikh_tamat'      => $nullIfEmpty($_POST['tarikh_tamat'] ?? ''),
            'kaedah'            => $nullIfEmpty($_POST['kaedah'] ?? ''),
            'tempat'            => $nullIfEmpty(App::sanitize($_POST['tempat'] ?? '')),
            'kategori_peserta'  => !empty($_POST['kategori_peserta']) ? json_encode($_POST['kategori_peserta']) : null,
            'penganjur_utama'   => $nullIfEmpty(App::sanitize($_POST['penganjur_utama'] ?? '')),
            'penganjur_bersama' => $nullIfEmpty(App::sanitize($_POST['penganjur_bersama'] ?? '')),
            'nama_pengetua'     => $nullIfEmpty(App::sanitize($_POST['nama_pengetua'] ?? '')),
            'telefon_pengetua'  => $nullIfEmpty(App::sanitize($_POST['telefon_pengetua'] ?? '')),
            'email_pengetua'    => $nullIfEmpty(App::sanitize($_POST['email_pengetua'] ?? '')),
            'nama_gpk'          => $nullIfEmpty(App::sanitize($_POST['nama_gpk'] ?? '')),
            'telefon_gpk'       => $nullIfEmpty(App::sanitize($_POST['telefon_gpk'] ?? '')),
            'email_gpk'         => $nullIfEmpty(App::sanitize($_POST['email_gpk'] ?? '')),
            'nama_penyelaras'   => $nullIfEmpty(App::sanitize($_POST['nama_penyelaras'] ?? '')),
            'telefon_penyelaras'=> $nullIfEmpty(App::sanitize($_POST['telefon_penyelaras'] ?? '')),
            'email_penyelaras'  => $nullIfEmpty(App::sanitize($_POST['email_penyelaras'] ?? '')),
            'status'            => $postAction === 'submit' ? 1 : 0,
        ];

        if ($postAction === 'submit') {
            $data['tarikh_hantar'] = date('Y-m-d H:i:s');
        }

        // Handle file uploads
        $uploadDir = 'permohonan/' . $kodSekolah;
        $fileFields = [
            'fail_kertas_kerja'   => 'document',
            'fail_template_sijil' => 'sijil',
            'fail_poster'         => 'poster',
        ];

        foreach ($fileFields as $field => $uploadType) {
            if (!empty($_FILES[$field]['name'])) {
                $uploader = new FileUpload($uploadType);
                $filename = $uploader->upload($_FILES[$field], $uploadDir);
                if ($filename) {
                    $data[$field] = $filename;
                } else {
                    App::setFlash('danger', 'Gagal muat naik ' . str_replace('fail_', '', $field) . ': ' . implode(', ', $uploader->getErrors()));
                    App::redirect('permohonan.php?action=new');
                }
            }
        }

        $editId = (int)($_POST['id'] ?? 0);

        try {
            if ($editId > 0) {
                // Update existing
                $setClauses = [];
                $params = [];
                foreach ($data as $key => $value) {
                    if ($key !== 'kod_sekolah') {
                        $setClauses[] = "$key = ?";
                        $params[] = $value;
                    }
                }
                $params[] = $editId;
                $params[] = $kodSekolah;

                $sql = "UPDATE permohonan SET " . implode(', ', $setClauses) . ", updated_at = NOW() WHERE id = ? AND kod_sekolah = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute($params);

                App::setFlash('success', $postAction === 'submit' ? 'Permohonan berjaya dihantar!' : 'Permohonan berjaya dikemaskini.');
            } else {
                // Insert new
                $columns = implode(', ', array_keys($data));
                $placeholders = implode(', ', array_fill(0, count($data), '?'));

                $sql = "INSERT INTO permohonan ($columns) VALUES ($placeholders)";
                $stmt = $db->prepare($sql);
                $stmt->execute(array_values($data));
                $editId = $db->lastInsertId();

                App::setFlash('success', $postAction === 'submit' ? 'Permohonan berjaya dihantar!' : 'Permohonan berjaya disimpan sebagai draf.');
            }

            App::redirect('permohonan.php?action=view&id=' . $editId);
        } catch (\PDOException $e) {
            App::setFlash('danger', 'Ralat menyimpan permohonan. Sila cuba lagi atau hubungi pentadbir.');
            App::redirect('permohonan.php?action=' . ($editId > 0 ? 'edit&id=' . $editId : 'new'));
        }
    }

    if ($postAction === 'delete' && $id > 0) {
        // Only allow delete for draft
        $stmt = $db->prepare("DELETE FROM permohonan WHERE id = ? AND kod_sekolah = ? AND status = 0");
        $stmt->execute([$id, $kodSekolah]);

        if ($stmt->rowCount() > 0) {
            App::setFlash('success', 'Permohonan berjaya dipadam.');
        } else {
            App::setFlash('danger', 'Permohonan tidak dapat dipadam.');
        }
        App::redirect('permohonan.php');
    }
}

// Get data based on action
$permohonan = null;
$permohonanList = [];

if ($action === 'view' || $action === 'edit') {
    $stmt = $db->prepare("SELECT * FROM permohonan WHERE id = ? AND kod_sekolah = ?");
    $stmt->execute([$id, $kodSekolah]);
    $permohonan = $stmt->fetch();

    if (!$permohonan) {
        App::setFlash('danger', 'Permohonan tidak dijumpai.');
        App::redirect('permohonan.php');
    }

    // Only allow edit for draft
    if ($action === 'edit' && $permohonan['status'] > 0) {
        App::setFlash('warning', 'Permohonan yang telah dihantar tidak boleh diubah.');
        App::redirect('permohonan.php?action=view&id=' . $id);
    }
}

if ($action === 'list') {
    $stmt = $db->prepare("
        SELECT * FROM permohonan
        WHERE kod_sekolah = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$kodSekolah]);
    $permohonanList = $stmt->fetchAll();
}

$pageTitle = match($action) {
    'new' => 'Permohonan Baru',
    'edit' => 'Edit Permohonan',
    'view' => 'Lihat Permohonan',
    default => 'Senarai Permohonan'
};
$currentPage = 'permohonan';
include __DIR__ . '/templates/header.php';
?>

<?php if ($action === 'list'): ?>
<!-- List View -->
<div class="page-header d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <h1 class="page-title">Senarai Permohonan</h1>
        <p class="page-subtitle mb-0">Senarai semua permohonan program PGB Berkarya</p>
    </div>
    <div class="mt-2 mt-md-0">
        <a href="<?= App::baseUrl('permohonan.php?action=new') ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Permohonan Baru
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($permohonanList)): ?>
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
                        <th>Tarikh Program</th>
                        <th>Status</th>
                        <th>Tarikh Mohon</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($permohonanList as $p): ?>
                    <?php $statusInfo = App::getStatus($p['status']); ?>
                    <tr>
                        <td>
                            <?php if ($p['status'] == 0): ?>
                            <span class="badge bg-secondary">DRAF</span>
                            <?php else: ?>
                            <span class="fw-medium"><?= htmlspecialchars($p['no_rujukan'] ?? '-') ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-uppercase"><?= htmlspecialchars($p['nama_program']) ?></td>
                        <td>
                            <span class="badge bg-<?= $p['peringkat'] === 'negeri' ? 'primary' : 'secondary' ?>">
                                <?= ucfirst($p['peringkat']) ?>
                            </span>
                        </td>
                        <td>
                            <?= App::formatDate($p['tarikh_mula']) ?>
                            <?php if ($p['tarikh_mula'] !== $p['tarikh_tamat']): ?>
                            - <?= App::formatDate($p['tarikh_tamat']) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?= $statusInfo['class'] ?>">
                                <i class="bi bi-<?= $statusInfo['icon'] ?> me-1"></i>
                                <?= $statusInfo['label'] ?>
                            </span>
                        </td>
                        <td><?= App::formatDateTime($p['created_at']) ?></td>
                        <td>
                            <div class="btn-group">
                                <a href="<?= App::baseUrl('permohonan.php?action=view&id=' . $p['id']) ?>"
                                   class="btn btn-sm btn-outline-primary" title="Lihat">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if ($p['status'] == 0): ?>
                                <a href="<?= App::baseUrl('permohonan.php?action=edit&id=' . $p['id']) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="permohonan.php?id=<?= $p['id'] ?>" class="d-inline" onsubmit="return confirm('Padam draf ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Padam">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action === 'view'): ?>
<!-- View Single Permohonan -->
<?php $statusInfo = App::getStatus($permohonan['status']); ?>
<div class="page-header">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
            <li class="breadcrumb-item"><a href="<?= App::baseUrl('permohonan.php') ?>">Permohonan</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($permohonan['no_rujukan'] ?? 'DRAF') ?></li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="page-title text-uppercase"><?= htmlspecialchars($permohonan['nama_program']) ?></h1>
            <p class="page-subtitle mb-0">
                <span class="badge bg-<?= $statusInfo['class'] ?> me-2">
                    <i class="bi bi-<?= $statusInfo['icon'] ?> me-1"></i>
                    <?= $statusInfo['label'] ?>
                </span>
                <?= htmlspecialchars($permohonan['no_rujukan'] ?? 'DRAF') ?>
            </p>
        </div>
        <div class="mt-2 mt-md-0">
            <?php if ($permohonan['status'] == 0): ?>
            <a href="<?= App::baseUrl('permohonan.php?action=edit&id=' . $permohonan['id']) ?>" class="btn btn-outline-primary">
                <i class="bi bi-pencil me-1"></i> Edit
            </a>
            <?php endif; ?>
            <a href="<?= App::baseUrl('permohonan.php') ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Maklumat Program -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title"><i class="bi bi-calendar-event me-2"></i>Maklumat Program</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Peringkat</label>
                        <p class="mb-0 fw-medium">
                            <span class="badge bg-<?= $permohonan['peringkat'] === 'negeri' ? 'primary' : 'secondary' ?>">
                                <?= App::config('peringkat.' . $permohonan['peringkat']) ?>
                            </span>
                        </p>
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
                <h5 class="card-title"><i class="bi bi-people me-2"></i>Maklumat Pemohon</h5>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <!-- Pengetua -->
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <h6 class="text-muted mb-3">Pengetua / Guru Besar</h6>
                            <p class="fw-medium mb-1"><?= htmlspecialchars($permohonan['nama_pengetua']) ?></p>
                            <p class="small mb-1"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($permohonan['telefon_pengetua']) ?></p>
                            <p class="small mb-0"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($permohonan['email_pengetua']) ?></p>
                        </div>
                    </div>
                    <!-- GPK -->
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <h6 class="text-muted mb-3">GPK Kokurikulum</h6>
                            <p class="fw-medium mb-1"><?= htmlspecialchars($permohonan['nama_gpk']) ?></p>
                            <p class="small mb-1"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($permohonan['telefon_gpk']) ?></p>
                            <p class="small mb-0"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($permohonan['email_gpk']) ?></p>
                        </div>
                    </div>
                    <!-- Penyelaras -->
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
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="bi bi-folder me-2"></i>Dokumen Lampiran</h5>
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
        <!-- Status Timeline -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title"><i class="bi bi-clock-history me-2"></i>Status Permohonan</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item">
                        <strong>Permohonan Dibuat</strong>
                        <p class="text-muted small mb-0"><?= App::formatDateTime($permohonan['created_at']) ?></p>
                    </div>

                    <?php if ($permohonan['tarikh_hantar']): ?>
                    <div class="timeline-item">
                        <strong>Dihantar</strong>
                        <p class="text-muted small mb-0"><?= App::formatDateTime($permohonan['tarikh_hantar']) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ($permohonan['ppd_verifikasi_tarikh']): ?>
                    <div class="timeline-item">
                        <strong><?= $permohonan['status'] == 4 ? 'Ditolak PPD' : 'Diluluskan PPD' ?></strong>
                        <p class="text-muted small mb-0"><?= App::formatDateTime($permohonan['ppd_verifikasi_tarikh']) ?></p>
                        <?php if ($permohonan['ppd_komen']): ?>
                        <p class="small mt-1 mb-0"><em>"<?= htmlspecialchars($permohonan['ppd_komen']) ?>"</em></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($permohonan['jpn_verifikasi_tarikh']): ?>
                    <div class="timeline-item">
                        <strong><?= $permohonan['status'] == 7 ? 'Ditolak JPN' : 'Diluluskan JPN' ?></strong>
                        <p class="text-muted small mb-0"><?= App::formatDateTime($permohonan['jpn_verifikasi_tarikh']) ?></p>
                        <?php if ($permohonan['jpn_komen']): ?>
                        <p class="small mt-1 mb-0"><em>"<?= htmlspecialchars($permohonan['jpn_komen']) ?>"</em></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Surat Kelulusan -->
        <?php if ($permohonan['ppd_fail_surat'] || $permohonan['jpn_fail_surat']): ?>
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0"><i class="bi bi-envelope-paper me-2"></i>Surat Kelulusan</h5>
            </div>
            <div class="card-body">
                <?php if ($permohonan['ppd_fail_surat']): ?>
                <a href="<?= App::baseUrl('uploads/' . $permohonan['ppd_fail_surat']) ?>"
                   target="_blank" class="btn btn-outline-success w-100 mb-2">
                    <i class="bi bi-download me-2"></i> Surat Kelulusan PPD
                </a>
                <?php endif; ?>
                <?php if ($permohonan['jpn_fail_surat']): ?>
                <a href="<?= App::baseUrl('uploads/' . $permohonan['jpn_fail_surat']) ?>"
                   target="_blank" class="btn btn-outline-success w-100">
                    <i class="bi bi-download me-2"></i> Surat Kelulusan JPN
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- New/Edit Form -->
<?php
$formData = $permohonan ?? [
    'id' => '',
    'peringkat' => '',
    'nama_program' => '',
    'tarikh_mula' => '',
    'tarikh_tamat' => '',
    'kaedah' => '',
    'tempat' => '',
    'kategori_peserta' => '[]',
    'penganjur_utama' => '',
    'penganjur_bersama' => '',
    'nama_pengetua' => '',
    'telefon_pengetua' => '',
    'email_pengetua' => '',
    'nama_gpk' => '',
    'telefon_gpk' => '',
    'email_gpk' => '',
    'nama_penyelaras' => '',
    'telefon_penyelaras' => '',
    'email_penyelaras' => '',
];
$kategoriSelected = json_decode($formData['kategori_peserta'], true) ?: [];
?>

<div class="page-header">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2">
            <li class="breadcrumb-item"><a href="<?= App::baseUrl('permohonan.php') ?>">Permohonan</a></li>
            <li class="breadcrumb-item active"><?= $action === 'new' ? 'Baru' : 'Edit' ?></li>
        </ol>
    </nav>
    <h1 class="page-title"><?= $action === 'new' ? 'Permohonan Baru' : 'Edit Permohonan' ?></h1>
    <p class="page-subtitle mb-0">Sila lengkapkan maklumat permohonan program PGB Berkarya</p>
</div>

<form method="POST" action="permohonan.php" enctype="multipart/form-data" id="permohonan-form">
    <input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">
    <input type="hidden" name="id" value="<?= $formData['id'] ?? '' ?>">

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- Borang Permohonan -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-file-earmark-text me-2"></i>Borang Permohonan</h5>
                </div>
                <div class="card-body">
                    <!-- Peringkat -->
                    <div class="mb-4">
                        <label class="form-label fw-medium">Peringkat Program <span class="text-danger">*</span></label>
                        <div class="d-flex gap-4">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="peringkat" id="peringkatDaerah"
                                       value="daerah" <?= $formData['peringkat'] === 'daerah' ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="peringkatDaerah">Peringkat Daerah</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="peringkat" id="peringkatNegeri"
                                       value="negeri" <?= $formData['peringkat'] === 'negeri' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="peringkatNegeri">Peringkat Negeri</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="nama_program" class="form-label">Nama Program <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_program" name="nama_program"
                                   value="<?= htmlspecialchars($formData['nama_program']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tarikh Mula Program <span class="text-danger">*</span></label>
                            <input type="hidden" id="tarikh_mula" name="tarikh_mula" value="<?= $formData['tarikh_mula'] ?>">
                            <input type="hidden" id="tarikh_mula_picker" class="flatpickr-input">
                            <?php
                            $tarikhMulaParts = !empty($formData['tarikh_mula']) ? explode('-', $formData['tarikh_mula']) : ['', '', ''];
                            ?>
                            <div class="input-group">
                                <select class="form-select date-day" id="tarikh_mula_hari" data-target="tarikh_mula" required style="flex: 0 0 25%;">
                                    <option value="">Hari</option>
                                    <?php for ($d = 1; $d <= 31; $d++): ?>
                                    <option value="<?= $d ?>" <?= (int)($tarikhMulaParts[2] ?? 0) === $d ? 'selected' : '' ?>><?= $d ?></option>
                                    <?php endfor; ?>
                                </select>
                                <select class="form-select date-month" id="tarikh_mula_bulan" data-target="tarikh_mula" required style="flex: 0 0 40%;">
                                    <option value="">Bulan</option>
                                    <?php
                                    $bulanList = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
                                    foreach ($bulanList as $i => $bulan):
                                    ?>
                                    <option value="<?= $i + 1 ?>" <?= (int)($tarikhMulaParts[1] ?? 0) === ($i + 1) ? 'selected' : '' ?>><?= $bulan ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select class="form-select date-year" id="tarikh_mula_tahun" data-target="tarikh_mula" required style="flex: 0 0 23%;">
                                    <option value="">Tahun</option>
                                    <?php for ($y = date('Y'); $y <= date('Y') + 2; $y++): ?>
                                    <option value="<?= $y ?>" <?= (int)($tarikhMulaParts[0] ?? 0) === $y ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                                <button type="button" class="btn btn-outline-secondary calendar-btn" data-target="tarikh_mula" title="Buka Kalendar">
                                    <i class="bi bi-calendar3"></i>
                                </button>
                            </div>
                            <div class="form-text" id="tarikh_mula_day"></div>
                            <div class="form-text text-info" id="tarikh_mula_info"></div>
                            <div class="invalid-feedback" id="tarikh_mula_error" style="display: none;"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tarikh Tamat Program <span class="text-danger">*</span></label>
                            <input type="hidden" id="tarikh_tamat" name="tarikh_tamat" value="<?= $formData['tarikh_tamat'] ?>">
                            <input type="hidden" id="tarikh_tamat_picker" class="flatpickr-input">
                            <?php
                            $tarikhTamatParts = !empty($formData['tarikh_tamat']) ? explode('-', $formData['tarikh_tamat']) : ['', '', ''];
                            ?>
                            <div class="input-group">
                                <select class="form-select date-day" id="tarikh_tamat_hari" data-target="tarikh_tamat" required style="flex: 0 0 25%;">
                                    <option value="">Hari</option>
                                    <?php for ($d = 1; $d <= 31; $d++): ?>
                                    <option value="<?= $d ?>" <?= (int)($tarikhTamatParts[2] ?? 0) === $d ? 'selected' : '' ?>><?= $d ?></option>
                                    <?php endfor; ?>
                                </select>
                                <select class="form-select date-month" id="tarikh_tamat_bulan" data-target="tarikh_tamat" required style="flex: 0 0 40%;">
                                    <option value="">Bulan</option>
                                    <?php foreach ($bulanList as $i => $bulan): ?>
                                    <option value="<?= $i + 1 ?>" <?= (int)($tarikhTamatParts[1] ?? 0) === ($i + 1) ? 'selected' : '' ?>><?= $bulan ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select class="form-select date-year" id="tarikh_tamat_tahun" data-target="tarikh_tamat" required style="flex: 0 0 23%;">
                                    <option value="">Tahun</option>
                                    <?php for ($y = date('Y'); $y <= date('Y') + 2; $y++): ?>
                                    <option value="<?= $y ?>" <?= (int)($tarikhTamatParts[0] ?? 0) === $y ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                                <button type="button" class="btn btn-outline-secondary calendar-btn" data-target="tarikh_tamat" title="Buka Kalendar">
                                    <i class="bi bi-calendar3"></i>
                                </button>
                            </div>
                            <div class="form-text" id="tarikh_tamat_day"></div>
                            <div class="form-text text-danger" id="tarikh_tamat_error" style="display: none;"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kaedah Program <span class="text-danger">*</span></label>
                            <select class="form-select" name="kaedah" required>
                                <option value="">-- Pilih Kaedah --</option>
                                <?php foreach (App::config('kaedah') as $key => $label): ?>
                                <option value="<?= $key ?>" <?= $formData['kaedah'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="tempat" class="form-label">Tempat Program <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="tempat" name="tempat"
                                   value="<?= htmlspecialchars($formData['tempat']) ?>" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Kategori Sekolah Peserta <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <?php foreach (App::config('kategori_sekolah') as $key => $label): ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="kategori_peserta[]"
                                               id="kat_<?= $key ?>" value="<?= $key ?>"
                                               <?= in_array($key, $kategoriSelected) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="kat_<?= $key ?>"><?= $label ?></label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="penganjur_utama" class="form-label">Penganjur Utama <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="penganjur_utama" name="penganjur_utama"
                                   value="<?= htmlspecialchars($formData['penganjur_utama']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="penganjur_bersama" class="form-label">Penganjur Bersama (Jika Ada)</label>
                            <input type="text" class="form-control" id="penganjur_bersama" name="penganjur_bersama"
                                   value="<?= htmlspecialchars($formData['penganjur_bersama']) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Maklumat Pemohon -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-people me-2"></i>Maklumat Pemohon</h5>
                </div>
                <div class="card-body">
                    <!-- Pengetua -->
                    <h6 class="text-muted mb-3">Pengetua / Guru Besar</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_pengetua"
                                   value="<?= htmlspecialchars($formData['nama_pengetua']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">No. Telefon <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="telefon_pengetua"
                                   value="<?= htmlspecialchars($formData['telefon_pengetua']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email_pengetua"
                                   value="<?= htmlspecialchars($formData['email_pengetua']) ?>" required>
                        </div>
                    </div>

                    <!-- GPK Kokurikulum -->
                    <h6 class="text-muted mb-3">Guru Penolong Kanan Kokurikulum</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_gpk"
                                   value="<?= htmlspecialchars($formData['nama_gpk']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">No. Telefon <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="telefon_gpk"
                                   value="<?= htmlspecialchars($formData['telefon_gpk']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email_gpk"
                                   value="<?= htmlspecialchars($formData['email_gpk']) ?>" required>
                        </div>
                    </div>

                    <!-- Guru Penyelaras -->
                    <h6 class="text-muted mb-3">Guru Penyelaras Program</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_penyelaras"
                                   value="<?= htmlspecialchars($formData['nama_penyelaras']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">No. Telefon <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="telefon_penyelaras"
                                   value="<?= htmlspecialchars($formData['telefon_penyelaras']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email_penyelaras"
                                   value="<?= htmlspecialchars($formData['email_penyelaras']) ?>" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Muat Naik Dokumen -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title"><i class="bi bi-cloud-upload me-2"></i>Muat Naik Dokumen</h5>
                </div>
                <div class="card-body">
                    <!-- Kertas Kerja -->
                    <div class="mb-4">
                        <label class="form-label">Kertas Kerja <span class="text-danger">*</span></label>
                        <div class="file-upload-wrapper" id="wrapper_fail_kertas_kerja">
                            <input type="file" name="fail_kertas_kerja" id="fail_kertas_kerja"
                                   accept=".pdf,.doc,.docx"
                                   data-allowed-types="pdf,doc,docx"
                                   data-max-size="10485760"
                                   <?= $action === 'new' ? 'required' : '' ?>>
                            <i class="bi bi-cloud-upload file-upload-icon"></i>
                            <p class="file-upload-text mb-0">Klik atau seret fail ke sini</p>
                            <small class="text-muted">PDF, DOC, DOCX (Maks 10MB)</small>
                        </div>
                        <div class="file-error alert alert-danger mt-2 py-2 d-none" id="error_fail_kertas_kerja"></div>
                        <div class="file-success alert alert-success mt-2 py-2 d-none" id="success_fail_kertas_kerja"></div>
                        <?php if (!empty($formData['fail_kertas_kerja'])): ?>
                        <div class="file-preview mt-2">
                            <i class="bi bi-file-earmark-check text-success me-2"></i>
                            <a href="<?= App::baseUrl('uploads/' . $formData['fail_kertas_kerja']) ?>" target="_blank">
                                Lihat fail sedia ada
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Template Sijil -->
                    <div class="mb-4">
                        <label class="form-label">Template Sijil <span class="text-danger">*</span></label>
                        <div class="file-upload-wrapper" id="wrapper_fail_template_sijil">
                            <input type="file" name="fail_template_sijil" id="fail_template_sijil"
                                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                   data-allowed-types="pdf,doc,docx,jpg,jpeg,png"
                                   data-max-size="10485760"
                                   <?= $action === 'new' ? 'required' : '' ?>>
                            <i class="bi bi-cloud-upload file-upload-icon"></i>
                            <p class="file-upload-text mb-0">Klik atau seret fail ke sini</p>
                            <small class="text-muted">PDF, DOC, JPG, PNG (Maks 10MB)</small>
                        </div>
                        <div class="file-error alert alert-danger mt-2 py-2 d-none" id="error_fail_template_sijil"></div>
                        <div class="file-success alert alert-success mt-2 py-2 d-none" id="success_fail_template_sijil"></div>
                        <?php if (!empty($formData['fail_template_sijil'])): ?>
                        <div class="file-preview mt-2">
                            <i class="bi bi-file-earmark-check text-success me-2"></i>
                            <a href="<?= App::baseUrl('uploads/' . $formData['fail_template_sijil']) ?>" target="_blank">
                                Lihat fail sedia ada
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Poster -->
                    <div class="mb-3">
                        <label class="form-label">Poster Program <span class="text-danger">*</span></label>
                        <div class="file-upload-wrapper" id="wrapper_fail_poster">
                            <input type="file" name="fail_poster" id="fail_poster"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   data-allowed-types="pdf,jpg,jpeg,png"
                                   data-max-size="10485760"
                                   <?= $action === 'new' ? 'required' : '' ?>>
                            <i class="bi bi-cloud-upload file-upload-icon"></i>
                            <p class="file-upload-text mb-0">Klik atau seret fail ke sini</p>
                            <small class="text-muted">PDF, JPG, PNG (Maks 10MB)</small>
                        </div>
                        <div class="file-error alert alert-danger mt-2 py-2 d-none" id="error_fail_poster"></div>
                        <div class="file-success alert alert-success mt-2 py-2 d-none" id="success_fail_poster"></div>
                        <?php if (!empty($formData['fail_poster'])): ?>
                        <div class="file-preview mt-2">
                            <i class="bi bi-file-earmark-check text-success me-2"></i>
                            <a href="<?= App::baseUrl('uploads/' . $formData['fail_poster']) ?>" target="_blank">
                                Lihat fail sedia ada
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="card">
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <button type="submit" name="action" value="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-send me-2"></i> Hantar Permohonan
                        </button>
                        <button type="submit" name="action" value="save" class="btn btn-outline-secondary" formnovalidate>
                            <i class="bi bi-save me-2"></i> Simpan Sebagai Draf
                        </button>
                        <a href="<?= App::baseUrl('permohonan.php') ?>" class="btn btn-outline-danger">
                            <i class="bi bi-x-lg me-2"></i> Batal
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php endif; ?>

<?php if ($action === 'new' || $action === 'edit'): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ============== DATE PICKER WITH CALENDAR ==============
    const bulanNames = ['', 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
    const hariNames = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu'];
    const MIN_DAYS_DAERAH = 30;
    const MIN_DAYS_NEGERI = 45;

    // Malaysian locale for Flatpickr
    const MalaysianLocale = {
        weekdays: { shorthand: ["Ahd", "Isn", "Sel", "Rab", "Kha", "Jum", "Sab"], longhand: ["Ahad", "Isnin", "Selasa", "Rabu", "Khamis", "Jumaat", "Sabtu"] },
        months: { shorthand: ["Jan", "Feb", "Mac", "Apr", "Mei", "Jun", "Jul", "Ogo", "Sep", "Okt", "Nov", "Dis"], longhand: ["Januari", "Februari", "Mac", "April", "Mei", "Jun", "Julai", "Ogos", "September", "Oktober", "November", "Disember"] },
        firstDayOfWeek: 1
    };

    // Store Flatpickr instances
    const flatpickrInstances = {};

    // Initialize Flatpickr for each date field
    ['tarikh_mula', 'tarikh_tamat'].forEach(function(target) {
        flatpickrInstances[target] = flatpickr('#' + target + '_picker', {
            locale: MalaysianLocale,
            dateFormat: 'Y-m-d',
            minDate: 'today',
            onChange: function(selectedDates, dateStr) {
                if (selectedDates.length > 0) {
                    const date = selectedDates[0];
                    document.getElementById(target + '_hari').value = date.getDate();
                    document.getElementById(target + '_bulan').value = date.getMonth() + 1;
                    document.getElementById(target + '_tahun').value = date.getFullYear();
                    document.getElementById(target).value = dateStr;
                    updateDayDisplay(target);
                    validateTarikhMula();
                    validateTarikhTamat();
                }
            }
        });
    });

    // Calendar button click handlers
    document.querySelectorAll('.calendar-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const target = this.dataset.target;
            flatpickrInstances[target].open();
        });
    });

    // Get minimum date based on peringkat
    function getMinDate() {
        const peringkat = document.querySelector('input[name="peringkat"]:checked');
        const minDays = peringkat && peringkat.value === 'negeri' ? MIN_DAYS_NEGERI : MIN_DAYS_DAERAH;
        const minDate = new Date();
        minDate.setDate(minDate.getDate() + minDays);
        return { date: minDate, days: minDays };
    }

    // Format date to display string
    function formatDateDisplay(date) {
        return date.getDate() + ' ' + bulanNames[date.getMonth() + 1] + ' ' + date.getFullYear();
    }

    // Update day of week display
    function updateDayDisplay(target) {
        const day = document.getElementById(target + '_hari').value;
        const month = document.getElementById(target + '_bulan').value;
        const year = document.getElementById(target + '_tahun').value;
        const dayEl = document.getElementById(target + '_day');

        if (day && month && year) {
            const date = new Date(year, month - 1, day);
            const dayName = hariNames[date.getDay()];
            dayEl.innerHTML = '<i class="bi bi-calendar-check text-success me-1"></i><strong>' + dayName + '</strong>, ' + day + ' ' + bulanNames[parseInt(month)] + ' ' + year;
        } else {
            dayEl.innerHTML = '';
        }
    }

    // Update hidden input from dropdowns
    function updateHiddenDate(target) {
        const day = document.getElementById(target + '_hari').value;
        const month = document.getElementById(target + '_bulan').value;
        const year = document.getElementById(target + '_tahun').value;
        const hidden = document.getElementById(target);

        if (day && month && year) {
            const dateStr = year + '-' + month.padStart(2, '0') + '-' + day.padStart(2, '0');
            hidden.value = dateStr;
            // Sync with Flatpickr
            flatpickrInstances[target].setDate(dateStr, false);
            return new Date(year, month - 1, day);
        }
        hidden.value = '';
        return null;
    }

    // Validate tarikh mula (minimum date check)
    function validateTarikhMula() {
        const selectedDate = updateHiddenDate('tarikh_mula');
        updateDayDisplay('tarikh_mula');
        const infoEl = document.getElementById('tarikh_mula_info');
        const errorEl = document.getElementById('tarikh_mula_error');
        const selects = document.querySelectorAll('#tarikh_mula_hari, #tarikh_mula_bulan, #tarikh_mula_tahun');

        const { date: minDate, days: minDays } = getMinDate();
        const peringkatText = minDays === MIN_DAYS_NEGERI ? 'Negeri' : 'Daerah';

        // Update Flatpickr min date
        flatpickrInstances['tarikh_mula'].set('minDate', minDate);

        // Show info
        infoEl.innerHTML = '<i class="bi bi-info-circle me-1"></i>Peringkat ' + peringkatText + ': Tarikh terawal adalah <strong>' + formatDateDisplay(minDate) + '</strong> (' + minDays + ' hari dari sekarang)';

        if (selectedDate) {
            const selected = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), selectedDate.getDate());
            const min = new Date(minDate.getFullYear(), minDate.getMonth(), minDate.getDate());

            if (selected < min) {
                errorEl.textContent = 'Tarikh mesti sekurang-kurangnya ' + minDays + ' hari dari sekarang untuk peringkat ' + peringkatText;
                errorEl.style.display = 'block';
                selects.forEach(s => s.classList.add('is-invalid'));
                return false;
            } else {
                errorEl.style.display = 'none';
                selects.forEach(s => s.classList.remove('is-invalid'));
                return true;
            }
        }
        return false;
    }

    // Validate tarikh tamat (must be >= tarikh mula)
    function validateTarikhTamat() {
        const tarikhMula = updateHiddenDate('tarikh_mula');
        const tarikhTamat = updateHiddenDate('tarikh_tamat');
        updateDayDisplay('tarikh_tamat');
        const errorEl = document.getElementById('tarikh_tamat_error');
        const selects = document.querySelectorAll('#tarikh_tamat_hari, #tarikh_tamat_bulan, #tarikh_tamat_tahun');

        if (tarikhMula && tarikhTamat) {
            if (tarikhTamat < tarikhMula) {
                errorEl.textContent = 'Tarikh tamat tidak boleh lebih awal dari tarikh mula';
                errorEl.style.display = 'block';
                selects.forEach(s => s.classList.add('is-invalid'));
                return false;
            } else {
                errorEl.style.display = 'none';
                selects.forEach(s => s.classList.remove('is-invalid'));
                return true;
            }
        }
        return false;
    }

    // Add event listeners to all date dropdowns
    document.querySelectorAll('.date-day, .date-month, .date-year').forEach(function(select) {
        select.addEventListener('change', function() {
            validateTarikhMula();
            validateTarikhTamat();
        });
    });

    // Update validation when peringkat changes
    document.querySelectorAll('input[name="peringkat"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            validateTarikhMula();
        });
    });

    // Initial validation on page load
    validateTarikhMula();
    validateTarikhTamat();

    // Form submission validation
    document.getElementById('permohonan-form').addEventListener('submit', function(e) {
        const submitBtn = e.submitter;

        // Only validate dates on actual submit, not draft save
        if (submitBtn && submitBtn.value === 'submit') {
            const isTarikhMulaValid = validateTarikhMula();
            const isTarikhTamatValid = validateTarikhTamat();

            if (!isTarikhMulaValid || !isTarikhTamatValid) {
                e.preventDefault();
                alert('Sila betulkan tarikh program sebelum menghantar permohonan.');
                return false;
            }
        }
    });

    // ============== FILE UPLOAD VALIDATION ==============
    const fileInputs = document.querySelectorAll('input[type="file"]');

    fileInputs.forEach(function(input) {
        input.addEventListener('change', function() {
            validateFile(this);
        });
    });

    function validateFile(input) {
        const file = input.files[0];
        const fieldName = input.id;
        const wrapper = document.getElementById('wrapper_' + fieldName);
        const errorDiv = document.getElementById('error_' + fieldName);
        const successDiv = document.getElementById('success_' + fieldName);
        const allowedTypes = input.dataset.allowedTypes.split(',');
        const maxSize = parseInt(input.dataset.maxSize);

        // Reset states
        errorDiv.classList.add('d-none');
        successDiv.classList.add('d-none');
        wrapper.classList.remove('border-danger', 'border-success');
        errorDiv.innerHTML = '';
        successDiv.innerHTML = '';

        if (!file) return;

        const errors = [];
        const fileName = file.name;
        const fileSize = file.size;
        const fileExtension = fileName.split('.').pop().toLowerCase();

        // Check file type
        if (!allowedTypes.includes(fileExtension)) {
            errors.push('<i class="bi bi-exclamation-triangle-fill me-2"></i>Jenis fail tidak dibenarkan. Hanya fail <strong>' + allowedTypes.join(', ').toUpperCase() + '</strong> sahaja.');
        }

        // Check file size
        if (fileSize > maxSize) {
            const sizeMB = (fileSize / 1024 / 1024).toFixed(2);
            const maxMB = (maxSize / 1024 / 1024).toFixed(0);
            errors.push('<i class="bi bi-exclamation-triangle-fill me-2"></i>Saiz fail terlalu besar (' + sizeMB + ' MB). Saiz maksimum adalah <strong>' + maxMB + ' MB</strong>.');
        }

        if (errors.length > 0) {
            // Show errors
            errorDiv.innerHTML = errors.join('<br>');
            errorDiv.classList.remove('d-none');
            wrapper.classList.add('border-danger');

            // Clear the input
            input.value = '';
        } else {
            // Show success
            const sizeMB = (fileSize / 1024 / 1024).toFixed(2);
            successDiv.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i><strong>' + fileName + '</strong> (' + sizeMB + ' MB) - Sedia untuk dimuat naik';
            successDiv.classList.remove('d-none');
            wrapper.classList.add('border-success');
        }
    }

    // Form submission validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const submitBtn = e.submitter;
        if (submitBtn && submitBtn.value === 'submit') {
            const errors = document.querySelectorAll('.file-error:not(.d-none)');
            if (errors.length > 0) {
                e.preventDefault();
                alert('Sila betulkan ralat pada fail yang dimuat naik sebelum menghantar permohonan.');
                errors[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });
});
</script>

<style>
.file-upload-wrapper.border-danger {
    border: 2px dashed #dc3545 !important;
    background-color: #fff5f5;
}
.file-upload-wrapper.border-success {
    border: 2px dashed #198754 !important;
    background-color: #f0fff4;
}
</style>
<?php endif; ?>

<?php if ($action === 'view'): ?>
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
<?php endif; ?>

<?php include __DIR__ . '/templates/footer.php'; ?>
