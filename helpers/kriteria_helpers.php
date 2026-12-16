<?php

declare(strict_types=1);

/**
 * Pure helpers for kriteria / subkriteria validation (unit-testable).
 */

/**
 * @param array<string, mixed> $post
 * @return array{payload: array<string, mixed>, error: ?string}
 */
function readSubkriteriaInputFrom(array $post): array
{
    $kode = strtoupper(trim((string) ($post['kode_kriteria'] ?? '')));
    $nama = trim((string) ($post['nama_subkriteria'] ?? ''));
    $bobotRaw = trim((string) ($post['nilai_bobot'] ?? ''));

    if (!preg_match('/^K[0-9]{3}$/', $kode)) {
        return ['payload' => [], 'error' => 'Kode kriteria tidak valid.'];
    }

    if ($nama === '') {
        return ['payload' => [], 'error' => 'Nama subkriteria wajib diisi.'];
    }

    if (!is_numeric($bobotRaw)) {
        return ['payload' => [], 'error' => 'Nilai bobot harus numerik.'];
    }

    $bobot = round((float) $bobotRaw, 1);
    if ($bobot < 0.1 || $bobot > 1.0) {
        return ['payload' => [], 'error' => 'Nilai bobot harus antara 0.1 sampai 1.0.'];
    }

    return [
        'payload' => [
            'kode_kriteria'    => $kode,
            'nama_subkriteria' => mb_substr($nama, 0, 100),
            'nilai_bobot'      => number_format($bobot, 1, '.', ''),
        ],
        'error' => null,
    ];
}

/**
 * Wrapper that reads from $_POST for controllers.
 *
 * @return array{payload: array<string, mixed>, error: ?string}
 */
function readSubkriteriaInput(): array
{
    return readSubkriteriaInputFrom($_POST);
}

/**
 * Validate kriteria code format (K001–K999).
 */
function isValidKodeKriteria(string $kode): bool
{
    return (bool) preg_match('/^K[0-9]{3}$/', strtoupper(trim($kode)));
}
