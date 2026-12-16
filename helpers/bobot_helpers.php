<?php

declare(strict_types=1);

/**
 * Pure helpers for pembobotan & binarisasi (unit-testable).
 */

const THRESHOLD_KELAYAKAN = 0.5;

const KODE_KRITERIA_LIST = ['K001', 'K002', 'K003', 'K004', 'K005'];

/**
 * Convert decimal weight to binary using threshold rule.
 * v >= 0.5 → 1, v < 0.5 → 0
 */
function toBiner(float $nilaiBobot): int
{
    return $nilaiBobot >= THRESHOLD_KELAYAKAN ? 1 : 0;
}

/**
 * Validate and normalize pembobotan form input.
 *
 * @param array<string, mixed> $post
 * @param list<string> $allowedKodeBrg
 * @param array<string, array<string, float>> $subkriteriaMap kode_kriteria => [nama => bobot]
 * @return array{
 *   payload: array{
 *     kode_brg: string,
 *     status_aktual: string,
 *     bobot: array<string, float>
 *   },
 *   error: ?string
 * }
 */
function readBobotInputFrom(array $post, array $allowedKodeBrg, array $subkriteriaMap): array
{
    $kodeBrg = strtoupper(trim((string) ($post['kode_brg'] ?? '')));
    $statusAktual = trim((string) ($post['status_aktual'] ?? ''));

    if ($kodeBrg === '' || !in_array($kodeBrg, $allowedKodeBrg, true)) {
        return ['payload' => [], 'error' => 'Barang yang dipilih tidak valid.'];
    }

    if (!in_array($statusAktual, ['Layak', 'Tidak Layak'], true)) {
        return ['payload' => [], 'error' => 'Status aktual wajib Layak atau Tidak Layak.'];
    }

    $bobot = [];
    foreach (KODE_KRITERIA_LIST as $kodeKriteria) {
        $field = 'sub_' . strtolower($kodeKriteria);
        $namaSub = trim((string) ($post[$field] ?? ''));

        if ($namaSub === '' || !isset($subkriteriaMap[$kodeKriteria][$namaSub])) {
            return [
                'payload' => [],
                'error'   => "Subkriteria {$kodeKriteria} wajib dipilih dari daftar resmi.",
            ];
        }

        $nilai = (float) $subkriteriaMap[$kodeKriteria][$namaSub];
        if ($nilai < 0.1 || $nilai > 1.0) {
            return ['payload' => [], 'error' => "Nilai bobot {$kodeKriteria} di luar rentang."];
        }

        $bobot[$kodeKriteria] = round($nilai, 1);
    }

    return [
        'payload' => [
            'kode_brg'       => $kodeBrg,
            'status_aktual'  => $statusAktual,
            'bobot'          => $bobot,
        ],
        'error' => null,
    ];
}

/**
 * Build transformasi_data row from decimal weights.
 *
 * @param array<string, float> $bobot keyed by K001..K005
 * @return array{
 *   k1_biner: int, k2_biner: int, k3_biner: int, k4_biner: int, k5_biner: int
 * }
 */
function buildBinerFromBobot(array $bobot): array
{
    return [
        'k1_biner' => toBiner((float) ($bobot['K001'] ?? 0)),
        'k2_biner' => toBiner((float) ($bobot['K002'] ?? 0)),
        'k3_biner' => toBiner((float) ($bobot['K003'] ?? 0)),
        'k4_biner' => toBiner((float) ($bobot['K004'] ?? 0)),
        'k5_biner' => toBiner((float) ($bobot['K005'] ?? 0)),
    ];
}
