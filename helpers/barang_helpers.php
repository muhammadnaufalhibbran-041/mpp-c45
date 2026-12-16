<?php

declare(strict_types=1);

/**
 * Pure helpers for barang validation & CSV parsing (unit-testable).
 */

/**
 * @param array<string, mixed> $file
 */
function validateCsvUpload(array $file): ?string
{
    $maxBytes = 2 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return 'Ukuran file maksimal 2MB.';
    }

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($extension !== 'csv') {
        return 'Hanya file ber ekstensi .csv yang diizinkan.';
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_file($tmpName)) {
        return 'File upload tidak ditemukan.';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $allowedMime = ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'];
    if (!in_array($mime, $allowedMime, true)) {
        return 'Tipe MIME file tidak valid untuk CSV.';
    }

    return null;
}

/**
 * @param list<string|null> $row
 */
function isCsvHeaderRow(array $row): bool
{
    $first = strtolower(trim((string) ($row[0] ?? '')));
    return $first === 'kode_brg' || $first === 'kode barang';
}

/**
 * @param list<string|null> $row
 * @return array{kode_brg: string, nm_brg: string, satuan: string, stok: int}|null
 */
function parseCsvBarangRow(array $row): ?array
{
    $kodeBrg = strtoupper(trim((string) ($row[0] ?? '')));
    $nmBrg = trim((string) ($row[1] ?? ''));
    $satuan = trim((string) ($row[2] ?? 'Pcs'));
    $stokRaw = trim((string) ($row[3] ?? '0'));

    if ($kodeBrg === '' || $nmBrg === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $kodeBrg)) {
        return null;
    }

    if ($satuan === '') {
        $satuan = 'Pcs';
    }

    if (!ctype_digit($stokRaw)) {
        return null;
    }

    return [
        'kode_brg' => $kodeBrg,
        'nm_brg'   => mb_substr($nmBrg, 0, 150),
        'satuan'   => mb_substr($satuan, 0, 30),
        'stok'     => (int) $stokRaw,
    ];
}

/**
 * @param array<string, mixed> $post
 * @return array{payload: array<string, mixed>, error: ?string}
 */
function readBarangInputFrom(array $post, bool $requireKode = true): array
{
    $kodeBrg = strtoupper(trim((string) ($post['kode_brg'] ?? '')));
    $nmBrg = trim((string) ($post['nm_brg'] ?? ''));
    $satuan = trim((string) ($post['satuan'] ?? 'Pcs'));
    $stok = (int) ($post['stok'] ?? 0);

    if ($requireKode && ($kodeBrg === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $kodeBrg))) {
        return ['payload' => [], 'error' => 'Kode barang wajib diisi (maks. 20 karakter alfanumerik).'];
    }

    if ($nmBrg === '') {
        return ['payload' => [], 'error' => 'Nama barang wajib diisi.'];
    }

    if ($satuan === '') {
        $satuan = 'Pcs';
    }

    if ($stok < 0) {
        return ['payload' => [], 'error' => 'Stok tidak boleh negatif.'];
    }

    return [
        'payload' => [
            'kode_brg' => $kodeBrg,
            'nm_brg'   => mb_substr($nmBrg, 0, 150),
            'satuan'   => mb_substr($satuan, 0, 30),
            'stok'     => $stok,
        ],
        'error' => null,
    ];
}

/**
 * Wrapper that reads from $_POST for controllers.
 *
 * @return array{payload: array<string, mixed>, error: ?string}
 */
function readBarangInput(bool $requireKode = true): array
{
    return readBarangInputFrom($_POST, $requireKode);
}
