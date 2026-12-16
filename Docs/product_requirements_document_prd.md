# Product Requirements Document (PRD)

**Project Name:** Sistem Informasi Inventory Gudang & Klasifikasi Kelayakan Stok Barang (Decision Tree C4.5)  
**Tech Stack:** PHP Native (PHP 8.x), MySQL (MariaDB), HTML5, CSS3, Bootstrap 5, jQuery  
**Document Purpose:** Spesifikasi teknis, arsitektur folder, skema database, dan aturan logika terstruktur untuk diimplementasikan oleh AI Coding Agent / PHP Developer.

---

## 1. Ringkasan Eksekutif & Konteks Masalah

Aplikasi ini adalah sistem manajemen inventory gudang berbasis web yang dilengkapi dengan modul *Data Mining* menggunakan **Algoritma Decision Tree C4.5**. Sistem bertujuan membantu petugas gudang (Admin) mengklasifikasikan kelayakan stok barang secara otomatis ke dalam dua kelas keputusan: **`Layak`** atau **`Tidak Layak`** berdasarkan 5 kriteria evaluasi, sekaligus memfasilitasi pemohon (User/Tenan) untuk mengajukan permintaan stok barang yang dinyatakan layak.

---

## 2. Tech Stack & Arsitektur Proyek (PHP Native)

### 2.1. Spesifikasi Teknologi
* **Backend:** PHP Native 8.1+ (Prosedural terstruktur atau OOP ringan, wajib menggunakan `PDO` atau `mysqli` dengan *Prepared Statements*).
* **Database:** MySQL 8.0 / MariaDB 10.4+ (Engine: `InnoDB`, Charset: `utf8mb4`).
* **Frontend UI:** HTML5, CSS3, **Bootstrap 5.3** (via CDN atau lokal di `assets/vendor/`).
* **Interaktivitas & AJAX:** **jQuery 3.7+** (untuk manipulasi DOM, auto-fill nilai bobot dari subkriteria, *select-all checkbox*, DataTables, dan AJAX request).
* **Library Pendukung (Opsional / Ringan):**
  * **DataTables (jQuery plugin):** Untuk pencarian, paginasi, dan tombol export (Excel/PDF/Print) pada tabel.
  * **Chart.js:** Untuk grafik distribusi kelayakan barang pada Dashboard.

### 2.2. Struktur Direktori Proyek
AI Agent wajib mengikuti struktur folder berikut agar kode modular dan mudah dikelola:

```text
/inventory-c45/
├── assets/
│   ├── css/
│   │   └── custom.css              # Styling tambahan & tree diagram CSS
│   ├── js/
│   │   ├── app.js                  # Global jQuery handlers & DataTables init
│   │   └── bobot.js                # Logika jQuery auto-fill nilai bobot & select-all
│   └── vendor/                     # Bootstrap 5, jQuery, Bootstrap Icons / FontAwesome
├── config/
│   ├── database.php                # Koneksi PDO/MySQLi & helper query
│   └── auth_check.php              # Middleware pengecekan $_SESSION & role
├── includes/
│   ├── header.php                  # Tag <head>, CSS Bootstrap, pembuka layout
│   ├── sidebar.php                 # Menu navigasi dinamis berdasarkan role (Admin/User)
│   ├── navbar.php                  # Topbar profil user & tombol logout
│   └── footer.php                  # Script jQuery, Bootstrap JS, penutup HTML
├── modules/
│   ├── auth/
│   │   ├── login.php               # Form & proses autentikasi
│   │   └── logout.php              # Destroy session
│   ├── dashboard/
│   │   └── index.php               # Ringkasan metrik & grafik
│   ├── barang/
│   │   ├── index.php               # List stok barang (CRUD & Import CSV)
│   │   └── proses.php              # Handler POST/AJAX tambah, edit, hapus, import CSV
│   ├── kriteria/
│   │   ├── index.php               # List 5 Kriteria & 50 Subkriteria
│   │   └── proses.php              # Handler CRUD kriteria/subkriteria
│   ├── bobot/
│   │   ├── index.php               # Form & tabel pembobotan + status aktual
│   │   └── proses.php              # Simpan bobot & otomatis isi tabel transformasi_data
│   ├── analisa/
│   │   ├── pilih_barang.php        # Form centang barang yang akan dianalisis
│   │   ├── proses_c45.php          # Engine algoritma C4.5 & Confusion Matrix
│   │   └── hasil.php               # Tampilan tabel node, pohon keputusan, & Confusion Matrix
│   ├── permintaan/
│   │   ├── index.php               # Form ajuan (User) & daftar validasi (Admin)
│   │   └── proses.php              # Handler submit ajuan & update status (Terima/Tolak)
│   └── laporan/
│       └── index.php               # Laporan stok, hasil C4.5, & permintaan (Print/Export)
├── database/
│   └── inventory_c45.sql           # File SQL lengkap (CREATE TABLE + Seed Data)
└── index.php                       # Entry point (redirect ke login atau dashboard)
```

