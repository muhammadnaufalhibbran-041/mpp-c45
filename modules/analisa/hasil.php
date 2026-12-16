<?php

declare(strict_types=1);

/**
 * Display C4.5 calculation table, IF-THEN rules, and tree diagram.
 */

require_once __DIR__ . '/../../config/auth_check.php';
require_once __DIR__ . '/../../helpers/c45_helpers.php';
requireRole(['admin']);

$pageTitle = 'Hasil Analisa C4.5';
$activeMenu = 'analisa';
$csrf = csrfToken();

$hasilRows = [];
$tree = $_SESSION['tree_structure'] ?? null;
$rules = $_SESSION['tree_rules'] ?? [];
$meta = $_SESSION['tree_meta'] ?? [];
$matrix = $_SESSION['confusion_matrix'] ?? null;
$predictionRows = $_SESSION['prediction_rows'] ?? [];

try {
    $hasilRows = db()->query(
        'SELECT node, parent_condition, atribut, value, jumlah_kasus, tidak_layak, layak,
                entropy, gain, split_info, gain_ratio
         FROM hasil_perhitungan
         ORDER BY node ASC, id ASC'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('hasil_perhitungan query failed: ' . $e->getMessage());
    setFlash('danger', 'Gagal memuat hasil perhitungan.');
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted mb-0">
        Detail perhitungan node, aturan IF–THEN, dan diagram pohon keputusan.
        <?php if (!empty($meta['jumlah_data'])): ?>
            Data latih: <strong><?= e((string) $meta['jumlah_data']) ?></strong>
            <?php if (!empty($meta['generated_at'])): ?>
                · <?= e((string) $meta['generated_at']) ?>
            <?php endif; ?>
        <?php endif; ?>
    </p>
    <a class="btn btn-outline-primary btn-sm" href="<?= e(url('modules/analisa/pilih_barang.php')) ?>">
        <i class="bi bi-arrow-left"></i> Kembali ke Filter
    </a>
</div>

<?php if ($hasilRows === [] && !is_array($tree)): ?>
    <div class="alert alert-warning">
        Belum ada hasil C4.5. Pilih data latih lalu jalankan proses perhitungan.
    </div>
<?php else: ?>

    <?php if (is_array($matrix)): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Accuracy</div>
                        <div class="fs-4 fw-semibold"><?= e(number_format((float) $matrix['accuracy'], 2)) ?>%</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Precision</div>
                        <div class="fs-4 fw-semibold"><?= e(number_format((float) $matrix['precision'], 2)) ?>%</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Recall</div>
                        <div class="fs-4 fw-semibold"><?= e(number_format((float) $matrix['recall'], 2)) ?>%</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">F1-Score</div>
                        <div class="fs-4 fw-semibold"><?= e(number_format((float) $matrix['f1_score'], 2)) ?>%</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Confusion Matrix</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered text-center align-middle mb-0">
                                <thead>
                                <tr>
                                    <th></th>
                                    <th>Prediksi Layak</th>
                                    <th>Prediksi Tidak Layak</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <th class="text-start">Aktual Layak</th>
                                    <td><span class="badge text-bg-success">TP: <?= e((string) $matrix['tp']) ?></span></td>
                                    <td><span class="badge text-bg-warning text-dark">FN: <?= e((string) $matrix['fn']) ?></span></td>
                                </tr>
                                <tr>
                                    <th class="text-start">Aktual Tidak Layak</th>
                                    <td><span class="badge text-bg-warning text-dark">FP: <?= e((string) $matrix['fp']) ?></span></td>
                                    <td><span class="badge text-bg-secondary">TN: <?= e((string) $matrix['tn']) ?></span></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Hasil Prediksi per Barang</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped align-middle mb-0">
                                <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Aktual</th>
                                    <th>Prediksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (!is_array($predictionRows) || $predictionRows === []): ?>
                                    <tr><td colspan="3" class="text-muted">Data prediksi tidak tersedia di sesi.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($predictionRows as $pred): ?>
                                        <tr>
                                            <td><?= e((string) ($pred['kode_brg'] ?? '')) ?></td>
                                            <td><?= e((string) ($pred['status_aktual'] ?? '')) ?></td>
                                            <td><?= e((string) ($pred['status_prediksi'] ?? '')) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Tabel Perhitungan per Node</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover align-middle datatable w-100">
                    <thead>
                    <tr>
                        <th>Node</th>
                        <th>Parent</th>
                        <th>Atribut</th>
                        <th>Value</th>
                        <th>Jumlah</th>
                        <th>Tidak Layak</th>
                        <th>Layak</th>
                        <th>Entropy</th>
                        <th>Gain</th>
                        <th>Split Info</th>
                        <th>Gain Ratio</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($hasilRows as $row): ?>
                        <tr>
                            <td><?= e((string) $row['node']) ?></td>
                            <td><?= e((string) $row['parent_condition']) ?></td>
                            <td><?= e((string) $row['atribut']) ?></td>
                            <td><?= e((string) $row['value']) ?></td>
                            <td><?= e((string) $row['jumlah_kasus']) ?></td>
                            <td><?= e((string) $row['tidak_layak']) ?></td>
                            <td><?= e((string) $row['layak']) ?></td>
                            <td><?= e(number_format((float) $row['entropy'], 4)) ?></td>
                            <td><?= $row['gain'] === null ? '—' : e(number_format((float) $row['gain'], 4)) ?></td>
                            <td><?= $row['split_info'] === null ? '—' : e(number_format((float) $row['split_info'], 4)) ?></td>
                            <td><?= $row['gain_ratio'] === null ? '—' : e(number_format((float) $row['gain_ratio'], 4)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Aturan Keputusan (IF … THEN)</div>
                <div class="card-body">
                    <?php if (!is_array($rules) || $rules === []): ?>
                        <p class="text-muted mb-0">Struktur pohon tidak tersedia di sesi. Jalankan ulang proses C4.5.</p>
                    <?php else: ?>
                        <ol class="mb-0">
                            <?php foreach ($rules as $rule): ?>
                                <li class="mb-2"><code><?= e((string) $rule) ?></code></li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Diagram Pohon Keputusan</div>
                <div class="card-body overflow-auto">
                    <?php if (!is_array($tree)): ?>
                        <p class="text-muted mb-0">Diagram pohon belum tersedia. Jalankan ulang proses C4.5.</p>
                    <?php else: ?>
                        <div class="tree-diagram">
                            <ul>
                                <?php renderTreeHtml($tree); ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
