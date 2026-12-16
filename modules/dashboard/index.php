<?php

declare(strict_types=1);

/**
 * Analytics dashboard — summary cards + Chart.js kelayakan distribution.
 */

require_once __DIR__ . '/../../config/auth_check.php';
requireLogin();

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
$pageScripts = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
    url('assets/js/dashboard.js'),
];
$user = currentUser();
$role = (string) ($user['role'] ?? '');

$totalBarang = 0;
$barangLayak = 0;
$barangTidakLayak = 0;
$permintaanPending = 0;
$belumKlasifikasi = 0;

try {
    $totalBarang = (int) db()->query('SELECT COUNT(*) FROM barang')->fetchColumn();

    // Prefer status_prediksi; fall back to status_aktual when prediction is empty.
    $rowKelayakan = db()->query(
        "SELECT
            SUM(CASE
                WHEN COALESCE(status_prediksi, status_aktual) = 'Layak' THEN 1 ELSE 0
            END) AS layak,
            SUM(CASE
                WHEN COALESCE(status_prediksi, status_aktual) = 'Tidak Layak' THEN 1 ELSE 0
            END) AS tidak_layak
         FROM transformasi_data"
    )->fetch();

    $barangLayak = (int) ($rowKelayakan['layak'] ?? 0);
    $barangTidakLayak = (int) ($rowKelayakan['tidak_layak'] ?? 0);
    $belumKlasifikasi = max(0, $totalBarang - $barangLayak - $barangTidakLayak);

    if ($role === 'admin') {
        $permintaanPending = (int) db()->query(
            "SELECT COUNT(*) FROM permintaan_barang WHERE status = 'Pending'"
        )->fetchColumn();
    } else {
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM permintaan_barang
             WHERE status = 'Pending' AND user_id = :user_id"
        );
        $stmt->execute(['user_id' => (int) ($user['id'] ?? 0)]);
        $permintaanPending = (int) $stmt->fetchColumn();
    }
} catch (PDOException $e) {
    error_log('dashboard stats failed: ' . $e->getMessage());
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="mb-3">
    <h1 class="h4 mb-1">Selamat datang, <?= e((string) ($user['nama_lengkap'] ?? '')) ?></h1>
    <p class="text-muted mb-0">Ringkasan eksekutif inventory gudang &amp; klasifikasi kelayakan.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Barang</div>
                <div class="fs-3 fw-semibold"><?= e((string) $totalBarang) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Barang Layak</div>
                <div class="fs-3 fw-semibold text-success"><?= e((string) $barangLayak) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Barang Tidak Layak</div>
                <div class="fs-3 fw-semibold text-danger"><?= e((string) $barangTidakLayak) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Permintaan Pending</div>
                <div class="fs-3 fw-semibold text-warning"><?= e((string) $permintaanPending) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Distribusi Kelayakan</div>
            <div class="card-body">
                <canvas
                    id="chartKelayakan"
                    height="220"
                    data-layak="<?= e((string) $barangLayak) ?>"
                    data-tidak="<?= e((string) $barangTidakLayak) ?>"
                    data-belum="<?= e((string) $belumKlasifikasi) ?>"
                ></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Aksi Cepat</div>
            <div class="card-body d-flex flex-column gap-2">
                <?php if ($role === 'admin'): ?>
                    <a class="btn btn-primary" href="<?= e(url('modules/analisa/pilih_barang.php')) ?>">
                        <i class="bi bi-diagram-3"></i> Jalankan Analisa C4.5
                    </a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('modules/permintaan/index.php')) ?>">
                        <i class="bi bi-cart-check"></i> Validasi Permintaan
                    </a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('modules/laporan/index.php')) ?>">
                        <i class="bi bi-printer"></i> Cetak / Export Laporan
                    </a>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= e(url('modules/permintaan/index.php')) ?>">
                        <i class="bi bi-send"></i> Ajukan Permintaan Barang
                    </a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('modules/laporan/index.php')) ?>">
                        <i class="bi bi-printer"></i> Lihat Laporan Stok
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