---

## 3. Peran Pengguna & Hak Akses (RBAC)

Autentikasi dikelola menggunakan PHP `$_SESSION['user_id']`, `$_SESSION['username']`, dan `$_SESSION['role']`.

| Role | Deskripsi | Hak Akses Utama |
| :--- | :--- | :--- |
| **`admin`** | Petugas Pengelola Gudang | Full CRUD master barang (termasuk import CSV), kriteria, subkriteria, input pembobotan barang, filter data latih, eksekusi perhitungan C4.5 & Confusion Matrix, menyetujui/menolak permintaan barang, cetak/ekspor laporan. |
| **`user`** | Pemohon / Unit Layanan / Tenan | Melihat daftar stok barang yang tersedia/layak, mengajukan permintaan barang, memantau status persetujuan permintaan, melihat laporan stok. |

---

## 4. Arsitektur Data & Skema Database (MySQL)

Buat file `database/inventory_c45.sql` dengan skema tabel relasional berikut:

### 4.1. `users`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `username` `VARCHAR(50) UNIQUE NOT NULL`
* `password` `VARCHAR(255) NOT NULL` *(menggunakan `password_hash($pass, PASSWORD_DEFAULT)`)*
* `nama_lengkap` `VARCHAR(100) NOT NULL`
* `role` `ENUM('admin', 'user') DEFAULT 'user'`
* `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

### 4.2. `barang`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `kode_brg` `VARCHAR(20) UNIQUE NOT NULL` *(Contoh: `BRG001`)*
* `nm_brg` `VARCHAR(150) NOT NULL`
* `satuan` `VARCHAR(30) DEFAULT 'Pcs'`
* `stok` `INT DEFAULT 0`
* `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

### 4.3. `kriteria`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `kode_kriteria` `VARCHAR(10) UNIQUE NOT NULL` *(`K001` s.d. `K005`)*
* `nama_kriteria` `VARCHAR(100) NOT NULL`

### 4.4. `subkriteria`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `kode_kriteria` `VARCHAR(10) NOT NULL` *(FK -> `kriteria.kode_kriteria` ON DELETE CASCADE)*
* `nama_subkriteria` `VARCHAR(100) NOT NULL`
* `nilai_bobot` `DECIMAL(3,1) NOT NULL` *(Range: `0.1` sampai `1.0`)*

### 4.5. `nilai_bobot_barang`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `kode_brg` `VARCHAR(20) NOT NULL` *(FK -> `barang.kode_brg` ON DELETE CASCADE)*
* `kode_kriteria` `VARCHAR(10) NOT NULL` *(FK -> `kriteria.kode_kriteria` ON DELETE CASCADE)*
* `bobot_nilai` `DECIMAL(3,1) NOT NULL`

### 4.6. `status_aktual_barang`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `kode_brg` `VARCHAR(20) UNIQUE NOT NULL` *(FK -> `barang.kode_brg` ON DELETE CASCADE)*
* `status_aktual` `ENUM('Layak', 'Tidak Layak') NOT NULL`

### 4.7. `filter_pilih_barang`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `kode_brg` `VARCHAR(20) UNIQUE NOT NULL` *(FK -> `barang.kode_brg` ON DELETE CASCADE)*

### 4.8. `transformasi_data`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `kode_brg` `VARCHAR(20) UNIQUE NOT NULL` *(FK -> `barang.kode_brg` ON DELETE CASCADE)*
* `k1_biner` `TINYINT(1) NOT NULL` *(`1` jika >= 0.5, `0` jika < 0.5)*
* `k2_biner` `TINYINT(1) NOT NULL`
* `k3_biner` `TINYINT(1) NOT NULL`
* `k4_biner` `TINYINT(1) NOT NULL`
* `k5_biner` `TINYINT(1) NOT NULL`
* `status_aktual` `ENUM('Layak', 'Tidak Layak') NOT NULL`
* `status_prediksi` `ENUM('Layak', 'Tidak Layak') NULL` *(Diisi otomatis setelah proses C4.5 berjalan)*

