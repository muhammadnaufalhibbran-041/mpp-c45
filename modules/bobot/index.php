<?php

declare(strict_types=1);

/**
 * Form pembobotan interaktif + pratinjau transformasi biner (admin).
 */

require_once __DIR__ . '/../../config/auth_check.php';
require_once __DIR__ . '/../../helpers/bobot_helpers.php';
requireRole(['admin']);

$pageTitle = 'Pembobotan Barang';
$activeMenu = 'bobot';
$pageScripts = [url('assets/js/bobot.js')];
$csrf = csrfToken();

$daftarBarang = [];
$kriteriaRows = [];
$subByKriteria = [];
$transformasiRows = [];

try {
    $daftarBarang = db()->query(
        'SELECT kode_brg, nm_brg FROM barang ORDER BY kode_brg ASC'
    )->fetchAll();

    $kriteriaRows = db()->query(
        'SELECT kode_kriteria, nama_kriteria FROM kriteria ORDER BY kode_kriteria ASC'
    )->fetchAll();

    $subRows = db()->query(
        'SELECT kode_kriteria, nama_subkriteria, nilai_bobot
         FROM subkriteria
         ORDER BY kode_kriteria ASC, nilai_bobot ASC'
    )->fetchAll();

    foreach ($subRows as $sub) {
        $subByKriteria[(string) $sub['kode_kriteria']][] = $sub;
    }

    $transformasiRows = db()->query(
        'SELECT t.kode_brg, b.nm_brg, t.k1_biner, t.k2_biner, t.k3_biner, t.k4_biner, t.k5_biner,
                t.status_aktual, t.status_prediksi
         FROM transformasi_data t
         INNER JOIN barang b ON b.kode_brg = t.kode_brg
         ORDER BY t.kode_brg ASC'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('bobot index query failed: ' . $e->getMessage());
    setFlash('danger', 'Gagal memuat data pembobotan.');
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-toolbar">
    <div>
        <p class="lead-text">
            Pilih barang, isi 5 subkriteria (bobot terisi otomatis), tentukan status aktual, lalu simpan.
            Sistem mengonversi bobot ke biner (<code>&ge; 0.5 → 1</code>, <code>&lt; 0.5 → 0</code>).
        </p>
    </div>
</div>

<?php if ($daftarBarang === []): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="empty-state">
            <div class="empty-state-icon"><i class="bi bi-boxes"></i></div>
            <p class="mb-2 fw-semibold text-dark">Belum ada data barang</p>
            <p class="mb-3 small">Tambahkan barang di menu Data Barang sebelum melakukan pembobotan.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(url('modules/barang/index.php')) ?>">
                <i class="bi bi-box-arrow-up-right"></i> Ke Data Barang
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Form Pembobotan</div>
        <div class="card-body">
            <form method="post" action="<?= e(url('modules/bobot/proses.php')) ?>" id="formBobot" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="save">

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="kodeBrg" class="form-label">Barang</label>
                        <select class="form-select" id="kodeBrg" name="kode_brg" required>
                            <option value="">— Pilih barang —</option>
                            <?php foreach ($daftarBarang as $barang): ?>
                                <option value="<?= e((string) $barang['kode_brg']) ?>">
                                    <?= e((string) $barang['kode_brg']) ?> — <?= e((string) $barang['nm_brg']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="statusAktual" class="form-label">Status Aktual</label>
                        <select class="form-select" id="statusAktual" name="status_aktual" required>
                            <option value="">— Pilih status —</option>
                            <option value="Layak">Layak</option>
                            <option value="Tidak Layak">Tidak Layak</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3">
                    <?php foreach ($kriteriaRows as $kriteria): ?>
                        <?php
                        $kode = (string) $kriteria['kode_kriteria'];
                        $subs = $subByKriteria[$kode] ?? [];
                        $fieldId = 'sub_' . strtolower($kode);
                        $bobotId = 'bobot_' . strtolower($kode);
                        ?>
                        <div class="col-lg-6">
                            <div class="border rounded p-3 h-100">
                                <div class="fw-semibold mb-2">
                                    <span class="badge text-bg-dark me-1"><?= e($kode) ?></span>
                                    <?= e((string) $kriteria['nama_kriteria']) ?>
                                </div>
                                <div class="mb-2">
                                    <label for="<?= e($fieldId) ?>" class="form-label">Subkriteria</label>
                                    <select
                                        class="form-select select-subkriteria"
                                        id="<?= e($fieldId) ?>"
                                        name="<?= e($fieldId) ?>"
                                        data-bobot-target="#<?= e($bobotId) ?>"
                                        required
                                    >
                                        <option value="" data-bobot="">— Pilih subkriteria —</option>
                                        <?php foreach ($subs as $sub): ?>
                                            <option
                                                value="<?= e((string) $sub['nama_subkriteria']) ?>"
                                                data-bobot="<?= e(number_format((float) $sub['nilai_bobot'], 1, '.', '')) ?>"
                                            >
                                                <?= e((string) $sub['nama_subkriteria']) ?>
                                                (<?= e(number_format((float) $sub['nilai_bobot'], 1)) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label for="<?= e($bobotId) ?>" class="form-label">Nilai Bobot</label>
                                    <input
                                        type="text"
                                        class="form-control"
                                        id="<?= e($bobotId) ?>"
                                        readonly
                                        tabindex="-1"
                                        placeholder="0.1 – 1.0"
                                    >
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan Pembobotan
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Pratinjau Transformasi Data Biner</div>
    <div class="card-body">
        <?php if ($transformasiRows === []): ?>
            <div class="empty-state py-4">
                <div class="empty-state-icon"><i class="bi bi-table"></i></div>
                <p class="mb-1 fw-semibold text-dark">Belum ada data transformasi</p>
                <p class="mb-0 small">Simpan pembobotan barang agar pratinjau biner muncul di sini.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle datatable w-100">
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>K1</th>
                        <th>K2</th>
                        <th>K3</th>
                        <th>K4</th>
                        <th>K5</th>
                        <th>Status Aktual</th>
                        <th>Prediksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($transformasiRows as $row): ?>
                        <tr>
                            <td><?= e((string) $row['kode_brg']) ?></td>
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
                            <td>
                                <?php if ($row['status_prediksi'] === null || $row['status_prediksi'] === ''): ?>
                                    <span class="text-muted">—</span>
                                <?php else: ?>
                                    <?php if ((string) $row['status_prediksi'] === 'Layak'): ?>
                                        <span class="badge text-bg-success">Layak</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-danger">Tidak Layak</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
