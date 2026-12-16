<?php

declare(strict_types=1);

/**
 * Master data barang — list, modal CRUD, CSV import (admin).
 */

require_once __DIR__ . '/../../config/auth_check.php';
requireRole(['admin']);

$pageTitle = 'Data Barang';
$activeMenu = 'barang';
$csrf = csrfToken();

try {
    $stmt = db()->query(
        'SELECT id, kode_brg, nm_brg, satuan, stok, created_at
         FROM barang
         ORDER BY id DESC'
    );
    $daftarBarang = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('barang index query failed: ' . $e->getMessage());
    $daftarBarang = [];
    setFlash('danger', 'Gagal memuat data barang.');
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-toolbar">
    <div>
        <p class="lead-text">Kelola stok barang gudang — tambah, ubah, hapus, atau impor massal via CSV.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportCsv">
            <i class="bi bi-upload"></i> Import CSV
        </button>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBarang">
            <i class="bi bi-plus-lg"></i> Tambah Barang
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($daftarBarang === []): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-box-seam"></i></div>
                <p class="mb-2 fw-semibold text-dark">Belum ada barang</p>
                <p class="mb-3 small">Tambah satu per satu atau impor massal melalui CSV.</p>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBarang">
                    <i class="bi bi-plus-lg"></i> Tambah Barang
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle datatable w-100">
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th>Stok</th>
                        <th>Dibuat</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($daftarBarang as $barang): ?>
                        <tr>
                            <td><?= e((string) $barang['kode_brg']) ?></td>
                            <td><?= e((string) $barang['nm_brg']) ?></td>
                            <td><?= e((string) $barang['satuan']) ?></td>
                            <td><?= e((string) $barang['stok']) ?></td>
                            <td><?= e((string) $barang['created_at']) ?></td>
                            <td class="text-end text-nowrap">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary btn-edit-barang"
                                    title="Ubah barang"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalBarang"
                                    data-id="<?= e((string) $barang['id']) ?>"
                                    data-kode="<?= e((string) $barang['kode_brg']) ?>"
                                    data-nama="<?= e((string) $barang['nm_brg']) ?>"
                                    data-satuan="<?= e((string) $barang['satuan']) ?>"
                                    data-stok="<?= e((string) $barang['stok']) ?>"
                                >
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger btn-hapus-barang"
                                    title="Hapus barang"
                                    data-kode="<?= e((string) $barang['kode_brg']) ?>"
                                    data-nama="<?= e((string) $barang['nm_brg']) ?>"
                                >
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah / Edit -->
<div class="modal fade" id="modalBarang" tabindex="-1" aria-labelledby="modalBarangLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= e(url('modules/barang/proses.php')) ?>" id="formBarang" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" id="formBarangAction" value="create">
            <input type="hidden" name="id" id="barangId" value="">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modalBarangLabel">Tambah Barang</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="kodeBrg" class="form-label">Kode Barang</label>
                    <input type="text" class="form-control" id="kodeBrg" name="kode_brg" maxlength="20" required>
                </div>
                <div class="mb-3">
                    <label for="nmBrg" class="form-label">Nama Barang</label>
                    <input type="text" class="form-control" id="nmBrg" name="nm_brg" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label for="satuan" class="form-label">Satuan</label>
                    <input type="text" class="form-control" id="satuan" name="satuan" maxlength="30" value="Pcs" required>
                </div>
                <div class="mb-0">
                    <label for="stok" class="form-label">Stok</label>
                    <input type="number" class="form-control" id="stok" name="stok" min="0" value="0" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import CSV -->
<div class="modal fade" id="modalImportCsv" tabindex="-1" aria-labelledby="modalImportCsvLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= e(url('modules/barang/proses.php')) ?>" enctype="multipart/form-data" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="import_csv">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modalImportCsvLabel">Import CSV Barang</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Format kolom: <code>kode_brg,nm_brg,satuan,stok</code>. Maksimal 2MB.
                </p>
                <input type="file" class="form-control" name="csv_file" accept=".csv,text/csv" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Import</button>
            </div>
        </form>
    </div>
</div>

<form method="post" action="<?= e(url('modules/barang/proses.php')) ?>" id="formHapusBarang" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="kode_brg" id="hapusKodeBrg" value="">
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
