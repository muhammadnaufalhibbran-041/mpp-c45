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
| **Fase 2** | Layout UI & Data Master | `[x] Selesai` | Template Bootstrap 5 responsif, CRUD Barang (+ Import CSV), serta CRUD 5 Kriteria & 50 Subkriteria. | 
| **Fase 3** | Pembobotan & Transformasi Data | `[x] Selesai` | Form pembobotan interaktif (jQuery auto-fill), penyimpanan bobot, & konversi otomatis ke biner (`1`/`0`). | 
| **Fase 4** | Filter Data & Engine Decision Tree C4.5 | `[x] Selesai` | Fitur centang barang latih, algoritma rekursif C4.5 (Entropy, Gain Ratio), & visualisasi pohon keputusan. | 
| **Fase 5** | Evaluasi Model & Transaksi Permintaan | `[x] Selesai` | Perhitungan Confusion Matrix, modul pengajuan & persetujuan stok barang (dengan DB Transaction). | 
| **Fase 6** | Dashboard, Laporan, & QA Audit | `[x] Selesai` | Grafik analitik Dashboard, modul cetak/export laporan, serta audit akhir Clean Code & OWASP. | 
| **Fase 7** | UI/UX Polish & Visual Design System | `[x] Selesai` | Design tokens, login premium, shell layout refined, komponen ramah pengguna, empty/loading states, polish responsif & aksesibilitas. | 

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
  * [x] Buat `header.php`, `sidebar.php` (menu dinamis sesuai role), `navbar.php`, dan `footer.php` yang memuat Bootstrap 5, jQuery, dan DataTables.

* **Task 2.2: Modul Master Barang (`modules/barang/`)**
  * [x] Buat tampilan tabel barang dengan jQuery DataTables.
  * [x] Buat fitur Tambah, Edit (via Bootstrap Modal), dan Hapus barang (dengan validasi CSRF).
  * [x] Buat fitur **Import CSV** menggunakan `fgetcsv()` lengkap dengan validasi MIME type dan ukuran file.

* **Task 2.3: Modul Master Kriteria & Subkriteria (`modules/kriteria/`)**
  * [x] Tampilkan 5 kriteria utama beserta daftar 10 subkriteria dan nilai bobotnya (`0.1`–`1.0`).
  * [x] Sediakan fitur kelola (CRUD) kriteria/subkriteria untuk Admin.

**Definition of Done (DoD) Fase 2:**
* [x] Seluruh operasi CRUD Barang dan Kriteria berjalan lancar tanpa *SQL Injection* atau *XSS*.
* [x] Admin dapat mengimpor puluhan data barang sekaligus melalui file `.csv`.

---

### Fase 3: Pembobotan Barang & Transformasi Data Biner

*Tujuan: Menghubungkan data barang dengan kriteria penilaian dan menyiapkan dataset siap olah untuk C4.5.*

* **Task 3.1: Antarmuka Pembobotan Interaktif (`modules/bobot/index.php` & `assets/js/bobot.js`)**
  * [x] Buat form pemilihan barang, 5 dropdown subkriteria (`K001`–`K005`), dan input/select `Status Aktual` (`Layak` / `Tidak Layak`).
  * [x] Implementasikan jQuery agar saat subkriteria dipilih, input nilai bobot (`0.1`–`1.0`) terisi otomatis secara *real-time*.

* **Task 3.2: Backend Simpan Bobot & Binarisasi (`modules/bobot/proses.php`)**
  * [x] Bungkus proses penyimpanan ke dalam *Database Transaction* (`beginTransaction()`).
  * [x] Simpan nilai desimal ke `nilai_bobot_barang` dan label ke `status_aktual_barang`.
  * [x] Jalankan konversi otomatis ($v \ge 0.5 \rightarrow 1$, $v < 0.5 \rightarrow 0$) dan simpan ke tabel `transformasi_data`.
  * [x] Tampilkan tabel pratinjau hasil transformasi biner di halaman bobot.

**Definition of Done (DoD) Fase 3:**
* [x] Setiap kali Admin menyimpan/mengubah bobot suatu barang, tabel `transformasi_data` otomatis terbarui secara akurat.

---

### Fase 4: Filter Data Latih & Engine Algoritma Decision Tree C4.5

*Tujuan: Membangun inti kecerdasan buatan/klasifikasi sistem menggunakan PHP murni.*

* **Task 4.1: Modul Pilih / Filter Barang (`modules/analisa/pilih_barang.php`)**
  * [x] Tampilkan daftar barang yang sudah memiliki data transformasi dengan fitur checkbox individual dan `#checkAll` (jQuery).
  * [x] Simpan daftar `kode_brg` terpilih ke tabel `filter_pilih_barang`.

