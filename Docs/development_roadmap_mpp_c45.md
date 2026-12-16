# Development Roadmap: Sistem Inventory Gudang & Klasifikasi C4.5 (`MPP_C45`)

**Direktori Proyek:** `C:\xampp\htdocs\MPP_C45`

**Database:** `atk` (MySQL / MariaDB)

**Tech Stack:** PHP Native 8.1+, MySQL, HTML5, CSS3, Bootstrap 5, jQuery

**Dokumen Referensi:** `PRD.md` & `AI_RULES.md`

> **Instruksi Pembaruan Progres untuk AI Coding Agent:**
> Setiap kali satu *task* atau *Definition of Done* selesai dikerjakan dan diverifikasi, **WAJIB** ubah checkbox `- [ ]` menjadi `- [x]` pada bagian yang sesuai di file `ROADMAP.md` ini, lalu perbarui tabel ringkasan progres di bawah. Jangan mencentang item yang belum benar-benar dibuat dan diuji.

## Ringkasan Progres Fase Pengembangan

| Fase | Fokus Utama | Status Fase | Output / Deliverable Utama | 
| ----- | ----- | ----- | ----- | 
| **Fase 1** | Fondasi, Database, & Keamanan Inti | `[x] Selesai` | Struktur folder `MPP_C45`, skema SQL `atk`, koneksi PDO, helper keamanan (OWASP), & sistem Login/RBAC. | 
| **Fase 2** | Layout UI & Data Master | `[ ] Belum Selesai` | Template Bootstrap 5 responsif, CRUD Barang (+ Import CSV), serta CRUD 5 Kriteria & 50 Subkriteria. | 
| **Fase 3** | Pembobotan & Transformasi Data | `[ ] Belum Selesai` | Form pembobotan interaktif (jQuery auto-fill), penyimpanan bobot, & konversi otomatis ke biner (`1`/`0`). | 
| **Fase 4** | Filter Data & Engine Decision Tree C4.5 | `[ ] Belum Selesai` | Fitur centang barang latih, algoritma rekursif C4.5 (Entropy, Gain Ratio), & visualisasi pohon keputusan. | 
| **Fase 5** | Evaluasi Model & Transaksi Permintaan | `[ ] Belum Selesai` | Perhitungan Confusion Matrix, modul pengajuan & persetujuan stok barang (dengan DB Transaction). | 
| **Fase 6** | Dashboard, Laporan, & QA Audit | `[ ] Belum Selesai` | Grafik analitik Dashboard, modul cetak/export laporan, serta audit akhir Clean Code & OWASP. | 

## Detail Rencana Kerja & Checklist per Fase

### Fase 1: Fondasi Proyek, Database, & Keamanan Inti

*Tujuan: Menyiapkan kerangka dasar aplikasi yang aman, terstruktur, dan siap menerima modul fitur.*

* **Task 1.1: Inisialisasi Struktur Direktori**
  * [x] Buat folder proyek `MPP_C45` beserta seluruh sub-direktori (`assets/`, `config/`, `includes/`, `modules/`, `database/`).

* **Task 1.2: Perancangan Database & Seed Data (`database/atk.sql`)**
  * [x] Buat seluruh 10 tabel relasional (`users`, `barang`, `kriteria`, `subkriteria`, `nilai_bobot_barang`, `status_aktual_barang`, `filter_pilih_barang`, `transformasi_data`, `hasil_perhitungan`, `permintaan_barang`).
  * [x] Isi *seed data* awal: 2 akun default (`admin` & `user` dengan `password_hash`), 5 kriteria (`K001`–`K005`), dan 50 subkriteria (`0.1`–`1.0`).

* **Task 1.3: Konfigurasi Koneksi & Helper Keamanan (`config/`)**
  * [x] Buat `config/database.php` menggunakan `PDO` dengan mode exception dan `EMULATE_PREPARES = false`.
  * [x] Buat helper global (`config/helpers.php`): fungsi escaping XSS `e()`, generator & validator `csrf_token`, flash message session, dan helper redirect.

* **Task 1.4: Modul Autentikasi & RBAC (`modules/auth/` & `config/auth_check.php`)**
  * [x] Bangun halaman `login.php`, proses autentikasi dengan `password_verify()` + `session_regenerate_id(true)`.
  * [x] Bangun `logout.php` serta fungsi `requireRole(['admin'])` / `requireRole(['user'])` pada `config/auth_check.php`.

