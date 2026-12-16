# AI Coding Rules & Security Standards (`MPP_C45`)

**Target Project:** Sistem Informasi Inventory Gudang & Klasifikasi Kelayakan Stok Barang (`MPP_C45` / Database: `atk`)  
**Tech Stack:** PHP Native 8.1+, MySQL/MariaDB, HTML5, CSS3, Bootstrap 5, jQuery  
**Instruction for AI Agent:** Anda **WAJIB** mematuhi seluruh aturan arsitektur, kualitas kode (*Clean Code*), dan standar keamanan (**OWASP Top 10**) di bawah ini pada setiap baris kode yang Anda hasilkan atau modifikasi.

---

## 1. Prinsip Clean Code, Maintainability, & Reusability

### 1.1. Struktur & Modularitas (Separation of Concerns)
* **Pisahkan Logika & Tampilan (View vs Action):**
  * File tampilan (`index.php`, `hasil.php`, dll.) **HANYA** boleh berisi kode HTML/Bootstrap dan pemanggilan variabel siap tampil.
  * Seluruh pemrosesan form (`$_POST`), query modifikasi database (`INSERT`, `UPDATE`, `DELETE`), dan algoritma perhitungan berat (C4.5) **WAJIB** dipisahkan ke file handler khusus (misal: `proses.php`, `proses_c45.php`).