* **Task 4.2: Engine Perhitungan C4.5 (`modules/analisa/proses_c45.php`)**
  * [x] Implementasikan fungsi `hitungEntropy()`, `hitungGain()`, `hitungSplitInfo()`, dan `hitungGainRatio()` dengan penanganan kasus pembagian nol (`0`).
  * [x] Bangun algoritma rekursif pembentuk pohon keputusan (menentukan *Root Node*, *Internal Node*, hingga *Leaf Node* berdasarkan *Gain Ratio* tertinggi).
  * [x] Simpan rincian perhitungan setiap node ke tabel `hasil_perhitungan`.

* **Task 4.3: Visualisasi Hasil & Pohon Keputusan (`modules/analisa/hasil.php`)**
  * [x] Tampilkan tabel detail perhitungan Entropy, Gain, Split Info, dan Gain Ratio per node.
  * [x] Render struktur pohon keputusan (`IF ... THEN ...`) dan diagram pohon berbasis CSS/HTML yang mudah dibaca.

**Definition of Done (DoD) Fase 4:**
* [x] Perhitungan C4.5 menghasilkan nilai matematis yang akurat dan konsisten tanpa error `NAN` atau `DivisionByZeroError`.

---

### Fase 5: Evaluasi Confusion Matrix & Transaksi Permintaan Stok

*Tujuan: Mengukur akurasi model klasifikasi dan menghubungkan hasil barang layak ke operasional permintaan gudang.*

* **Task 5.1: Klasifikasi Otomatis & Confusion Matrix (`modules/analisa/proses_c45.php` & `hasil.php`)**
  * [x] Jalankan fungsi prediksi menggunakan *rule* pohon keputusan yang terbentuk untuk mengisi kolom `transformasi_data.status_prediksi`.
  * [x] Hitung komponen **TP, TN, FP, FN** serta metrik **Accuracy, Precision, Recall, dan F1-Score**, lalu tampilkan dalam kartu metrik Bootstrap.

* **Task 5.2: Modul Permintaan Barang oleh User (`modules/permintaan/index.php`)**
  * [x] Tampilkan form pengajuan barang khusus untuk stok yang berstatus prediksi **`Layak`** dan stok `> 0`.
  * [x] Validasi jumlah permintaan tidak melebihi stok tersedia di sisi frontend (jQuery) dan backend (PHP).

* **Task 5.3: Modul Persetujuan Permintaan oleh Admin (`modules/permintaan/proses.php`)**
  * [x] Admin dapat menyetujui (**Terima**) atau menolak (**Tolak**) pengajuan User.
  * [x] Jika diterima, jalankan transaksi database untuk mengubah status permintaan dan memotong `barang.stok` secara atomik.

**Definition of Done (DoD) Fase 5:**
* [x] Confusion Matrix menampilkan persentase akurasi model dengan benar.
* [x] Pengajuan barang oleh User hingga persetujuan Admin berjalan mulus dan stok barang berkurang sesuai jumlah yang disetujui.

---

### Fase 6: Dashboard Analitik, Laporan, & Final QA Audit

*Tujuan: Menyempurnakan tampilan ringkasan eksekutif, fitur cetak laporan, dan memastikan kualitas kode sesuai `AI_RULES.md`.*

* **Task 6.1: Dashboard Utama (`modules/dashboard/index.php`)**
  * [x] Tampilkan kartu statistik ringkas (Total Barang, Barang Layak, Barang Tidak Layak, Permintaan Pending) dan grafik distribusi kelayakan menggunakan Chart.js.

* **Task 6.2: Modul Laporan (`modules/laporan/index.php`)**
  * [x] Sediakan tab/pilihan laporan: Laporan Stok Barang, Laporan Hasil Klasifikasi C4.5, dan Laporan Riwayat Permintaan.
  * [x] Tambahkan stylesheet `@media print` serta tombol Export Excel/PDF via DataTables.

* **Task 6.3: Final Security & Clean Code Audit**
  * [x] Lakukan pengecekan menyeluruh berdasarkan *Self-Review Checklist* di `AI_RULES.md` (Prepared Statements, fungsi `e()`, token CSRF, validasi role, dan kebersihan fungsi).

**Definition of Done (DoD) Fase 6:**
* [x] Seluruh fitur berjalan stabil di PHP 8.1+ tanpa *Notice/Warning*, siap dipresentasikan atau di-deploy ke server lokal/produksi.

---

### Fase 7: UI/UX Polish & Visual Design System (User-Friendly)

*Tujuan: Mengubah aplikasi dari “fungsional Bootstrap default” menjadi antarmuka gudang yang rapi, tenang, mudah dipahami, dan nyaman dipakai sehari-hari — tanpa mengubah logika bisnis Fase 1–6.*

