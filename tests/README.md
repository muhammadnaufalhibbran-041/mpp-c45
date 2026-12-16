# Unit Tests (PHPUnit)

## Kenapa PHPUnit?

Untuk PHP Native, **PHPUnit** adalah pilihan terbaik:

| Opsi | Cocok untuk | Catatan |
|------|-------------|---------|
| **PHPUnit** | Unit & integration test | Standar industri, matang, dokumentasi lengkap |
| Pest | Syntax lebih ringkas | Tetap berbasis PHPUnit |
| Script `assert` manual | Demo cepat | Sulit di-maintain, tidak direkomendasikan |

Composer dipakai **hanya sebagai `require-dev`**. Aplikasi tetap bisa jalan di XAMPP tanpa `vendor/` (sesuai acceptance criteria PRD).

## Menjalankan test

```bash
composer install
composer test
# atau
vendor/bin/phpunit
```

## Apa yang diuji

- `config/helpers.php` — XSS escape, CSRF, flash message
- `helpers/barang_helpers.php` — validasi input & parsing CSV
- `helpers/kriteria_helpers.php` — validasi kode/bobot subkriteria
- `config/auth_check.php` — session auth & RBAC helper

Logic murni dipisah ke folder `helpers/` agar bisa di-unit-test tanpa HTTP request / redirect.
