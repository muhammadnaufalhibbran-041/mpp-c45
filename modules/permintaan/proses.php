<?php

declare(strict_types=1);

/**
 * Handler for permintaan create (user) and approve/reject (admin).
 */

require_once __DIR__ . '/../../config/auth_check.php';
require_once __DIR__ . '/../../helpers/permintaan_helpers.php';
requireLogin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirectWithFlash(url('modules/permintaan/index.php'), 'danger', 'Metode request tidak valid.');
}

if (!validateCsrf($_POST['csrf_token'] ?? null)) {
    redirectWithFlash(url('modules/permintaan/index.php'), 'danger', 'Token keamanan tidak valid.');
}

$action = trim((string) ($_POST['action'] ?? ''));
$role = (string) ($_SESSION['role'] ?? '');

match ($action) {
    'create' => handleCreatePermintaan($role),
    'terima' => handleKeputusanPermintaan($role, 'Diterima'),
    'tolak' => handleKeputusanPermintaan($role, 'Ditolak'),
    default => redirectWithFlash(url('modules/permintaan/index.php'), 'warning', 'Aksi tidak dikenali.'),
};

function handleCreatePermintaan(string $role): never
{
    if ($role !== 'user') {
        http_response_code(403);
        exit('403 — Hanya user yang dapat mengajukan permintaan.');
    }

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    $kodeBrg = strtoupper(trim((string) ($_POST['kode_brg'] ?? '')));

    try {
        $barang = fetchBarangLayak($kodeBrg);
        $input = readPermintaanInputFrom($_POST, $barang);
        if ($input['error'] !== null) {
            redirectWithFlash(url('modules/permintaan/index.php'), 'warning', $input['error']);
        }

        createPermintaan($userId, $input['payload']);
        redirectWithFlash(url('modules/permintaan/index.php'), 'success', 'Permintaan berhasil diajukan.');
    } catch (Throwable $e) {
        error_log('createPermintaan failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/permintaan/index.php'), 'danger', 'Gagal mengajukan permintaan.');
    }
}

function handleKeputusanPermintaan(string $role, string $statusBaru): never
{
    if ($role !== 'admin') {
        http_response_code(403);
        exit('403 — Hanya admin yang dapat memvalidasi permintaan.');
    }

    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        redirectWithFlash(url('modules/permintaan/index.php'), 'warning', 'ID permintaan tidak valid.');
    }

    try {
        if ($statusBaru === 'Diterima') {
            terimaPermintaan($id);
            redirectWithFlash(url('modules/permintaan/index.php'), 'success', 'Permintaan diterima dan stok dipotong.');
        }

        tolakPermintaan($id);
        redirectWithFlash(url('modules/permintaan/index.php'), 'success', 'Permintaan ditolak.');
    } catch (RuntimeException $e) {
        redirectWithFlash(url('modules/permintaan/index.php'), 'warning', $e->getMessage());
    } catch (Throwable $e) {
        error_log('keputusanPermintaan failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/permintaan/index.php'), 'danger', 'Gagal memproses keputusan permintaan.');
    }
}

/**
 * @return array{kode_brg: string, stok: int, status_prediksi: string}|null
 */
function fetchBarangLayak(string $kodeBrg): ?array
{
    $stmt = db()->prepare(
        'SELECT b.kode_brg, b.stok, t.status_prediksi
         FROM barang b
         INNER JOIN transformasi_data t ON t.kode_brg = b.kode_brg
         WHERE b.kode_brg = :kode_brg
           AND t.status_prediksi = \'Layak\'
           AND b.stok > 0
         LIMIT 1'
    );
    $stmt->execute(['kode_brg' => $kodeBrg]);
    $row = $stmt->fetch();

    if ($row === false) {
        return null;
    }

    return [
        'kode_brg'         => (string) $row['kode_brg'],
        'stok'             => (int) $row['stok'],
        'status_prediksi'  => (string) $row['status_prediksi'],
    ];
}

/**
 * @param array{kode_brg: string, jumlah: int, keterangan: ?string} $payload
 */
function createPermintaan(int $userId, array $payload): void
{
    $stmt = db()->prepare(
        'INSERT INTO permintaan_barang (kode_permintaan, user_id, kode_brg, jumlah, keterangan, status)
         VALUES (:kode_permintaan, :user_id, :kode_brg, :jumlah, :keterangan, \'Pending\')'
    );
    $stmt->execute([
        'kode_permintaan' => generateKodePermintaan($userId),
        'user_id'         => $userId,
        'kode_brg'        => $payload['kode_brg'],
        'jumlah'          => $payload['jumlah'],
        'keterangan'      => $payload['keterangan'],
    ]);
}

function terimaPermintaan(int $id): void
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'SELECT p.id, p.kode_brg, p.jumlah, p.status, b.stok
             FROM permintaan_barang p
             INNER JOIN barang b ON b.kode_brg = p.kode_brg
             WHERE p.id = :id
             FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if ($row === false) {
            throw new RuntimeException('Permintaan tidak ditemukan.');
        }
        if ((string) $row['status'] !== 'Pending') {
            throw new RuntimeException('Permintaan sudah diproses sebelumnya.');
        }

        $jumlah = (int) $row['jumlah'];
        $stok = (int) $row['stok'];
        if ($jumlah > $stok) {
            throw new RuntimeException('Stok tidak mencukupi untuk menerima permintaan ini.');
        }

        $updatePermintaan = $pdo->prepare(
            'UPDATE permintaan_barang SET status = \'Diterima\' WHERE id = :id AND status = \'Pending\''
        );
        $updatePermintaan->execute(['id' => $id]);

        $updateStok = $pdo->prepare(
            'UPDATE barang SET stok = stok - :jumlah WHERE kode_brg = :kode_brg AND stok >= :jumlah2'
        );
        $updateStok->execute([
            'jumlah'   => $jumlah,
            'kode_brg' => (string) $row['kode_brg'],
            'jumlah2'  => $jumlah,
        ]);

        if ($updateStok->rowCount() !== 1) {
            throw new RuntimeException('Gagal memotong stok barang.');
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function tolakPermintaan(int $id): void
{
    $stmt = db()->prepare(
        'UPDATE permintaan_barang
         SET status = \'Ditolak\'
         WHERE id = :id AND status = \'Pending\''
    );
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('Permintaan tidak ditemukan atau sudah diproses.');
    }
}
