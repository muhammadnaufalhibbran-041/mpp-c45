<?php

declare(strict_types=1);

/**
 * Minimal dashboard shell for Fase 1 DoD (full UI in Fase 2).
 */

require_once __DIR__ . '/../../config/auth_check.php';
requireLogin();

$user = currentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — MPP C4.5</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <span class="navbar-brand mb-0 h1">MPP C4.5</span>
        <div class="d-flex align-items-center gap-3 text-white-50 small">
            <span><?= e($user['nama_lengkap'] ?? '') ?> (<?= e($user['role'] ?? '') ?>)</span>
            <a class="btn btn-outline-light btn-sm" href="<?= e(url('modules/auth/logout.php')) ?>">Logout</a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h1 class="h4 mb-2">Dashboard</h1>
            <p class="text-muted mb-0">
                Fondasi Fase 1 siap. Modul layout lengkap dan data master akan dikerjakan di Fase 2.
            </p>
        </div>
    </div>

    <?php if (($user['role'] ?? '') === 'admin'): ?>
        <div class="mt-3">
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('modules/barang/index.php')) ?>">
                Uji akses Admin → Modul Barang
            </a>
        </div>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
