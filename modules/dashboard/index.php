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

$hasChartData = ($barangLayak + $barangTidakLayak + $belumKlasifikasi) > 0;

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-toolbar">
    <div>
        <p class="lead-text mb-0">
            Halo, <strong><?= e((string) ($user['nama_lengkap'] ?? '')) ?></strong> —
            ringkasan cepat kondisi stok dan kelayakan barang di gudang.
        </p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 stat-card stat-card-teal h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="stat-icon"><i class="bi bi-boxes"></i></span>
                </div>
                <div class="stat-label">Total Barang</div>
                <div class="stat-value"><?= e((string) $totalBarang) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 stat-card stat-card-green h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="stat-icon"><i class="bi bi-check2-circle"></i></span>
                </div>
                <div class="stat-label">Barang Layak</div>
                <div class="stat-value text-success"><?= e((string) $barangLayak) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 stat-card stat-card-red h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="stat-icon"><i class="bi bi-x-circle"></i></span>
                </div>
                <div class="stat-label">Barang Tidak Layak</div>
                <div class="stat-value text-danger"><?= e((string) $barangTidakLayak) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 stat-card stat-card-amber h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="stat-icon"><i class="bi bi-hourglass-split"></i></span>
                </div>
                <div class="stat-label">Permintaan Pending</div>
                <div class="stat-value" style="color: var(--color-warning);"><?= e((string) $permintaanPending) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 h-100">
            <div class="card-header bg-white">Distribusi Kelayakan</div>
            <div class="card-body">
                <?php if (!$hasChartData): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="bi bi-pie-chart"></i></div>
                        <p class="mb-2 fw-semibold text-dark">Belum ada data klasifikasi</p>
                        <p class="mb-0 small">Lakukan pembobotan barang terlebih dahulu agar grafik muncul.</p>
                    </div>
                <?php else: ?>
                    <canvas
                        id="chartKelayakan"
                        height="220"
                        data-layak="<?= e((string) $barangLayak) ?>"
                        data-tidak="<?= e((string) $barangTidakLayak) ?>"
                        data-belum="<?= e((string) $belumKlasifikasi) ?>"
                        aria-label="Grafik distribusi kelayakan barang"
                    ></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 h-100">
            <div class="card-header bg-white">Aksi Cepat</div>
            <div class="card-body cta-list d-flex flex-column gap-2">
                <?php if ($role === 'admin'): ?>
                    <a class="btn btn-primary" href="<?= e(url('modules/analisa/pilih_barang.php')) ?>">
                        <i class="bi bi-diagram-3 me-2"></i> Jalankan Analisa C4.5
                    </a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('modules/permintaan/index.php')) ?>">
                        <i class="bi bi-cart-check me-2"></i> Validasi Permintaan
                    </a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('modules/laporan/index.php')) ?>">
                        <i class="bi bi-printer me-2"></i> Cetak / Export Laporan
                    </a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('modules/barang/index.php')) ?>">
                        <i class="bi bi-boxes me-2"></i> Kelola Data Barang
                    </a>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= e(url('modules/permintaan/index.php')) ?>">
                        <i class="bi bi-send me-2"></i> Ajukan Permintaan Barang
                    </a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('modules/laporan/index.php')) ?>">
                        <i class="bi bi-printer me-2"></i> Lihat Laporan Stok
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