* **DRY (Don't Repeat Yourself) & Reusable Components:**
  * Komponen UI yang berulang (`<head>`, sidebar, navbar, modal konfirmasi hapus, footer scripts) wajib dipecah ke dalam folder `includes/` dan dipanggil menggunakan `require_once`.
  * Logika umum (koneksi database, pengecekan sesi, *flash message*, sanitasi output, dan fungsi matematika C4.5) wajib dibungkus dalam fungsi *helper* yang dapat digunakan ulang di `config/` atau `helpers/`.
* **Single Responsibility Principle (SRP):**
  * Satu fungsi PHP atau JavaScript hanya boleh mengerjakan **satu tugas spesifik**.
  * Batasi panjang fungsi maksimal **30–40 baris**. Jika lebih panjang, pecah menjadi beberapa sub-fungsi kecil yang deskriptif.

### 1.2. Konvensi Penamaan & Keterbacaan (Readability)
* **Penamaan Eksplisit & Konsisten:**
  * Gunakan `camelCase` untuk variabel dan nama fungsi PHP/JS (contoh: `$daftarBarang`, `hitungGainRatio()`, `formatTanggalIndo()`).
  * Gunakan `snake_case` untuk nama file, folder, dan kolom/tabel database agar selaras dengan konvensi MySQL (`kode_brg`, `nilai_bobot_barang`, `proses_c45.php`).
  * Gunakan `UPPER_SNAKE_CASE` untuk konstanta (`DB_HOST`, `THRESHOLD_KELAYAKAN`).
  * Hindari singkatan yang membingungkan (gunakan `$jumlahLayak`, bukan `$jmlLyk`).
* **Early Return (Hindari Nested `if-else` Bertingkat):**
  * Gunakan pola *Guard Clauses* / *Early Return* untuk validasi agar kode rata kiri dan mudah dibaca (maksimal kedalaman indentasi **2–3 level**).
  * *Contoh Baik:*
    ```php
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirectWithFlash('index.php', 'danger', 'Metode request tidak valid.');
    }
    if (empty($kodeBrg)) {
        redirectWithFlash('index.php', 'warning', 'Kode barang wajib diisi.');
    }
    // Proses utama di sini...
    ```
* **Komentar yang Bermakna (Explain "Why", Not "What"):**
  * Jangan menulis komentar untuk hal yang sudah jelas dari nama fungsi. Tulis komentar singkat (PHPDoc) untuk menjelaskan parameter, tipe kembalian (*return type*), dan alasan rumus/aturan bisnis (misal: penanganan `log(0)` pada rumus Entropy C4.5).

### 1.3. Standar Kode PHP 8.1+, jQuery, & Bootstrap 5
* **Strict Typing & Null Safety:**
  * Tambahkan `declare(strict_types=1);` di bagian atas file logika/helper PHP.
  * Selalu gunakan *null coalescing operator* (`??`) saat membaca input agar bebas dari *PHP Warning: Undefined array key* (contoh: `$kodeBrg = trim($_POST['kode_brg'] ?? '');`).
* **Clean jQuery Practices:**
  * Simpan seluruh skrip jQuery di file `.js` eksternal (`assets/js/`), hindari menulis `<script>` inline di dalam file `.php` kecuali untuk passing variabel konfigurasi awal.
  * Bungkus inisialisasi DOM di dalam `$(function() { ... });` dan gunakan *event delegation* (`$(document).on('click', '.btn-hapus', ...)`) untuk elemen dinamis di dalam DataTables.
* **Clean Bootstrap 5 UI:**
  * Gunakan kelas utilitas bawaan Bootstrap 5 (`mb-3`, `d-flex`, `table-responsive`, `badge`) daripada menulis CSS kustom yang tidak perlu.

---

## 2. Standar Keamanan Wajib (OWASP Top 10 Compliance)

AI Agent **DILARANG** menghasilkan kode yang memiliki celah keamanan berikut:

### 2.1. Pencegahan SQL Injection (OWASP A03:2021 - Injection)
* **100% Prepared Statements:** Seluruh query database yang melibatkan variabel atau input pengguna **WAJIB** menggunakan `PDO` (`$pdo->prepare()` + `execute()`) atau `MySQLi` (`prepare()` + `bind_param()`).
* **Dilarang Keras** menggabungkan variabel langsung ke dalam string SQL (seperti `"SELECT * FROM barang WHERE kode_brg = '$kode'"`).
* Untuk klausa `IN (...)` dinamis (seperti pada modul `pilih_barang.php`), gunakan *placeholder* tanda tanya `?` yang di-generate sesuai jumlah elemen array.

### 2.2. Pencegahan Cross-Site Scripting / XSS (OWASP A03:2021 - Injection)
* **Output Escaping Wajib:** Setiap data yang berasal dari database atau input user yang dicetak ke HTML **WAJIB** dibungkus menggunakan fungsi helper `e()`:
  ```php
  function e(?string $value): string {
      return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  }
  ```
* Di sisi jQuery, gunakan `.text()` untuk menyisipkan teks dinamis ke DOM; hindari `.html()` kecuali kontennya sudah disanitasi.

### 2.3. Keamanan Autentikasi & Manajemen Sesi (OWASP A07:2021)
* **Password Hashing:** Password pengguna wajib di-hash menggunakan `password_hash($password, PASSWORD_BCRYPT)` dan diverifikasi dengan `password_verify($inputPassword, $hashFromDb)`. **DILARANG** menggunakan `MD5`, `SHA1`, atau *plain text*.
* **Session Hardening:**
  * Panggil `session_regenerate_id(true)` tepat setelah proses login berhasil untuk mencegah serangan *Session Fixation*.
  * Konfigurasikan cookie sesi dengan flag `httponly => true` dan `samesite => 'Lax'`.
  * Hancurkan seluruh data sesi (`$_SESSION = []`, `session_destroy()`) saat logout.

### 2.4. Broken Access Control / Otorisasi RBAC (OWASP A01:2021)
* **Server-Side Role Validation:** Jangan hanya menyembunyikan menu di sidebar HTML berdasarkan role (`admin` vs `user`).
* Setiap halaman dan file pemroses (`proses.php`) **WAJIB** memanggil fungsi middleware di baris paling atas:
  ```php
  require_once __DIR__ . '/../../config/auth_check.php';
  requireRole(['admin']); // Blokir akses langsung via URL jika bukan admin (HTTP 403)
  ```

### 2.5. Pencegahan Cross-Site Request Forgery / CSRF (OWASP A01:2021)
* **CSRF Token pada Semua Form & Aksi Modifikasi Data:**
  * Generate token acak menggunakan `bin2hex(random_bytes(32))` di dalam `$_SESSION['csrf_token']`.
  * Sertakan `<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">` di setiap form `POST` dan header `X-CSRF-TOKEN` pada request AJAX jQuery.
  * Validasi token menggunakan `hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')` sebelum menjalankan aksi `INSERT`, `UPDATE`, `DELETE`, atau proses C4.5.

### 2.6. Keamanan Upload File / Import CSV (OWASP A04 & A08)
* Validasi ekstensi file (hanya `.csv`) **DAN** tipe MIME sebenarnya menggunakan `finfo_file()` (`text/plain`, `text/csv`, `application/vnd.ms-excel`).
* Batasi ukuran maksimal file unggahan (misal maksimal `2MB`).
* Jangan pernah menyimpan file unggahan ke direktori publik dengan nama asli dari user tanpa sanitasi.

### 2.7. Integritas Data & Error Handling (OWASP A05 & A09)
* **Database Transactions:** Operasi yang memodifikasi lebih dari satu tabel secara bersamaan (misal: menyimpan bobot ke `nilai_bobot_barang` sekaligus `transformasi_data`, atau menyetujui permintaan sekaligus mengurangi `barang.stok`) **WAJIB** dibungkus dalam `beginTransaction()`, `commit()`, dan `rollBack()` pada blok `try-catch`.
* **Safe Error Messages:** Jangan pernah menampilkan pesan error mentah SQL/PHP (`$e->getMessage()`) ke pengguna akhir di layar browser. Catat detail error ke log server (`error_log()`) dan tampilkan pesan yang ramah serta aman kepada user.

---

## 3. Checklist Verifikasi Mandiri AI Agent (Self-Review)

Sebelum menyelesaikan setiap tugas pembuatan/perubahan kode, AI Agent wajib memastikan:
- [x] Nama folder proyek (`MPP_C45`) dan nama database (`atk`) telah sesuai.
- [x] Tidak ada query SQL tanpa *Prepared Statement*.
- [x] Semua variabel yang dicetak di HTML menggunakan fungsi `e()`.
- [x] Semua form `POST` memiliki pengecekan `csrf_token` dan pengecekan hak akses `requireRole()`.
- [x] Tidak ada kode duplikat yang seharusnya bisa dijadikan fungsi helper atau komponen `includes/`.
- [x] Perhitungan C4.5 aman dari pembagian nol (`DivisionByZeroError`) dan nilai logaritma nol (`NAN`).

> **Audit Fase 6 (2026-12-16):** Semua `proses*.php` memakai CSRF + `requireRole`/`requireLogin`; input laporan `tab` di-whitelist; tidak ditemukan query SQL dengan interpolasi variabel user; PHPUnit 43 tests hijau.