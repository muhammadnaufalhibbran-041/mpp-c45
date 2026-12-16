<?php

declare(strict_types=1);

/**
 * Dashboard ringkas — layout lengkap (metrik analitik di Fase 6).
 */

require_once __DIR__ . '/../../config/auth_check.php';
requireLogin();

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
$user = currentUser();
$role = (string) ($user['role'] ?? '');

$totalBarang = 0;
$totalKriteria = 0;
$totalSubkriteria = 0;

try {
    $totalBarang = (int) db()->query('SELECT COUNT(*) FROM barang')->fetchColumn();
    $totalKriteria = (int) db()->query('SELECT COUNT(*) FROM kriteria')->fetchColumn();
    $totalSubkriteria = (int) db()->query('SELECT COUNT(*) FROM subkriteria')->fetchColumn();
} catch (PDOException $e) {
    error_log('dashboard stats failed: ' . $e->getMessage());
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="mb-3">
    <h1 class="h4 mb-1">Selamat datang, <?= e((string) ($user['nama_lengkap'] ?? '')) ?></h1>
    <p class="text-muted mb-0">Ringkasan data master sistem inventory gudang.</p>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Barang</div>
                <div class="fs-3 fw-semibold"><?= e((string) $totalBarang) ?></div>
            </div>
        </div>
    </div>
    <?php if ($role === 'admin'): ?>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Kriteria</div>
                    <div class="fs-3 fw-semibold"><?= e((string) $totalKriteria) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Subkriteria</div>
                    <div class="fs-3 fw-semibold"><?= e((string) $totalSubkriteria) ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($role === 'admin'): ?>
    <div class="mt-4 d-flex flex-wrap gap-2">
        <a class="btn btn-primary btn-sm" href="<?= e(url('modules/barang/index.php')) ?>">
            <i class="bi bi-boxes"></i> Kelola Barang
        </a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('modules/kriteria/index.php')) ?>">
            <i class="bi bi-list-check"></i> Kelola Kriteria
        </a>
    </div>
<?php else: ?>
    <div class="alert alert-info mt-4 mb-0">
        Modul permintaan barang akan tersedia pada fase berikutnya.
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
