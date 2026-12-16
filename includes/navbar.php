<?php

declare(strict_types=1);

/**
 * Top navbar with heading, soft breadcrumb, and user chip.
 */

$displayName = (string) ($currentUser['nama_lengkap'] ?? '');
$displayRole = (string) ($currentUser['role'] ?? '');
$initials = '';
foreach (preg_split('/\s+/', trim($displayName)) ?: [] as $part) {
    if ($part !== '') {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    if (mb_strlen($initials) >= 2) {
        break;
    }
}
if ($initials === '') {
    $initials = 'U';
}

$breadcrumbMap = [
    'dashboard'  => 'Utama',
    'barang'     => 'Master Data',
    'kriteria'   => 'Master Data',
    'bobot'      => 'Master Data',
    'analisa'    => 'Analisa',
    'permintaan' => 'Operasional',
    'laporan'    => 'Operasional',
];
$crumb = $breadcrumbMap[(string) ($activeMenu ?? '')] ?? 'Aplikasi';
?>
<div class="app-content flex-grow-1">
    <nav class="navbar app-topbar navbar-expand px-3 px-md-4">
        <button class="btn btn-outline-secondary btn-sm me-2 d-lg-none" type="button" id="sidebarToggle" aria-label="Buka menu">
            <i class="bi bi-list"></i>
        </button>
        <div class="me-auto">
            <div class="page-breadcrumb"><?= e($crumb) ?> / <?= e($pageTitle) ?></div>
            <div class="page-heading"><?= e($pageTitle) ?></div>
        </div>
        <div class="d-flex align-items-center gap-2 gap-md-3">
            <button
                type="button"
                class="theme-toggle"
                data-theme-toggle
                aria-label="Aktifkan mode gelap"
                aria-pressed="false"
                title="Mode gelap"
            >
                <i class="bi bi-moon-stars icon-moon" aria-hidden="true"></i>
                <i class="bi bi-sun icon-sun" aria-hidden="true"></i>
            </button>
            <div class="user-chip d-none d-sm-inline-flex" title="<?= e($displayName) ?>">
                <span class="user-chip-avatar"><?= e($initials) ?></span>
                <span class="small pe-1">
                    <span class="d-block fw-semibold user-chip-name lh-1"><?= e($displayName) ?></span>
                    <span class="text-muted text-uppercase" style="font-size: 0.68rem;"><?= e($displayRole) ?></span>
                </span>
            </div>
            <a class="btn btn-outline-danger btn-sm" href="<?= e(url('modules/auth/logout.php')) ?>">
                <i class="bi bi-box-arrow-right"></i>
                <span class="d-none d-md-inline">Logout</span>
            </a>
        </div>
    </nav>

    <main class="p-3 p-md-4">
        <?php if ($flash !== null): ?>
            <?php
            $flashType = (string) ($flash['type'] ?? 'info');
            $flashIcon = match ($flashType) {
                'success' => 'bi-check-circle',
                'danger'  => 'bi-exclamation-triangle',
                'warning' => 'bi-exclamation-circle',
                default   => 'bi-info-circle',
            };
            ?>
            <div class="alert alert-<?= e($flashType) ?> alert-dismissible fade show d-flex align-items-start gap-2" role="alert" data-autohide="true">
                <i class="bi <?= e($flashIcon) ?> mt-1" aria-hidden="true"></i>
                <div class="flex-grow-1"><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>