**Definition of Done (DoD) Fase 1:**
* [x] Database `atk` berhasil di-import tanpa error.
* [x] Admin dan User dapat login/logout dengan aman, dan akses langsung via URL antar-role terblokir (HTTP 403).

---

### Fase 2: Layout UI Bootstrap 5 & Manajemen Data Master

*Tujuan: Membangun antarmuka pengguna yang konsisten serta pengelolaan data master barang dan kriteria.*

* **Task 2.1: Komponen Layout Reusable (`includes/`)**
  * [ ] Buat `header.php`, `sidebar.php` (menu dinamis sesuai role), `navbar.php`, dan `footer.php` yang memuat Bootstrap 5, jQuery, dan DataTables.

* **Task 2.2: Modul Master Barang (`modules/barang/`)**
  * [ ] Buat tampilan tabel barang dengan jQuery DataTables.
  * [ ] Buat fitur Tambah, Edit (via Bootstrap Modal), dan Hapus barang (dengan validasi CSRF).
  * [ ] Buat fitur **Import CSV** menggunakan `fgetcsv()` lengkap dengan validasi MIME type dan ukuran file.

* **Task 2.3: Modul Master Kriteria & Subkriteria (`modules/kriteria/`)**
  * [ ] Tampilkan 5 kriteria utama beserta daftar 10 subkriteria dan nilai bobotnya (`0.1`–`1.0`).
  * [ ] Sediakan fitur kelola (CRUD) kriteria/subkriteria untuk Admin.

**Definition of Done (DoD) Fase 2:**
* [ ] Seluruh operasi CRUD Barang dan Kriteria berjalan lancar tanpa *SQL Injection* atau *XSS*.
* [ ] Admin dapat mengimpor puluhan data barang sekaligus melalui file `.csv`.

---

### Fase 3: Pembobotan Barang & Transformasi Data Biner

*Tujuan: Menghubungkan data barang dengan kriteria penilaian dan menyiapkan dataset siap olah untuk C4.5.*

* **Task 3.1: Antarmuka Pembobotan Interaktif (`modules/bobot/index.php` & `assets/js/bobot.js`)**
  * [ ] Buat form pemilihan barang, 5 dropdown subkriteria (`K001`–`K005`), dan input/select `Status Aktual` (`Layak` / `Tidak Layak`).
  * [ ] Implementasikan jQuery agar saat subkriteria dipilih, input nilai bobot (`0.1`–`1.0`) terisi otomatis secara *real-time*.

* **Task 3.2: Backend Simpan Bobot & Binarisasi (`modules/bobot/proses.php`)**
  * [ ] Bungkus proses penyimpanan ke dalam *Database Transaction* (`beginTransaction()`).
  * [ ] Simpan nilai desimal ke `nilai_bobot_barang` dan label ke `status_aktual_barang`.
  * [ ] Jalankan konversi otomatis ($v \ge 0.5 \rightarrow 1$, $v < 0.5 \rightarrow 0$) dan simpan ke tabel `transformasi_data`.
  * [ ] Tampilkan tabel pratinjau hasil transformasi biner di halaman bobot.

**Definition of Done (DoD) Fase 3:**
* [ ] Setiap kali Admin menyimpan/mengubah bobot suatu barang, tabel `transformasi_data` otomatis terbarui secara akurat.

---

### Fase 4: Filter Data Latih & Engine Algoritma Decision Tree C4.5

*Tujuan: Membangun inti kecerdasan buatan/klasifikasi sistem menggunakan PHP murni.*

* **Task 4.1: Modul Pilih / Filter Barang (`modules/analisa/pilih_barang.php`)**
  * [ ] Tampilkan daftar barang yang sudah memiliki data transformasi dengan fitur checkbox individual dan `#checkAll` (jQuery).
  * [ ] Simpan daftar `kode_brg` terpilih ke tabel `filter_pilih_barang`.

