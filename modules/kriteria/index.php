<?php

declare(strict_types=1);

/**
 * Master kriteria & subkriteria (admin).
 */

require_once __DIR__ . '/../../config/auth_check.php';
requireRole(['admin']);

$pageTitle = 'Kriteria & Subkriteria';
$activeMenu = 'kriteria';
$csrf = csrfToken();

try {
    $kriteriaRows = db()->query(
        'SELECT id, kode_kriteria, nama_kriteria FROM kriteria ORDER BY kode_kriteria ASC'
    )->fetchAll();

    $subRows = db()->query(
        'SELECT id, kode_kriteria, nama_subkriteria, nilai_bobot
         FROM subkriteria
         ORDER BY kode_kriteria ASC, nilai_bobot ASC'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('kriteria index query failed: ' . $e->getMessage());
    $kriteriaRows = [];
    $subRows = [];
    setFlash('danger', 'Gagal memuat data kriteria.');
}

$subByKriteria = [];
foreach ($subRows as $sub) {
    $kode = (string) $sub['kode_kriteria'];
    $subByKriteria[$kode][] = $sub;
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-toolbar">
    <div>
        <p class="lead-text">Kelola 5 kriteria utama dan subkriteria bobot (nilai 0.1–1.0).</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKriteria">
        <i class="bi bi-plus-lg"></i> Tambah Kriteria
    </button>
</div>

<?php if ($kriteriaRows === []): ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="empty-state">
            <div class="empty-state-icon"><i class="bi bi-list-check"></i></div>
            <p class="mb-2 fw-semibold text-dark">Belum ada kriteria</p>
            <p class="mb-3 small">Tambahkan kriteria utama terlebih dahulu, lalu lengkapi subkriteria bobotnya.</p>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKriteria">
                <i class="bi bi-plus-lg"></i> Tambah Kriteria
            </button>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($kriteriaRows as $kriteria): ?>
        <?php
        $kode = (string) $kriteria['kode_kriteria'];
        $subs = $subByKriteria[$kode] ?? [];
        ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="badge text-bg-dark me-2"><?= e($kode) ?></span>
                        <strong><?= e((string) $kriteria['nama_kriteria']) ?></strong>
                        <span class="text-muted small ms-2"><?= e((string) count($subs)) ?> subkriteria</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-success btn-add-sub"
                            data-bs-toggle="modal"
                            data-bs-target="#modalSubkriteria"
                            data-kode="<?= e($kode) ?>"
                        >
                            <i class="bi bi-plus"></i> Subkriteria
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary btn-edit-kriteria"
                            data-bs-toggle="modal"
                            data-bs-target="#modalKriteria"
                            data-id="<?= e((string) $kriteria['id']) ?>"
                            data-kode="<?= e($kode) ?>"
                            data-nama="<?= e((string) $kriteria['nama_kriteria']) ?>"
                        >
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger btn-hapus-kriteria"
                            data-kode="<?= e($kode) ?>"
                        >
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0 align-middle">
                            <thead>
                            <tr>
                                <th>Nama Subkriteria</th>
                                <th style="width: 120px;">Bobot</th>
                                <th class="text-end" style="width: 120px;">Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if ($subs === []): ?>
                                <tr>
                                    <td colspan="3" class="text-muted px-3 py-3">Belum ada subkriteria.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($subs as $sub): ?>
                                <tr>
                                    <td class="px-3"><?= e((string) $sub['nama_subkriteria']) ?></td>
                                    <td>
                                        <span class="badge text-bg-secondary"><?= e(number_format((float) $sub['nilai_bobot'], 1)) ?></span>
                                    </td>
                                    <td class="text-end text-nowrap px-3">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary btn-edit-subkriteria"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalSubkriteria"
                                            data-id="<?= e((string) $sub['id']) ?>"
                                            data-kode="<?= e($kode) ?>"
                                            data-nama="<?= e((string) $sub['nama_subkriteria']) ?>"
                                            data-bobot="<?= e(number_format((float) $sub['nilai_bobot'], 1, '.', '')) ?>"
                                        >
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger btn-hapus-subkriteria"
                                            data-id="<?= e((string) $sub['id']) ?>"
                                            data-nama="<?= e((string) $sub['nama_subkriteria']) ?>"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Modal Kriteria -->
<div class="modal fade" id="modalKriteria" tabindex="-1" aria-labelledby="modalKriteriaLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= e(url('modules/kriteria/proses.php')) ?>" id="formKriteria" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" id="formKriteriaAction" value="create_kriteria">
            <input type="hidden" name="id" id="kriteriaId" value="">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modalKriteriaLabel">Tambah Kriteria</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="kodeKriteria" class="form-label">Kode Kriteria</label>
                    <input type="text" class="form-control" id="kodeKriteria" name="kode_kriteria" maxlength="10" placeholder="K001" required>
                </div>
                <div class="mb-0">
                    <label for="namaKriteria" class="form-label">Nama Kriteria</label>
                    <input type="text" class="form-control" id="namaKriteria" name="nama_kriteria" maxlength="100" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Subkriteria -->
<div class="modal fade" id="modalSubkriteria" tabindex="-1" aria-labelledby="modalSubLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= e(url('modules/kriteria/proses.php')) ?>" id="formSubkriteria" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" id="formSubAction" value="create_subkriteria">
            <input type="hidden" name="id" id="subId" value="">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modalSubLabel">Tambah Subkriteria</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="subKodeKriteria" class="form-label">Kode Kriteria</label>
                    <input type="text" class="form-control" id="subKodeKriteria" name="kode_kriteria" readonly required>
                </div>
                <div class="mb-3">
                    <label for="namaSubkriteria" class="form-label">Nama Subkriteria</label>
                    <input type="text" class="form-control" id="namaSubkriteria" name="nama_subkriteria" maxlength="100" required>
                </div>
                <div class="mb-0">
                    <label for="nilaiBobot" class="form-label">Nilai Bobot (0.1–1.0)</label>
                    <input type="number" class="form-control" id="nilaiBobot" name="nilai_bobot" min="0.1" max="1.0" step="0.1" value="0.5" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<form method="post" action="<?= e(url('modules/kriteria/proses.php')) ?>" id="formHapusKriteria" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="delete_kriteria">
    <input type="hidden" name="kode_kriteria" id="hapusKodeKriteria" value="">
</form>

<form method="post" action="<?= e(url('modules/kriteria/proses.php')) ?>" id="formHapusSub" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="delete_subkriteria">
    <input type="hidden" name="id" id="hapusSubId" value="">
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
