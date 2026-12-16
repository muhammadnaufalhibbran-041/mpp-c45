<?php

declare(strict_types=1);

/**
 * Handler POST for barang CRUD and CSV import (admin only).
 */

require_once __DIR__ . '/../../config/auth_check.php';
require_once __DIR__ . '/../../helpers/barang_helpers.php';
requireRole(['admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirectWithFlash(url('modules/barang/index.php'), 'danger', 'Metode request tidak valid.');
}

if (!validateCsrf($_POST['csrf_token'] ?? null)) {
    redirectWithFlash(url('modules/barang/index.php'), 'danger', 'Token keamanan tidak valid.');
}

$action = trim((string) ($_POST['action'] ?? ''));

match ($action) {
    'create' => createBarang(),
    'update' => updateBarang(),
    'delete' => deleteBarang(),
    'import_csv' => importBarangCsv(),
    default => redirectWithFlash(url('modules/barang/index.php'), 'warning', 'Aksi tidak dikenali.'),
};

/**
 * Insert a new barang row.
 */
function createBarang(): never
{
    $data = readBarangInput();
    if ($data['error'] !== null) {
        redirectWithFlash(url('modules/barang/index.php'), 'warning', $data['error']);
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO barang (kode_brg, nm_brg, satuan, stok)
             VALUES (:kode_brg, :nm_brg, :satuan, :stok)'
        );
        $stmt->execute($data['payload']);
        redirectWithFlash(url('modules/barang/index.php'), 'success', 'Barang berhasil ditambahkan.');
    } catch (PDOException $e) {
        error_log('createBarang failed: ' . $e->getMessage());
        $message = str_contains($e->getMessage(), 'Duplicate')
            ? 'Kode barang sudah digunakan.'
            : 'Gagal menambahkan barang.';
        redirectWithFlash(url('modules/barang/index.php'), 'danger', $message);
    }
}

/**
 * Update an existing barang by id (kode_brg is immutable).
 */
function updateBarang(): never
{
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        redirectWithFlash(url('modules/barang/index.php'), 'warning', 'ID barang tidak valid.');
    }

    $data = readBarangInput(false);
    if ($data['error'] !== null) {
        redirectWithFlash(url('modules/barang/index.php'), 'warning', $data['error']);
    }

    try {
        $stmt = db()->prepare(
            'UPDATE barang
             SET nm_brg = :nm_brg, satuan = :satuan, stok = :stok
             WHERE id = :id'
        );
        $stmt->execute([
            'nm_brg' => $data['payload']['nm_brg'],
            'satuan' => $data['payload']['satuan'],
            'stok'   => $data['payload']['stok'],
            'id'     => $id,
        ]);
        redirectWithFlash(url('modules/barang/index.php'), 'success', 'Barang berhasil diperbarui.');
    } catch (PDOException $e) {
        error_log('updateBarang failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/barang/index.php'), 'danger', 'Gagal memperbarui barang.');
    }
}

/**
 * Delete barang by kode_brg.
 */
function deleteBarang(): never
{
    $kodeBrg = trim((string) ($_POST['kode_brg'] ?? ''));
    if ($kodeBrg === '') {
        redirectWithFlash(url('modules/barang/index.php'), 'warning', 'Kode barang wajib diisi.');
    }

    try {
        $stmt = db()->prepare('DELETE FROM barang WHERE kode_brg = :kode_brg');
        $stmt->execute(['kode_brg' => $kodeBrg]);
        redirectWithFlash(url('modules/barang/index.php'), 'success', 'Barang berhasil dihapus.');
    } catch (PDOException $e) {
        error_log('deleteBarang failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/barang/index.php'), 'danger', 'Gagal menghapus barang. Pastikan tidak terkait transaksi aktif.');
    }
}

/**
 * Import barang list from CSV with MIME/size/extension checks.
 */
function importBarangCsv(): never
{
    $file = $_FILES['csv_file'] ?? null;
    if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        redirectWithFlash(url('modules/barang/index.php'), 'warning', 'File CSV wajib diunggah.');
    }

    $validationError = validateCsvUpload($file);
    if ($validationError !== null) {
        redirectWithFlash(url('modules/barang/index.php'), 'warning', $validationError);
    }

    $handle = fopen($file['tmp_name'], 'rb');
    if ($handle === false) {
        redirectWithFlash(url('modules/barang/index.php'), 'danger', 'Gagal membaca file CSV.');
    }

    $pdo = db();
    $inserted = 0;
    $skipped = 0;
    $rowNumber = 0;

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO barang (kode_brg, nm_brg, satuan, stok)
             VALUES (:kode_brg, :nm_brg, :satuan, :stok)'
        );

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if ($rowNumber === 1 && isCsvHeaderRow($row)) {
                continue;
            }

            $parsed = parseCsvBarangRow($row);
            if ($parsed === null) {
                $skipped++;
                continue;
            }

            try {
                $stmt->execute($parsed);
                $inserted++;
            } catch (PDOException $e) {
                $skipped++;
                error_log('CSV row skip: ' . $e->getMessage());
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('importBarangCsv failed: ' . $e->getMessage());
        fclose($handle);
        redirectWithFlash(url('modules/barang/index.php'), 'danger', 'Import CSV gagal diproses.');
    }

    fclose($handle);
    redirectWithFlash(
        url('modules/barang/index.php'),
        'success',
        "Import selesai. Berhasil: {$inserted}, dilewati: {$skipped}."
    );
}
