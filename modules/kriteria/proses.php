<?php

declare(strict_types=1);

/**
 * Handler POST for kriteria & subkriteria CRUD (admin only).
 */

require_once __DIR__ . '/../../config/auth_check.php';
require_once __DIR__ . '/../../helpers/kriteria_helpers.php';
requireRole(['admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirectWithFlash(url('modules/kriteria/index.php'), 'danger', 'Metode request tidak valid.');
}

if (!validateCsrf($_POST['csrf_token'] ?? null)) {
    redirectWithFlash(url('modules/kriteria/index.php'), 'danger', 'Token keamanan tidak valid.');
}

$action = trim((string) ($_POST['action'] ?? ''));

match ($action) {
    'create_kriteria' => createKriteria(),
    'update_kriteria' => updateKriteria(),
    'delete_kriteria' => deleteKriteria(),
    'create_subkriteria' => createSubkriteria(),
    'update_subkriteria' => updateSubkriteria(),
    'delete_subkriteria' => deleteSubkriteria(),
    default => redirectWithFlash(url('modules/kriteria/index.php'), 'warning', 'Aksi tidak dikenali.'),
};

function createKriteria(): never
{
    $kode = strtoupper(trim((string) ($_POST['kode_kriteria'] ?? '')));
    $nama = trim((string) ($_POST['nama_kriteria'] ?? ''));

    if (!isValidKodeKriteria($kode) || $nama === '') {
        redirectWithFlash(url('modules/kriteria/index.php'), 'warning', 'Kode kriteria (K001–K999) dan nama wajib diisi.');
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO kriteria (kode_kriteria, nama_kriteria)
             VALUES (:kode_kriteria, :nama_kriteria)'
        );
        $stmt->execute([
            'kode_kriteria' => $kode,
            'nama_kriteria' => mb_substr($nama, 0, 100),
        ]);
        redirectWithFlash(url('modules/kriteria/index.php'), 'success', 'Kriteria berhasil ditambahkan.');
    } catch (PDOException $e) {
        error_log('createKriteria failed: ' . $e->getMessage());
        $message = str_contains($e->getMessage(), 'Duplicate')
            ? 'Kode kriteria sudah ada.'
            : 'Gagal menambahkan kriteria.';
        redirectWithFlash(url('modules/kriteria/index.php'), 'danger', $message);
    }
}

function updateKriteria(): never
{
    $id = (int) ($_POST['id'] ?? 0);
    $nama = trim((string) ($_POST['nama_kriteria'] ?? ''));

    if ($id <= 0 || $nama === '') {
        redirectWithFlash(url('modules/kriteria/index.php'), 'warning', 'Data kriteria tidak valid.');
    }

    try {
        $stmt = db()->prepare(
            'UPDATE kriteria SET nama_kriteria = :nama_kriteria WHERE id = :id'
        );
        $stmt->execute([
            'nama_kriteria' => mb_substr($nama, 0, 100),
            'id'            => $id,
        ]);
        redirectWithFlash(url('modules/kriteria/index.php'), 'success', 'Kriteria berhasil diperbarui.');
    } catch (PDOException $e) {
        error_log('updateKriteria failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/kriteria/index.php'), 'danger', 'Gagal memperbarui kriteria.');
    }
}

function deleteKriteria(): never
{
    $kode = strtoupper(trim((string) ($_POST['kode_kriteria'] ?? '')));
    if ($kode === '') {
        redirectWithFlash(url('modules/kriteria/index.php'), 'warning', 'Kode kriteria wajib diisi.');
    }

    try {
        $stmt = db()->prepare('DELETE FROM kriteria WHERE kode_kriteria = :kode_kriteria');
        $stmt->execute(['kode_kriteria' => $kode]);
        redirectWithFlash(url('modules/kriteria/index.php'), 'success', 'Kriteria berhasil dihapus.');
    } catch (PDOException $e) {
        error_log('deleteKriteria failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/kriteria/index.php'), 'danger', 'Gagal menghapus kriteria.');
    }
}

function createSubkriteria(): never
{
    $input = readSubkriteriaInput();
    if ($input['error'] !== null) {
        redirectWithFlash(url('modules/kriteria/index.php'), 'warning', $input['error']);
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO subkriteria (kode_kriteria, nama_subkriteria, nilai_bobot)
             VALUES (:kode_kriteria, :nama_subkriteria, :nilai_bobot)'
        );
        $stmt->execute($input['payload']);
        redirectWithFlash(url('modules/kriteria/index.php'), 'success', 'Subkriteria berhasil ditambahkan.');
    } catch (PDOException $e) {
        error_log('createSubkriteria failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/kriteria/index.php'), 'danger', 'Gagal menambahkan subkriteria.');
    }
}

function updateSubkriteria(): never
{
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        redirectWithFlash(url('modules/kriteria/index.php'), 'warning', 'ID subkriteria tidak valid.');
    }

    $input = readSubkriteriaInput();
    if ($input['error'] !== null) {
        redirectWithFlash(url('modules/kriteria/index.php'), 'warning', $input['error']);
    }

    try {
        $stmt = db()->prepare(
            'UPDATE subkriteria
             SET nama_subkriteria = :nama_subkriteria, nilai_bobot = :nilai_bobot
             WHERE id = :id'
        );
        $stmt->execute([
            'nama_subkriteria' => $input['payload']['nama_subkriteria'],
            'nilai_bobot'      => $input['payload']['nilai_bobot'],
            'id'               => $id,
        ]);
        redirectWithFlash(url('modules/kriteria/index.php'), 'success', 'Subkriteria berhasil diperbarui.');
    } catch (PDOException $e) {
        error_log('updateSubkriteria failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/kriteria/index.php'), 'danger', 'Gagal memperbarui subkriteria.');
    }
}

function deleteSubkriteria(): never
{
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        redirectWithFlash(url('modules/kriteria/index.php'), 'warning', 'ID subkriteria tidak valid.');
    }

    try {
        $stmt = db()->prepare('DELETE FROM subkriteria WHERE id = :id');
        $stmt->execute(['id' => $id]);
        redirectWithFlash(url('modules/kriteria/index.php'), 'success', 'Subkriteria berhasil dihapus.');
    } catch (PDOException $e) {
        error_log('deleteSubkriteria failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/kriteria/index.php'), 'danger', 'Gagal menghapus subkriteria.');
    }
}
