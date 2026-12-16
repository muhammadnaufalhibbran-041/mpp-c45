<?php

declare(strict_types=1);

/**
 * Pure helpers for permintaan barang validation.
 */

/**
 * @param array<string, mixed> $post
 * @param array{kode_brg: string, stok: int, status_prediksi: string}|null $barang
 * @return array{payload: array{kode_brg: string, jumlah: int, keterangan: ?string}, error: ?string}
 */
function readPermintaanInputFrom(array $post, ?array $barang): array
{
    $kodeBrg = strtoupper(trim((string) ($post['kode_brg'] ?? '')));
    $jumlah = (int) ($post['jumlah'] ?? 0);
    $keterangan = trim((string) ($post['keterangan'] ?? ''));

    if ($barang === null || $kodeBrg === '' || $kodeBrg !== (string) $barang['kode_brg']) {
        return ['payload' => [], 'error' => 'Barang tidak valid atau tidak tersedia.'];
    }

    if ((string) $barang['status_prediksi'] !== 'Layak') {
        return ['payload' => [], 'error' => 'Hanya barang berprediksi Layak yang dapat diajukan.'];
    }

    $stok = (int) $barang['stok'];
    if ($stok <= 0) {
        return ['payload' => [], 'error' => 'Stok barang tidak tersedia.'];
    }

    if ($jumlah <= 0) {
        return ['payload' => [], 'error' => 'Jumlah permintaan harus lebih dari 0.'];
    }

    if ($jumlah > $stok) {
        return ['payload' => [], 'error' => 'Jumlah permintaan tidak boleh melebihi stok tersedia.'];
    }

    return [
        'payload' => [
            'kode_brg'    => $kodeBrg,
            'jumlah'      => $jumlah,
            'keterangan'  => $keterangan === '' ? null : mb_substr($keterangan, 0, 500),
        ],
        'error' => null,
    ];
}

/**
 * Generate unique-looking permintaan code (caller must ensure DB uniqueness).
 */
function generateKodePermintaan(int $userId): string
{
    return sprintf('PRM-%s-%d-%s', date('Ymd'), $userId, strtoupper(bin2hex(random_bytes(2))));
}

/**
 * Render Bootstrap badge HTML for permintaan status.
 */
function renderStatusBadge(string $status): string
{
    $map = [
        'Pending'  => 'warning text-dark',
        'Diterima' => 'success',
        'Ditolak'  => 'danger',
    ];
    $class = $map[$status] ?? 'secondary';

    return '<span class="badge text-bg-' . e($class) . '">' . e($status) . '</span>';
}
