<?php
/**
 * Admin Header Template
 */

use Core\App;
use Core\Auth;

$currentPage = $currentPage ?? '';
$pageTitle = $pageTitle ?? 'Panel Pentadbiran';
$isPPD = Auth::isPPD();
$isJPN = Auth::isJPN();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= App::config('short_name') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= App::asset('css/style.css') ?>" rel="stylesheet">
    <style>
        .navbar-admin {
            background: linear-gradient(135deg, #2d5016 0%, #4a7c23 100%) !important;
        }
        .sidebar {
            position: fixed;
            top: 70px;
            left: 0;
            bottom: 0;
            width: 250px;
            background: #fff;
            border-right: 1px solid #dee2e6;
            overflow-y: auto;
            z-index: 100;
        }
        .sidebar .nav-link {
            color: #333;
            padding: 0.75rem 1.25rem;
            border-radius: 0;
            border-left: 3px solid transparent;
        }
        .sidebar .nav-link:hover {
            background: #f8f9fa;
            border-left-color: #2d5016;
        }
        .sidebar .nav-link.active {
            background: #e8f5e0;
            border-left-color: #2d5016;
            color: #2d5016;
            font-weight: 600;
        }
        .sidebar .nav-link i {
            width: 24px;
        }
        .sidebar-header {
            padding: 1rem 1.25rem;
            font-weight: 600;
            color: #6c757d;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .main-content-admin {
            margin-left: 250px;
            margin-top: 70px;
            min-height: calc(100vh - 70px);
        }
        @media (max-width: 991px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content-admin {
                margin-left: 0;
            }
        }
        .badge-ppd { background: #2d5016; }
        .badge-jpn { background: #6f42c1; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-admin fixed-top shadow-sm">
        <div class="container-fluid">
            <button class="btn btn-link text-white d-lg-none me-2" type="button" onclick="toggleSidebar()">
                <i class="bi bi-list fs-4"></i>
            </button>
            <a class="navbar-brand d-flex align-items-center" href="<?= App::baseUrl('admin/index.php') ?>">
                <i class="bi bi-shield-fill me-2"></i>
                <span class="fw-bold"><?= App::config('short_name') ?></span>
                <span class="badge <?= $isJPN ? 'badge-jpn' : 'badge-ppd' ?> ms-2">
                    <?= $isJPN ? 'JPN' : 'PPD' ?>
                </span>
            </a>

            <div class="d-flex align-items-center">
                <div class="dropdown">
                    <a class="nav-link dropdown-toggle text-white d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i>
                        <span class="d-none d-md-inline"><?= htmlspecialchars(App::user('nama')) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <span class="dropdown-item-text">
                                <small class="text-muted"><?= htmlspecialchars(App::user('username')) ?></small><br>
                                <strong><?= htmlspecialchars(App::user('level_name')) ?></strong>
                                <?php if ($isJPN): ?>
                                <br><small>JPN Johor</small>
                                <?php elseif ($isPPD && App::user('ppd')): ?>
                                <br><small><?= htmlspecialchars(App::user('ppd')) ?></small>
                                <?php endif; ?>
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?= App::baseUrl($isJPN ? 'admin/jpn-tetapan.php' : 'admin/ppd-tetapan.php') ?>">
                                <i class="bi bi-gear me-2"></i> Tetapan
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?= App::baseUrl($isJPN ? 'admin/jpn-logout.php' : 'admin/ppd-logout.php') ?>">
                                <i class="bi bi-box-arrow-right me-2"></i> Log Keluar
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">Menu Utama</div>
        <nav class="nav flex-column">
            <a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="<?= App::baseUrl('admin/index.php') ?>">
                <i class="bi bi-speedometer2 me-2"></i> Dashboard
            </a>

            <?php if ($isPPD): ?>
            <!-- Menu PPD -->
            <div class="sidebar-header">Verifikasi Permohonan</div>
            <a class="nav-link <?= $currentPage === 'verifikasi-daerah' ? 'active' : '' ?>" href="<?= App::baseUrl('admin/verifikasi-daerah.php') ?>">
                <i class="bi bi-building me-2"></i> Program Daerah
            </a>
            <a class="nav-link <?= $currentPage === 'verifikasi-negeri' ? 'active' : '' ?>" href="<?= App::baseUrl('admin/verifikasi-negeri.php') ?>">
                <i class="bi bi-flag me-2"></i> Program Negeri
            </a>

            <div class="sidebar-header">Senarai</div>
            <a class="nav-link <?= $currentPage === 'sekolah' ? 'active' : '' ?>" href="<?= App::baseUrl('admin/sekolah.php') ?>">
                <i class="bi bi-building me-2"></i> Sekolah
            </a>
            <?php endif; ?>

            <?php if ($isJPN): ?>
            <!-- Menu JPN -->
            <div class="sidebar-header">Verifikasi JPN</div>
            <a class="nav-link <?= $currentPage === 'jpn-verifikasi' ? 'active' : '' ?>" href="<?= App::baseUrl('admin/jpn-verifikasi.php') ?>">
                <i class="bi bi-check2-square me-2"></i> Program Negeri
            </a>

            <div class="sidebar-header">Laporan</div>
            <a class="nav-link <?= $currentPage === 'jpn-laporan' ? 'active' : '' ?>" href="<?= App::baseUrl('admin/jpn-laporan.php') ?>">
                <i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan Keseluruhan
            </a>

            <div class="sidebar-header">Pengurusan</div>
            <a class="nav-link <?= $currentPage === 'jpn-ppd' ? 'active' : '' ?>" href="<?= App::baseUrl('admin/jpn-ppd.php') ?>">
                <i class="bi bi-diagram-3 me-2"></i> Senarai PPD
            </a>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Main Content -->
    <main class="main-content-admin">
        <div class="container-fluid py-4">
            <?php
            $flash = App::getFlash();
            if ($flash):
            ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
