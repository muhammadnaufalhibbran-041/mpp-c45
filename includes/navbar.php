<?php

declare(strict_types=1);

/**
 * Top navbar with user profile and logout.
 */

$displayName = (string) ($currentUser['nama_lengkap'] ?? '');
$displayRole = (string) ($currentUser['role'] ?? '');
?>
<div class="app-content flex-grow-1">
    <nav class="navbar navbar-expand navbar-light bg-white border-bottom px-3">
        <button class="btn btn-outline-secondary btn-sm me-2 d-lg-none" type="button" id="sidebarToggle" aria-label="Toggle menu">
            <i class="bi bi-list"></i>
        </button>
        <span class="navbar-text fw-semibold"><?= e($pageTitle) ?></span>
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="small text-muted d-none d-sm-inline">
                <?= e($displayName) ?>
                <span class="badge text-bg-secondary text-uppercase"><?= e($displayRole) ?></span>
            </span>
            <a class="btn btn-outline-danger btn-sm" href="<?= e(url('modules/auth/logout.php')) ?>">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </nav>

    <main class="p-3 p-md-4">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
