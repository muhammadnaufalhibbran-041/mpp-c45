<?php

declare(strict_types=1);

/**
 * Run C4.5 on filtered training data and persist hasil_perhitungan (admin).
 */

require_once __DIR__ . '/../../config/auth_check.php';
require_once __DIR__ . '/../../helpers/c45_helpers.php';
requireRole(['admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirectWithFlash(url('modules/analisa/pilih_barang.php'), 'danger', 'Metode request tidak valid.');
}

if (!validateCsrf($_POST['csrf_token'] ?? null)) {
    redirectWithFlash(url('modules/analisa/pilih_barang.php'), 'danger', 'Token keamanan tidak valid.');
}

try {
    $dataset = fetchFilteredDataset();
    if (count($dataset) < 2) {
        redirectWithFlash(
            url('modules/analisa/pilih_barang.php'),
            'warning',
            'Minimal 2 barang pada filter data latih untuk menjalankan C4.5.'
        );
    }

    $hasilRows = [];
    $nodeCounter = 1;
    $atribut = array_keys(C45_ATTRIBUTES);
    $tree = bangunPohonC45($dataset, $atribut, 'ROOT', $nodeCounter, $hasilRows);

    persistHasilC45($hasilRows, $tree, count($dataset));
    redirectWithFlash(
        url('modules/analisa/hasil.php'),
        'success',
        'Perhitungan C4.5 selesai. Pohon keputusan berhasil dibentuk.'
    );
} catch (Throwable $e) {
    error_log('proses_c45 failed: ' . $e->getMessage());
    redirectWithFlash(
        url('modules/analisa/pilih_barang.php'),
        'danger',
        'Gagal menjalankan perhitungan C4.5.'
    );
}

/**
 * @return list<array<string, mixed>>
 */
function fetchFilteredDataset(): array
{
    $sql = 'SELECT t.kode_brg, t.k1_biner, t.k2_biner, t.k3_biner, t.k4_biner, t.k5_biner, t.status_aktual
            FROM transformasi_data t
            INNER JOIN filter_pilih_barang f ON f.kode_brg = t.kode_brg
            ORDER BY t.kode_brg ASC';

    return db()->query($sql)->fetchAll();
}

/**
 * @param list<array<string, mixed>> $hasilRows
 * @param array<string, mixed> $tree
 */
function persistHasilC45(array $hasilRows, array $tree, int $jumlahData): void
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $pdo->exec('DELETE FROM hasil_perhitungan');

        $stmt = $pdo->prepare(
            'INSERT INTO hasil_perhitungan
                (node, parent_condition, atribut, value, jumlah_kasus, tidak_layak, layak,
                 entropy, gain, split_info, gain_ratio)
             VALUES
                (:node, :parent_condition, :atribut, :value, :jumlah_kasus, :tidak_layak, :layak,
                 :entropy, :gain, :split_info, :gain_ratio)'
        );

        foreach ($hasilRows as $row) {
            $stmt->execute([
                'node'             => (int) $row['node'],
                'parent_condition' => (string) $row['parent_condition'],
                'atribut'          => (string) $row['atribut'],
                'value'            => (string) $row['value'],
                'jumlah_kasus'     => (int) $row['jumlah_kasus'],
                'tidak_layak'      => (int) $row['tidak_layak'],
                'layak'            => (int) $row['layak'],
                'entropy'          => (float) $row['entropy'],
                'gain'             => $row['gain'],
                'split_info'       => $row['split_info'],
                'gain_ratio'       => $row['gain_ratio'],
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $_SESSION['tree_structure'] = $tree;
    $_SESSION['tree_rules'] = pohonKeAturan($tree);
    $_SESSION['tree_meta'] = [
        'jumlah_data'   => $jumlahData,
        'generated_at'  => date('Y-m-d H:i:s'),
    ];
}