### 4.9. `hasil_perhitungan`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `node` `INT NOT NULL`
* `parent_condition` `VARCHAR(150) DEFAULT 'ROOT'`
* `atribut` `VARCHAR(100) NOT NULL`
* `value` `VARCHAR(50) NOT NULL` *(`Total`, `Layak (1)`, `Tidak Layak (0)`)*
* `jumlah_kasus` `INT NOT NULL`
* `tidak_layak` `INT NOT NULL`
* `layak` `INT NOT NULL`
* `entropy` `DOUBLE NOT NULL`
* `gain` `DOUBLE NULL`
* `split_info` `DOUBLE NULL`
* `gain_ratio` `DOUBLE NULL`

### 4.10. `permintaan_barang`
* `id` `INT AUTO_INCREMENT PRIMARY KEY`
* `kode_permintaan` `VARCHAR(30) UNIQUE NOT NULL`
* `user_id` `INT NOT NULL` *(FK -> `users.id`)*
* `kode_brg` `VARCHAR(20) NOT NULL` *(FK -> `barang.kode_brg`)*
* `jumlah` `INT NOT NULL`
* `keterangan` `TEXT NULL`
* `status` `ENUM('Pending', 'Diterima', 'Ditolak') DEFAULT 'Pending'`
* `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

---

## 5. Data Master Referensi (Seed Data SQL)

File `database/inventory_c45.sql` wajib menyertakan `INSERT` awal untuk:
1. **Akun Default:**
   * `admin` / `admin123` (role: `admin`)
   * `user` / `user123` (role: `user`)
2. **5 Kriteria & 50 Subkriteria:**
   * **`K001` (Kualitas Barang):** `0.1` Sangat Buruk, `0.2` Buruk, `0.3` Di Bawah Standar, `0.4` Cukup Buruk, `0.5` Standar, `0.6` Cukup Baik, `0.7` Baik, `0.8` Sangat Baik, `0.9` Unggul, `1.0` Luar Biasa.
   * **`K002` (Jumlah Permintaan):** `0.1` Sangat Rendah, `0.2` Rendah, `0.3` Jarang Diminta, `0.4` Cukup Rendah, `0.5` Sedang, `0.6` Cukup Tinggi, `0.7` Tinggi, `0.8` Sangat Tinggi, `0.9` Permintaan Maksimal, `1.0` Dominan di Pasar.
   * **`K003` (Durabilitas):** `0.1` < 1 Bulan, `0.2` 1–3 Bulan, `0.3` 3–6 Bulan, `0.4` 6–12 Bulan, `0.5` 1–2 Tahun, `0.6` 2–3 Tahun, `0.7` 3–5 Tahun, `0.8` 5–7 Tahun, `0.9` > 7 Tahun, `1.0` Hampir Abadi.
   * **`K004` (Lead Time):** `0.1` > 30 Hari, `0.2` 21–30 Hari, `0.3` 15–20 Hari, `0.4` 11–14 Hari, `0.5` 8–10 Hari, `0.6` 6–7 Hari, `0.7` 4–5 Hari, `0.8` 2–3 Hari, `0.9` 1 Hari, `1.0` Instan / Ready Stock.
   * **`K005` (Kedaluwarsa):** `0.1` < 1 Minggu, `0.2` 1–2 Minggu, `0.3` 2–4 Minggu, `0.4` 1–2 Bulan, `0.5` 2–3 Bulan, `0.6` 3–6 Bulan, `0.7` 6–9 Bulan, `0.8` 9–12 Bulan, `0.9` 1–2 Tahun, `1.0` > 2 Tahun / Non-Expired.

---

## 6. Spesifikasi Fungsional & Aturan Logika

### 6.1. Modul Autentikasi & Layout Bootstrap (`F-01`)
* Halaman login menggunakan Bootstrap 5 Card terpusat dengan validasi sesi PHP.
* Setelah login berhasil, gunakan layout *Admin Dashboard* (Sidebar kiri responsif + Topbar + Konten utama) menggunakan komponen Bootstrap 5 (`navbar`, `nav-pills`, `card`, `badge`, `alert`).
* Flash message (notifikasi sukses/gagal) disimpan di `$_SESSION['flash']` dan ditampilkan sebagai komponen Bootstrap `alert-dismissible`.

### 6.2. Modul Manajemen Master Data & Import CSV (`F-02`)
* **CRUD Barang (`modules/barang/index.php`):** Menggunakan Bootstrap Modal untuk tambah/edit barang dan jQuery DataTables untuk tampilan tabel.
* **Import CSV Native PHP:** Menggunakan fungsi bawaan PHP `fgetcsv()` untuk mengunggah daftar barang secara massal dari file `.csv` (format kolom: `kode_brg,nm_brg,satuan,stok`).

### 6.3. Modul Pembobotan & Transformasi Data (`F-03`)
* **Interaksi jQuery pada Form Bobot (`assets/js/bobot.js`):**
  * Admin memilih `<select name="kode_brg">` dan memilih subkriteria pada dropdown `K001` s.d. `K005`.
  * Setiap `<option>` subkriteria menyimpan atribut `data-bobot="0.8"`. Ketika berubah (`$('.select-subkriteria').on('change', ...)`), jQuery otomatis mengisi input readonly nilai bobot di sebelahnya.
* **Aturan Binarisasi di Backend (`modules/bobot/proses.php`):**
  Setiap nilai bobot kriteria $v$ dikonversi menjadi biner $b$:
  $$b = \begin{cases} 1, & \text{jika } v \ge 0.5 \\ 0, & \text{jika } v < 0.5 \end{cases}$$
  Hasilnya langsung disimpan/di-update ke `nilai_bobot_barang`, `status_aktual_barang`, dan `transformasi_data`.

### 6.4. Modul Filter Barang (`F-04`)
* Pada `modules/analisa/pilih_barang.php`, tampilkan seluruh barang yang sudah memiliki data bobot dengan checkbox `name="kode_brg[]"`.
* Gunakan jQuery untuk fitur **"Pilih Semua" (`#checkAll`)**:
  ```javascript
  $('#checkAll').on('change', function() {
      $('.check-item').prop('checked', $(this).is(':checked'));
  });
  ```
