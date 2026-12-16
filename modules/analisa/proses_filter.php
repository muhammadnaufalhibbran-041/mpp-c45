<?php

declare(strict_types=1);

/**
 * Save selected training barang into filter_pilih_barang (admin).
 */

require_once __DIR__ . '/../../config/auth_check.php';
requireRole(['admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirectWithFlash(url('modules/analisa/pilih_barang.php'), 'danger', 'Metode request tidak valid.');
}

if (!validateCsrf($_POST['csrf_token'] ?? null)) {
    redirectWithFlash(url('modules/analisa/pilih_barang.php'), 'danger', 'Token keamanan tidak valid.');
}

$rawSelected = $_POST['kode_brg'] ?? [];
if (!is_array($rawSelected)) {
    $rawSelected = [];
}

$selected = [];
foreach ($rawSelected as $kode) {
    $kode = strtoupper(trim((string) $kode));
    if ($kode !== '' && preg_match('/^[A-Za-z0-9_-]{1,20}$/', $kode)) {
        $selected[] = $kode;
    }
}
$selected = array_values(array_unique($selected));

if ($selected === []) {
    redirectWithFlash(
        url('modules/analisa/pilih_barang.php'),
        'warning',
        'Centang minimal satu barang untuk data latih.'
    );
}

try {
    $allowed = fetchAllowedTransformasiKodes();
    $validSelected = array_values(array_intersect($selected, $allowed));

    if ($validSelected === []) {
        redirectWithFlash(
            url('modules/analisa/pilih_barang.php'),
            'warning',
            'Barang terpilih tidak memiliki data transformasi.'
        );
    }

    saveFilterPilihBarang($validSelected);
    redirectWithFlash(
        url('modules/analisa/pilih_barang.php'),
        'success',
        'Filter data latih disimpan (' . count($validSelected) . ' barang). Silakan jalankan C4.5.'
    );
} catch (Throwable $e) {
    error_log('proses_filter failed: ' . $e->getMessage());
    redirectWithFlash(url('modules/analisa/pilih_barang.php'), 'danger', 'Gagal menyimpan filter barang.');
}

/**
 * @return list<string>
 */
function fetchAllowedTransformasiKodes(): array
{
    $rows = db()->query('SELECT kode_brg FROM transformasi_data')->fetchAll();
    return array_map(static fn(array $row): string => (string) $row['kode_brg'], $rows);
}

/**
 * Replace filter_pilih_barang contents with the selected codes.
 *
 * @param list<string> $kodeList
 */
function saveFilterPilihBarang(array $kodeList): void
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        // DELETE instead of TRUNCATE to stay transactional with FK.
        $pdo->exec('DELETE FROM filter_pilih_barang');

        $stmt = $pdo->prepare(
            'INSERT INTO filter_pilih_barang (kode_brg) VALUES (:kode_brg)'
        );
        foreach ($kodeList as $kode) {
            $stmt->execute(['kode_brg' => $kode]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