* **Task 4.2: Engine Perhitungan C4.5 (`modules/analisa/proses_c45.php`)**
  * [ ] Implementasikan fungsi `hitungEntropy()`, `hitungGain()`, `hitungSplitInfo()`, dan `hitungGainRatio()` dengan penanganan kasus pembagian nol (`0`).
  * [ ] Bangun algoritma rekursif pembentuk pohon keputusan (menentukan *Root Node*, *Internal Node*, hingga *Leaf Node* berdasarkan *Gain Ratio* tertinggi).
  * [ ] Simpan rincian perhitungan setiap node ke tabel `hasil_perhitungan`.

* **Task 4.3: Visualisasi Hasil & Pohon Keputusan (`modules/analisa/hasil.php`)**
  * [ ] Tampilkan tabel detail perhitungan Entropy, Gain, Split Info, dan Gain Ratio per node.
  * [ ] Render struktur pohon keputusan (`IF ... THEN ...`) dan diagram pohon berbasis CSS/HTML yang mudah dibaca.

**Definition of Done (DoD) Fase 4:**
* [ ] Perhitungan C4.5 menghasilkan nilai matematis yang akurat dan konsisten tanpa error `NAN` atau `DivisionByZeroError`.

---

### Fase 5: Evaluasi Confusion Matrix & Transaksi Permintaan Stok

*Tujuan: Mengukur akurasi model klasifikasi dan menghubungkan hasil barang layak ke operasional permintaan gudang.*

* **Task 5.1: Klasifikasi Otomatis & Confusion Matrix (`modules/analisa/proses_c45.php` & `hasil.php`)**
  * [ ] Jalankan fungsi prediksi menggunakan *rule* pohon keputusan yang terbentuk untuk mengisi kolom `transformasi_data.status_prediksi`.
  * [ ] Hitung komponen **TP, TN, FP, FN** serta metrik **Accuracy, Precision, Recall, dan F1-Score**, lalu tampilkan dalam kartu metrik Bootstrap.

* **Task 5.2: Modul Permintaan Barang oleh User (`modules/permintaan/index.php`)**
  * [ ] Tampilkan form pengajuan barang khusus untuk stok yang berstatus prediksi **`Layak`** dan stok `> 0`.
  * [ ] Validasi jumlah permintaan tidak melebihi stok tersedia di sisi frontend (jQuery) dan backend (PHP).

* **Task 5.3: Modul Persetujuan Permintaan oleh Admin (`modules/permintaan/proses.php`)**
  * [ ] Admin dapat menyetujui (**Terima**) atau menolak (**Tolak**) pengajuan User.
  * [ ] Jika diterima, jalankan transaksi database untuk mengubah status permintaan dan memotong `barang.stok` secara atomik.

**Definition of Done (DoD) Fase 5:**
* [ ] Confusion Matrix menampilkan persentase akurasi model dengan benar.
* [ ] Pengajuan barang oleh User hingga persetujuan Admin berjalan mulus dan stok barang berkurang sesuai jumlah yang disetujui.

---

### Fase 6: Dashboard Analitik, Laporan, & Final QA Audit

*Tujuan: Menyempurnakan tampilan ringkasan eksekutif, fitur cetak laporan, dan memastikan kualitas kode sesuai `AI_RULES.md`.*

* **Task 6.1: Dashboard Utama (`modules/dashboard/index.php`)**
  * [ ] Tampilkan kartu statistik ringkas (Total Barang, Barang Layak, Barang Tidak Layak, Permintaan Pending) dan grafik distribusi kelayakan menggunakan Chart.js.

* **Task 6.2: Modul Laporan (`modules/laporan/index.php`)**
  * [ ] Sediakan tab/pilihan laporan: Laporan Stok Barang, Laporan Hasil Klasifikasi C4.5, dan Laporan Riwayat Permintaan.
  * [ ] Tambahkan stylesheet `@media print` serta tombol Export Excel/PDF via DataTables.

* **Task 6.3: Final Security & Clean Code Audit**
  * [ ] Lakukan pengecekan menyeluruh berdasarkan *Self-Review Checklist* di `AI_RULES.md` (Prepared Statements, fungsi `e()`, token CSRF, validasi role, dan kebersihan fungsi).

**Definition of Done (DoD) Fase 6:**
* [ ] Seluruh fitur berjalan stabil di PHP 8.1+ tanpa *Notice/Warning*, siap dipresentasikan atau di-deploy ke server lokal/produksi.