* Saat disubmit, sistem mengosongkan `filter_pilih_barang` (`TRUNCATE TABLE`) dan menyimpan `kode_brg` yang dicentang.

### 6.5. Modul Engine Algoritma Decision Tree C4.5 (`F-05`)
Pada `modules/analisa/proses_c45.php`, implementasikan fungsi rekursif PHP murni untuk dataset barang yang ada di `filter_pilih_barang`:

1. **Fungsi Helper Entropy PHP:**
   ```php
   function hitungEntropy(int $layak, int $tidakLayak): float {
       $total = $layak + $tidakLayak;
       if ($total === 0 || $layak === 0 || $tidakLayak === 0) {
           return 0.0;
       }
       $pLayak = $layak / $total;
       $pTidak = $tidakLayak / $total;
       return (-$pLayak * log($pLayak, 2)) - ($pTidak * log($pTidak, 2));
   }
   ```
2. **Perhitungan per Atribut ($A \in \{k1\_biner, \dots, k5\_biner\}$):**
   * Hitung $\text{Entropy}(S)$ pada subset data node aktif.
   * Kelompokkan data berdasarkan nilai `1` dan `0`, hitung $\text{Entropy}(S_1)$ dan $\text{Entropy}(S_0)$.
   * Hitung **Information Gain**:
     $$\text{Gain}(S, A) = \text{Entropy}(S) - \left(\frac{|S_1|}{|S|}\text{Entropy}(S_1) + \frac{|S_0|}{|S|}\text{Entropy}(S_0)\right)$$
   * Hitung **Split Information**:
     $$\text{SplitInfo}(S, A) = -\left(\frac{|S_1|}{|S|}\log_2\frac{|S_1|}{|S|} + \frac{|S_0|}{|S|}\log_2\frac{|S_0|}{|S|}\right)$$
     *(Tangani jika $|S_1|=0$ atau $|S_0|=0$ agar tidak menghasilkan `NAN` / `-INF` pada `log($p, 2)`).*
   * Hitung **Gain Ratio**:
     $$\text{GainRatio}(S, A) = (\text{SplitInfo}(S, A) == 0) \ ? \ 0 : \frac{\text{Gain}(S, A)}{\text{SplitInfo}(S, A)}$$