**Arah desain (design direction):**
* Tema **Warehouse Calm Ops** — bukan dark-mode generic, bukan ungu/AI-gradient.
* Palet: slate gelap untuk sidebar (`#0F2744`), permukaan konten soft mist (`#F3F6FA`), aksen teal operasional (`#0D9488`), teks primer `#0F172A`, sukses/bahaya tetap semantik Bootstrap tapi diselaraskan.
* Tipografi: **Plus Jakarta Sans** (UI) + **Source Serif 4** hanya untuk judul brand di login (hierarki jelas, bukan koran padat).
* Satu komposisi per viewport: fokus pada pekerjaan user, kurangi “dashboard noise”.
* Gerakan ringan (2–3): fade-in konten, hover elevate kartu, transisi sidebar — halus, bukan animasi berlebih.
* Kontras tombol/export wajib tinggi (teks putih di solid color).

* **Task 7.1: Design Tokens & Global Visual System (`assets/css/custom.css`)**
  * [x] Definisikan CSS variables lengkap: warna, radius, shadow, spacing, font.
  * [x] Samakan tampilan `card`, `btn`, `badge`, `table`, `form-control`, `alert`, `nav-tabs` agar konsisten di semua modul.
  * [x] Perhalus sticky sidebar + topbar (elevasi, blur ringan topbar, active state menu lebih jelas).

* **Task 7.2: Login Experience (`modules/auth/login.php`)**
  * [x] Redesign login menjadi satu komposisi hero: brand kuat, form bersih, background atmosfer (gradien + pola halus terkait gudang/inventory — bukan flat putih polos).
  * [x] Tambahkan helper teks singkat (akses role) tanpa membocorkan kredensial default di produksi; untuk demo lokal boleh hint aman.
  * [x] Feedback error/sukses lebih ramah (ikon + copy singkat).

* **Task 7.3: App Shell & Navigasi (header/sidebar/navbar/footer)**
  * [x] Sidebar: brand block lebih kuat, grouping menu (Master / Analisa / Operasional), ikon + label rapi, active indicator.
  * [x] Topbar: judul halaman + breadcrumb sederhana + identitas user yang lebih jelas.
  * [x] Mobile: overlay sidebar + backdrop, tombol tutup, tidak “loncat” layout.

* **Task 7.4: Dashboard & Kartu Statistik yang Mudah Dibaca**
  * [x] Kartu metrik dengan ikon semantik, warna soft, angka lebih menonjol, label sekunder singkat.
  * [x] Chart kelayakan dengan legend/label yang jelas + empty state jika belum ada data transformasi.
  * [x] Aksi cepat (CTA) diprioritaskan sesuai role (Admin vs User).

* **Task 7.5: Modul Kerja (Barang, Kriteria, Bobot, Analisa, Permintaan, Laporan)**
  * [x] Seragamkan page header: judul, deskripsi 1 kalimat, kelompok aksi kanan (Tambah / Import / Proses).
  * [x] Tabel: spacing nyaman, status badge kontras, tombol aksi ikon + tooltip/`title`.
  * [x] Form/modal: label jelas, hint stok/bobot, tombol primary vs secondary tegas.
  * [x] Analisa C4.5 & Confusion Matrix: visual hierarchy metrik (kartu besar Accuracy, sekunder Precision/Recall/F1).
  * [x] Laporan: tombol Excel/PDF/Print tetap solid kontras; tab laporan lebih “segmented control”.

* **Task 7.6: Empty States, Feedback, & Micro-UX**
  * [x] Empty state ramah (ilustrasi sederhana CSS/ikon + CTA) saat data kosong.
  * [x] Flash message lebih menonjol tapi tidak mengganggu; auto-dismiss opsional via jQuery.
  * [x] Confirm hapus/terima tetap ada; copy lebih manusiawi (“Yakin terima permintaan dan potong stok?”).
  * [x] Loading hint ringan pada aksi berat (Proses C4.5) agar user tidak mengira aplikasi hang.

* **Task 7.7: Responsive, Accessibility & Visual QA**
  * [x] Uji desktop + tablet + mobile untuk shell, tabel (scroll), form, modal.
  * [x] Pastikan kontras teks/tombol memenuhi keterbacaan (terutama badge & export buttons).
  * [x] Fokus keyboard terlihat di kontrol utama; jangan andalkan warna saja untuk status.

**Definition of Done (DoD) Fase 7:**
* [x] Login dan app shell terasa “satu produk” (bukan template Bootstrap mentah).
* [x] Admin dan User dapat menyelesaikan tugas utama dengan lebih sedikit kebingungan visual.
* [x] Tampilan konsisten di semua modul, nyaman di-scroll (sidebar/topbar sticky), dan tombol penting selalu kontras.
* [x] Tidak merusak keamanan OWASP / alur bisnis Fase 1–6; PHPUnit tetap hijau.