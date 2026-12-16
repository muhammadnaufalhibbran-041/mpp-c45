<?php

declare(strict_types=1);

/**
 * Reports: stok, klasifikasi C4.5, riwayat permintaan (print + DataTables export).
 */

require_once __DIR__ . '/../../config/auth_check.php';
requireLogin();

$pageTitle = 'Laporan';
$activeMenu = 'laporan';
$user = currentUser();
$role = (string) ($user['role'] ?? '');

$allowedTabs = $role === 'admin'
    ? ['stok', 'klasifikasi', 'permintaan']
    : ['stok', 'permintaan'];

$tab = trim((string) ($_GET['tab'] ?? 'stok'));
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'stok';
}

$pageStyles = [
    'https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css',
];
$pageScripts = [
    'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js',
    url('assets/js/laporan.js'),
];

$stokRows = [];
$klasifikasiRows = [];
$permintaanRows = [];

try {
    $stokRows = db()->query(
        'SELECT kode_brg, nm_brg, satuan, stok, created_at
         FROM barang
         ORDER BY kode_brg ASC'
    )->fetchAll();

    if ($role === 'admin') {
        $klasifikasiRows = db()->query(
            'SELECT t.kode_brg, b.nm_brg, t.k1_biner, t.k2_biner, t.k3_biner, t.k4_biner, t.k5_biner,
                    t.status_aktual, t.status_prediksi
             FROM transformasi_data t
             INNER JOIN barang b ON b.kode_brg = t.kode_brg
             ORDER BY t.kode_brg ASC'
        )->fetchAll();

        $permintaanRows = db()->query(
            'SELECT p.kode_permintaan, u.nama_lengkap, p.kode_brg, b.nm_brg, p.jumlah,
                    p.status, p.created_at
             FROM permintaan_barang p
             INNER JOIN users u ON u.id = p.user_id
             INNER JOIN barang b ON b.kode_brg = p.kode_brg
             ORDER BY p.id DESC'
        )->fetchAll();
    } else {
        $stmt = db()->prepare(
            'SELECT p.kode_permintaan, p.kode_brg, b.nm_brg, p.jumlah, p.status, p.created_at
             FROM permintaan_barang p
             INNER JOIN barang b ON b.kode_brg = p.kode_brg
             WHERE p.user_id = :user_id
             ORDER BY p.id DESC'
        );
        $stmt->execute(['user_id' => (int) ($user['id'] ?? 0)]);
        $permintaanRows = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log('laporan query failed: ' . $e->getMessage());
    setFlash('danger', 'Gagal memuat data laporan.');
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <p class="text-muted mb-0">Laporan stok, klasifikasi C4.5, dan riwayat permintaan.</p>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnPrintLaporan">
        <i class="bi bi-printer"></i> Print Halaman
    </button>
</div>

<ul class="nav nav-tabs mb-3 no-print" role="tablist">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'stok' ? 'active' : '' ?>" href="<?= e(url('modules/laporan/index.php?tab=stok')) ?>">
            Stok Barang
        </a>
    </li>
    <?php if ($role === 'admin'): ?>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'klasifikasi' ? 'active' : '' ?>" href="<?= e(url('modules/laporan/index.php?tab=klasifikasi')) ?>">
                Hasil Klasifikasi C4.5
            </a>
        </li>
    <?php endif; ?>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'permintaan' ? 'active' : '' ?>" href="<?= e(url('modules/laporan/index.php?tab=permintaan')) ?>">
            Riwayat Permintaan
        </a>
    </li>
</ul>

<div class="card border-0 shadow-sm report-print-area">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">
            <?php if ($tab === 'stok'): ?>
                Laporan Stok Barang
            <?php elseif ($tab === 'klasifikasi'): ?>
                Laporan Hasil Klasifikasi C4.5
            <?php else: ?>
                Laporan Riwayat Permintaan
            <?php endif; ?>
        </span>
        <span class="small text-muted"><?= e(date('d/m/Y H:i')) ?></span>
    </div>
    <div class="card-body">
        <?php if ($tab === 'stok'): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle datatable-export w-100" data-export-title="Laporan Stok Barang">
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th>Stok</th>
                        <th>Dibuat</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($stokRows as $row): ?>
                        <tr>
                            <td><?= e((string) $row['kode_brg']) ?></td>
                            <td><?= e((string) $row['nm_brg']) ?></td>
                            <td><?= e((string) $row['satuan']) ?></td>
                            <td><?= e((string) $row['stok']) ?></td>
                            <td><?= e((string) $row['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($tab === 'klasifikasi'): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle datatable-export w-100" data-export-title="Laporan Klasifikasi C4.5">
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>K1</th>
                        <th>K2</th>
                        <th>K3</th>
                        <th>K4</th>
                        <th>K5</th>
                        <th>Aktual</th>
                        <th>Prediksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($klasifikasiRows as $row): ?>
                        <tr>
                            <td><?= e((string) $row['kode_brg']) ?></td>
                            <td><?= e((string) $row['nm_brg']) ?></td>
                            <td><?= e((string) $row['k1_biner']) ?></td>
                            <td><?= e((string) $row['k2_biner']) ?></td>
                            <td><?= e((string) $row['k3_biner']) ?></td>
                            <td><?= e((string) $row['k4_biner']) ?></td>
                            <td><?= e((string) $row['k5_biner']) ?></td>
                            <td><?= e((string) $row['status_aktual']) ?></td>
                            <td><?= e((string) ($row['status_prediksi'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle datatable-export w-100" data-export-title="Laporan Riwayat Permintaan">
                    <thead>
                    <tr>
                        <th>Kode Permintaan</th>
                        <?php if ($role === 'admin'): ?>
                            <th>Pemohon</th>
                        <?php endif; ?>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($permintaanRows as $row): ?>
                        <tr>
                            <td><?= e((string) $row['kode_permintaan']) ?></td>
                            <?php if ($role === 'admin'): ?>
                                <td><?= e((string) $row['nama_lengkap']) ?></td>
                            <?php endif; ?>
                            <td><?= e((string) $row['kode_brg']) ?> — <?= e((string) $row['nm_brg']) ?></td>
                            <td><?= e((string) $row['jumlah']) ?></td>
                            <td><?= e((string) $row['status']) ?></td>
                            <td><?= e((string) $row['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