3. **Pembentukan Pohon & Stopping Criteria:**
   * Pilih atribut dengan `GainRatio` tertinggi sebagai node pemecah.
   * Hentikan rekursi cabang jika: (a) $\text{Entropy} == 0$, (b) atribut sudah habis, atau (c) seluruh atribut tersisa memiliki $\text{GainRatio} \le 0$. Tentukan keputusan *Leaf Node* berdasarkan kelas mayoritas (`Layak` vs `Tidak Layak`).
   * Simpan semua baris perhitungan ke tabel `hasil_perhitungan` dan simpan struktur pohon (misal dalam format JSON di `$_SESSION['tree_structure']` atau tabel konfigurasi) untuk dirender menjadi diagram pohon CSS/HTML di halaman `hasil.php`.

### 6.6. Modul Evaluasi Confusion Matrix (`F-06`)
* Setelah pohon keputusan terbentuk, jalankan fungsi `prediksiBarang($row, $tree)` untuk setiap baris data terpilih, lalu simpan hasilnya ke kolom `transformasi_data.status_prediksi`.
* Hitung **TP, TN, FP, FN** dan tampilkan dalam komponen tabel Bootstrap beserta kartu metrik:
  * **Accuracy** $= \frac{TP + TN}{TP + TN + FP + FN} \times 100\%$
  * **Precision** $= \frac{TP}{TP + FP} \times 100\%$
  * **Recall** $= \frac{TP}{TP + FN} \times 100\%$
  * **F1-Score** $= 2 \times \frac{\text{Precision} \times \text{Recall}}{\text{Precision} + \text{Recall}}$

### 6.7. Modul Permintaan Barang & Laporan (`F-07`)
* **User:** Mengajukan permintaan melalui form Bootstrap hanya untuk barang dengan `status_prediksi = 'Layak'` dan `stok > 0`. Validasi jumlah permintaan tidak boleh melebihi `stok` tersedia.
* **Admin:** Mengklik tombol **Terima** atau **Tolak** (bisa menggunakan AJAX jQuery atau form POST). Jika **Terima**, jalankan transaksi database (`BEGIN TRANSACTION` -> update status menjadi `'Diterima'` -> kurangi `barang.stok` -> `COMMIT`).
* **Laporan:** Gunakan tombol print bawaan browser (`window.print()` dengan CSS `@media print` agar sidebar disembunyikan saat dicetak) serta tombol export dari jQuery DataTables.

---

## 7. Standar Keamanan & Kualitas Kode PHP Native

1. **Pencegahan SQL Injection:** Seluruh query yang menerima input user wajib menggunakan `PDO::prepare()` / `mysqli_prepare()`. Dilarang menggabungkan variabel langsung ke string SQL.
2. **Pencegahan XSS:** Seluruh output teks ke HTML wajib dibungkus fungsi helper `e($str)` yang memanggil `htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8')`.
3. **Zero PHP Notices/Warnings:** Pastikan pengecekan `isset()` / null coalescing (`??`) diterapkan pada seluruh akses array `$_POST`, `$_GET`, dan `$_SESSION` agar kompatibel penuh dengan PHP 8.x.

---

## 8. Kriteria Penerimaan (Acceptance Criteria)

* [ ] Aplikasi dapat dijalankan langsung di lingkungan XAMPP / Laragon / PHP Built-in Server tanpa memerlukan Composer/NPM build step.
* [ ] File `database/inventory_c45.sql` berhasil diimpor ke MySQL dan langsung menyediakan akun login serta 5 Kriteria + 50 Subkriteria.
* [ ] jQuery otomatis mengisi nilai bobot (`0.1`–`1.0`) saat subkriteria dipilih, dan PHP otomatis mengonversi ke biner (`1` / `0`).
* [ ] Perhitungan C4.5 bebas dari error pembagian nol (`DivisionByZeroError`) maupun `NAN` pada fungsi `log(..., 2)`.
* [ ] Halaman hasil analisa menampilkan tabel perhitungan per node, visualisasi pohon keputusan, dan metrik Confusion Matrix secara akurat.
* [ ] Alur permintaan barang dari User hingga validasi Admin memperbarui stok barang dengan aman.