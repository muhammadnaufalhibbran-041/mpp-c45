<?php

declare(strict_types=1);

/**
 * Select training barang (checkbox + checkAll) before running C4.5.
 */

require_once __DIR__ . '/../../config/auth_check.php';
requireRole(['admin']);

$pageTitle = 'Filter Data Latih';
$activeMenu = 'analisa';
$pageScripts = [url('assets/js/analisa.js')];
$csrf = csrfToken();

$daftarBarang = [];
$selectedMap = [];
$filterCount = 0;

try {
    $daftarBarang = db()->query(
        'SELECT t.kode_brg, b.nm_brg, t.k1_biner, t.k2_biner, t.k3_biner, t.k4_biner, t.k5_biner, t.status_aktual
         FROM transformasi_data t
         INNER JOIN barang b ON b.kode_brg = t.kode_brg
         ORDER BY t.kode_brg ASC'
    )->fetchAll();

    $selectedRows = db()->query('SELECT kode_brg FROM filter_pilih_barang')->fetchAll();
    foreach ($selectedRows as $row) {
        $selectedMap[(string) $row['kode_brg']] = true;
    }
    $filterCount = count($selectedMap);
} catch (PDOException $e) {
    error_log('pilih_barang query failed: ' . $e->getMessage());
    setFlash('danger', 'Gagal memuat data transformasi.');
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-toolbar">
    <div>
        <p class="lead-text">
            Centang barang yang sudah ditransformasi untuk dijadikan data latih C4.5.
            Saat ini terpilih: <strong><?= e((string) $filterCount) ?></strong> barang.
        </p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('modules/analisa/hasil.php')) ?>">
        <i class="bi bi-diagram-3"></i> Lihat Hasil
    </a>
</div>

<?php if ($daftarBarang === []): ?>
    <div class="card border-0 shadow-sm">
        <div class="empty-state">
            <div class="empty-state-icon"><i class="bi bi-sliders"></i></div>
            <p class="mb-2 fw-semibold text-dark">Belum ada data transformasi</p>
            <p class="mb-3 small">Lakukan pembobotan barang terlebih dahulu agar data siap dianalisis.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(url('modules/bobot/index.php')) ?>">
                <i class="bi bi-sliders"></i> Ke Pembobotan
            </a>
        </div>
    </div>
<?php else: ?>
    <form method="post" action="<?= e(url('modules/analisa/proses_filter.php')) ?>" class="card border-0 shadow-sm mb-3">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold">Daftar Barang Siap Analisis</span>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel"></i> Simpan Filter
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                    <tr>
                        <th style="width: 48px;">
                            <input type="checkbox" class="form-check-input" id="checkAll" aria-label="Pilih semua">
                        </th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>K1</th>
                        <th>K2</th>
                        <th>K3</th>
                        <th>K4</th>
                        <th>K5</th>
                        <th>Status Aktual</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($daftarBarang as $row): ?>
                        <?php $kode = (string) $row['kode_brg']; ?>
                        <tr>
                            <td>
                                <input
                                    type="checkbox"
                                    class="form-check-input check-item"
                                    name="kode_brg[]"
                                    value="<?= e($kode) ?>"
                                    <?= isset($selectedMap[$kode]) ? 'checked' : '' ?>
                                >
                            </td>
                            <td><?= e($kode) ?></td>
                            <td><?= e((string) $row['nm_brg']) ?></td>
                            <td><?= e((string) $row['k1_biner']) ?></td>
                            <td><?= e((string) $row['k2_biner']) ?></td>
                            <td><?= e((string) $row['k3_biner']) ?></td>
                            <td><?= e((string) $row['k4_biner']) ?></td>
                            <td><?= e((string) $row['k5_biner']) ?></td>
                            <td>
                                <?php if ((string) $row['status_aktual'] === 'Layak'): ?>
                                    <span class="badge text-bg-success">Layak</span>
                                <?php else: ?>
                                    <span class="badge text-bg-danger">Tidak Layak</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    <form method="post" action="<?= e(url('modules/analisa/proses_c45.php')) ?>" id="formProsesC45" class="d-flex flex-wrap gap-2 align-items-center">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <button
            type="submit"
            class="btn btn-primary"
            id="btnProsesC45"
            <?= $filterCount < 2 ? 'disabled' : '' ?>
        >
            <i class="bi bi-play-fill"></i> Proses C4.5
        </button>
        <?php if ($filterCount < 2): ?>
            <span class="text-muted small">Simpan minimal 2 barang pada filter sebelum proses.</span>
        <?php else: ?>
            <span class="text-muted small">Perhitungan bisa memakan waktu sebentar — jangan tutup halaman.</span>
        <?php endif; ?>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
