<?php

declare(strict_types=1);

/**
 * Permintaan barang — form for user, validation list for admin.
 */

require_once __DIR__ . '/../../config/auth_check.php';
require_once __DIR__ . '/../../helpers/permintaan_helpers.php';
requireLogin();

$pageTitle = 'Permintaan Barang';
$activeMenu = 'permintaan';
$pageScripts = [url('assets/js/permintaan.js')];
$csrf = csrfToken();
$user = currentUser();
$role = (string) ($user['role'] ?? '');

$barangLayak = [];
$daftarPermintaan = [];

try {
    if ($role === 'user') {
        $barangLayak = db()->query(
            'SELECT b.kode_brg, b.nm_brg, b.satuan, b.stok
             FROM barang b
             INNER JOIN transformasi_data t ON t.kode_brg = b.kode_brg
             WHERE t.status_prediksi = \'Layak\' AND b.stok > 0
             ORDER BY b.kode_brg ASC'
        )->fetchAll();

        $stmt = db()->prepare(
            'SELECT p.kode_permintaan, p.kode_brg, b.nm_brg, p.jumlah, p.keterangan, p.status, p.created_at
             FROM permintaan_barang p
             INNER JOIN barang b ON b.kode_brg = p.kode_brg
             WHERE p.user_id = :user_id
             ORDER BY p.id DESC'
        );
        $stmt->execute(['user_id' => (int) $user['id']]);
        $daftarPermintaan = $stmt->fetchAll();
    } else {
        $daftarPermintaan = db()->query(
            'SELECT p.id, p.kode_permintaan, u.nama_lengkap, p.kode_brg, b.nm_brg, b.stok,
                    p.jumlah, p.keterangan, p.status, p.created_at
             FROM permintaan_barang p
             INNER JOIN users u ON u.id = p.user_id
             INNER JOIN barang b ON b.kode_brg = p.kode_brg
             ORDER BY FIELD(p.status, \'Pending\', \'Diterima\', \'Ditolak\'), p.id DESC'
        )->fetchAll();
    }
} catch (PDOException $e) {
    error_log('permintaan index query failed: ' . $e->getMessage());
    setFlash('danger', 'Gagal memuat data permintaan.');
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-toolbar">
    <div>
        <p class="lead-text">
            <?php if ($role === 'user'): ?>
                Ajukan permintaan barang yang sudah diprediksi layak, lalu pantau statusnya di sini.
            <?php else: ?>
                Validasi permintaan user — terima untuk memotong stok, atau tolak jika tidak sesuai.
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if ($role === 'user'): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Ajukan Permintaan Barang</div>
        <div class="card-body">
            <?php if ($barangLayak === []): ?>
                <div class="empty-state py-4">
                    <div class="empty-state-icon"><i class="bi bi-cart-x"></i></div>
                    <p class="mb-1 fw-semibold text-dark">Belum ada barang layak</p>
                    <p class="mb-0 small">Menunggu admin menyelesaikan analisa C4.5 dan stok tersedia.</p>
                </div>
            <?php else: ?>
                <form method="post" action="<?= e(url('modules/permintaan/proses.php')) ?>" id="formPermintaan" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="create">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="kodeBrg" class="form-label">Barang (Layak)</label>
                            <select class="form-select" id="kodeBrg" name="kode_brg" required>
                                <option value="" data-stok="0">— Pilih barang —</option>
                                <?php foreach ($barangLayak as $barang): ?>
                                    <option
                                        value="<?= e((string) $barang['kode_brg']) ?>"
                                        data-stok="<?= e((string) $barang['stok']) ?>"
                                    >
                                        <?= e((string) $barang['kode_brg']) ?> — <?= e((string) $barang['nm_brg']) ?>
                                        (stok: <?= e((string) $barang['stok']) ?> <?= e((string) $barang['satuan']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="jumlah" class="form-label">Jumlah</label>
                            <input type="number" class="form-control" id="jumlah" name="jumlah" min="1" value="1" required>
                            <div class="form-text">Maks. stok: <span id="maxStok">0</span></div>
                        </div>
                        <div class="col-md-3">
                            <label for="keterangan" class="form-label">Keterangan</label>
                            <input type="text" class="form-control" id="keterangan" name="keterangan" maxlength="500">
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send"></i> Ajukan
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Riwayat Permintaan Saya</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle datatable w-100">
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($daftarPermintaan as $row): ?>
                        <tr>
                            <td><?= e((string) $row['kode_permintaan']) ?></td>
                            <td><?= e((string) $row['kode_brg']) ?> — <?= e((string) $row['nm_brg']) ?></td>
                            <td><?= e((string) $row['jumlah']) ?></td>
                            <td><?= renderStatusBadge((string) $row['status']) ?></td>
                            <td><?= e((string) $row['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Validasi Permintaan User</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle datatable w-100">
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pemohon</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($daftarPermintaan as $row): ?>
                        <tr>
                            <td><?= e((string) $row['kode_permintaan']) ?></td>
                            <td><?= e((string) $row['nama_lengkap']) ?></td>
                            <td><?= e((string) $row['kode_brg']) ?> — <?= e((string) $row['nm_brg']) ?></td>
                            <td><?= e((string) $row['jumlah']) ?></td>
                            <td><?= e((string) $row['stok']) ?></td>
                            <td><?= renderStatusBadge((string) $row['status']) ?></td>
                            <td><?= e((string) $row['created_at']) ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ((string) $row['status'] === 'Pending'): ?>
                                    <form method="post" action="<?= e(url('modules/permintaan/proses.php')) ?>" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="action" value="terima">
                                        <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-success" title="Terima &amp; potong stok" onclick="return confirm('Yakin terima permintaan ini dan potong stok gudang?');">
                                            <i class="bi bi-check2"></i> Terima
                                        </button>
                                    </form>
                                    <form method="post" action="<?= e(url('modules/permintaan/proses.php')) ?>" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="action" value="tolak">
                                        <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Tolak permintaan" onclick="return confirm('Yakin tolak permintaan ini? Stok tidak akan berubah.');">
                                            <i class="bi bi-x-lg"></i> Tolak
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
