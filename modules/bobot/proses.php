<?php

declare(strict_types=1);

/**
 * Save pembobotan + status aktual + transformasi biner (admin, transactional).
 */

require_once __DIR__ . '/../../config/auth_check.php';
require_once __DIR__ . '/../../helpers/bobot_helpers.php';
requireRole(['admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirectWithFlash(url('modules/bobot/index.php'), 'danger', 'Metode request tidak valid.');
}

if (!validateCsrf($_POST['csrf_token'] ?? null)) {
    redirectWithFlash(url('modules/bobot/index.php'), 'danger', 'Token keamanan tidak valid.');
}

$action = trim((string) ($_POST['action'] ?? ''));
if ($action !== 'save') {
    redirectWithFlash(url('modules/bobot/index.php'), 'warning', 'Aksi tidak dikenali.');
}

try {
    $context = loadBobotContext();
} catch (PDOException $e) {
    error_log('loadBobotContext failed: ' . $e->getMessage());
    redirectWithFlash(url('modules/bobot/index.php'), 'danger', 'Gagal memuat data referensi.');
}

$input = readBobotInputFrom($_POST, $context['allowedKodeBrg'], $context['subkriteriaMap']);
if ($input['error'] !== null) {
    redirectWithFlash(url('modules/bobot/index.php'), 'warning', $input['error']);
}

savePembobotan($input['payload']);

/**
 * @return array{
 *   allowedKodeBrg: list<string>,
 *   subkriteriaMap: array<string, array<string, float>>
 * }
 */
function loadBobotContext(): array
{
    $barangRows = db()->query('SELECT kode_brg FROM barang ORDER BY kode_brg ASC')->fetchAll();
    $allowedKodeBrg = array_map(
        static fn(array $row): string => (string) $row['kode_brg'],
        $barangRows
    );

    $subRows = db()->query(
        'SELECT kode_kriteria, nama_subkriteria, nilai_bobot
         FROM subkriteria
         ORDER BY kode_kriteria ASC, nilai_bobot ASC'
    )->fetchAll();

    $subkriteriaMap = [];
    foreach ($subRows as $row) {
        $kode = (string) $row['kode_kriteria'];
        $nama = (string) $row['nama_subkriteria'];
        $subkriteriaMap[$kode][$nama] = (float) $row['nilai_bobot'];
    }

    return [
        'allowedKodeBrg' => $allowedKodeBrg,
        'subkriteriaMap' => $subkriteriaMap,
    ];
}

/**
 * Persist bobot, status aktual, and binary transform in one transaction.
 *
 * @param array{
 *   kode_brg: string,
 *   status_aktual: string,
 *   bobot: array<string, float>
 * } $payload
 */
function savePembobotan(array $payload): never
{
    $pdo = db();
    $kodeBrg = $payload['kode_brg'];
    $statusAktual = $payload['status_aktual'];
    $bobot = $payload['bobot'];
    $biner = buildBinerFromBobot($bobot);

    try {
        $pdo->beginTransaction();

        $upsertBobot = $pdo->prepare(
            'INSERT INTO nilai_bobot_barang (kode_brg, kode_kriteria, bobot_nilai)
             VALUES (:kode_brg, :kode_kriteria, :bobot_nilai)
             ON DUPLICATE KEY UPDATE bobot_nilai = VALUES(bobot_nilai)'
        );

        foreach (KODE_KRITERIA_LIST as $kodeKriteria) {
            $upsertBobot->execute([
                'kode_brg'       => $kodeBrg,
                'kode_kriteria'  => $kodeKriteria,
                'bobot_nilai'    => number_format($bobot[$kodeKriteria], 1, '.', ''),
            ]);
        }

        $upsertStatus = $pdo->prepare(
            'INSERT INTO status_aktual_barang (kode_brg, status_aktual)
             VALUES (:kode_brg, :status_aktual)
             ON DUPLICATE KEY UPDATE status_aktual = VALUES(status_aktual)'
        );
        $upsertStatus->execute([
            'kode_brg'       => $kodeBrg,
            'status_aktual'  => $statusAktual,
        ]);

        $upsertTransform = $pdo->prepare(
            'INSERT INTO transformasi_data
                (kode_brg, k1_biner, k2_biner, k3_biner, k4_biner, k5_biner, status_aktual, status_prediksi)
             VALUES
                (:kode_brg, :k1_biner, :k2_biner, :k3_biner, :k4_biner, :k5_biner, :status_aktual, NULL)
             ON DUPLICATE KEY UPDATE
                k1_biner = VALUES(k1_biner),
                k2_biner = VALUES(k2_biner),
                k3_biner = VALUES(k3_biner),
                k4_biner = VALUES(k4_biner),
                k5_biner = VALUES(k5_biner),
                status_aktual = VALUES(status_aktual),
                status_prediksi = NULL'
        );
        $upsertTransform->execute([
            'kode_brg'      => $kodeBrg,
            'k1_biner'      => $biner['k1_biner'],
            'k2_biner'      => $biner['k2_biner'],
            'k3_biner'      => $biner['k3_biner'],
            'k4_biner'      => $biner['k4_biner'],
            'k5_biner'      => $biner['k5_biner'],
            'status_aktual' => $statusAktual,
        ]);

        $pdo->commit();
        redirectWithFlash(
            url('modules/bobot/index.php'),
            'success',
            'Pembobotan dan transformasi biner untuk ' . $kodeBrg . ' berhasil disimpan.'
        );
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('savePembobotan failed: ' . $e->getMessage());
        redirectWithFlash(url('modules/bobot/index.php'), 'danger', 'Gagal menyimpan pembobotan.');
    }
}
