<?php

declare(strict_types=1);

/**
 * Build and import seed data from Docs/tabel_nilai_dan_hasil_barang_c4_5.md
 * Run: php database/build_seed_barang_c45.php
 */

require_once __DIR__ . '/../helpers/bobot_helpers.php';

/** @var list<array{0:string,1:float,2:float,3:float,4:float,5:float,6:string}> */
$dataset = [
    // kode, nama, k1, k2, k3, k4, k5, status_aktual
    ['B001', 'PC All in One HP Eliteone', 0.7, 0.5, 0.9, 0.4, 0.6, 'Layak'],
    ['B002', 'PC All in One HP 22-2001d All in One', 0.8, 0.6, 0.9, 0.5, 0.7, 'Layak'],
    ['B003', 'Mouse & Keyboard Wireless Hp', 0.3, 0.1, 0.6, 0.3, 0.4, 'Tidak Layak'],
    ['B004', 'Printer Epson L120', 0.5, 0.7, 0.9, 0.5, 0.6, 'Layak'],
    ['B005', 'Printer Epson L3110', 1.0, 0.6, 0.8, 0.5, 0.7, 'Layak'],
    ['B006', 'UPS Vertiv', 0.1, 0.5, 0.6, 0.4, 0.6, 'Tidak Layak'],
    ['B007', 'PC All in One Lenovo', 0.6, 0.4, 0.7, 1.0, 0.8, 'Layak'],
    ['B008', 'UPS Vektor Ablerex', 0.3, 0.2, 0.5, 0.4, 0.7, 'Tidak Layak'],
    ['B009', 'Laptop Lenovo ThinkPad', 0.4, 0.5, 0.6, 0.9, 0.7, 'Layak'],
    ['B010', 'Camera Nikon D7000', 0.2, 0.4, 0.6, 0.4, 0.5, 'Tidak Layak'],
    ['B011', 'Kertas A4', 0.5, 0.4, 0.6, 0.3, 0.7, 'Layak'],
    ['B012', 'Kertas F4', 0.5, 0.5, 0.6, 0.4, 0.8, 'Layak'],
    ['B013', 'Baterai', 0.7, 0.5, 0.8, 0.6, 0.9, 'Layak'],
    ['B014', 'Baterai AAA', 0.7, 0.6, 0.8, 0.5, 0.9, 'Layak'],
    ['B015', 'Tinta printer yellow 664', 0.8, 0.7, 0.9, 0.5, 1.0, 'Layak'],
    ['B016', 'Tinta printer magenta 664', 0.8, 0.7, 0.9, 0.6, 1.0, 'Layak'],
    ['B017', 'Isi Staples', 0.6, 0.5, 0.7, 0.6, 0.8, 'Layak'],
    ['B018', 'Klip kertas', 0.6, 0.5, 0.7, 0.4, 0.9, 'Layak'],
    ['B019', 'Pulpen', 0.4, 0.6, 0.3, 0.5, 0.3, 'Tidak Layak'],
    ['B020', 'Cutter', 0.4, 0.5, 0.2, 0.6, 0.1, 'Tidak Layak'],
    ['B021', 'Double tape', 0.7, 0.6, 0.8, 0.5, 0.9, 'Layak'],
    ['B022', 'Lakban kertas krem', 0.3, 0.6, 0.2, 0.5, 0.9, 'Tidak Layak'],
    ['B023', 'Cable ties', 0.4, 0.5, 0.3, 0.4, 0.9, 'Tidak Layak'],
    ['B024', 'Label stiker no 100', 0.7, 0.5, 0.8, 0.4, 0.9, 'Layak'],
    ['B025', 'Label Stiker', 0.6, 0.8, 0.5, 0.9, 0.7, 'Layak'],
    ['B026', 'Kotak P3K', 0.4, 0.7, 0.3, 1.0, 0.7, 'Tidak Layak'],
    ['B027', 'Lakban Coklat', 0.7, 0.1, 0.9, 0.8, 0.3, 'Layak'],
    ['B028', 'Mouse & Keyboard Kabel Lenovo', 0.8, 0.3, 0.4, 0.2, 0.4, 'Layak'],
    ['B029', 'Printer Epson Thermal', 0.6, 0.5, 0.3, 0.5, 0.9, 'Layak'],
    ['B030', 'Perangkat Anjungan', 0.3, 0.9, 0.8, 0.3, 0.6, 'Tidak Layak'],
    ['B031', 'Brother PDS 5000', 0.9, 0.5, 0.1, 0.6, 0.7, 'Layak'],
    ['B032', 'Printer Epson L110', 0.8, 0.5, 0.8, 0.4, 0.4, 'Tidak Layak'],
    ['B033', 'Proyektor', 0.3, 0.3, 0.9, 0.4, 0.5, 'Layak'],
    ['B034', 'Monitor TV Samsung', 0.5, 0.9, 0.7, 0.9, 0.2, 'Tidak Layak'],
    ['B035', 'Isi Cutter', 0.9, 0.3, 0.9, 0.4, 0.8, 'Tidak Layak'],
    ['B036', 'Lem korea', 0.8, 0.6, 0.5, 0.7, 0.6, 'Layak'],
    ['B037', 'Gunting', 0.6, 0.3, 0.4, 0.4, 0.3, 'Tidak Layak'],
    ['B038', 'Daimaru masking', 0.3, 0.6, 0.7, 0.1, 0.9, 'Layak'],
    ['B039', 'Apar', 0.1, 0.4, 0.6, 0.7, 0.7, 'Layak'],
    ['B040', 'Tusuk gigi', 0.9, 0.6, 0.4, 0.4, 0.4, 'Tidak Layak'],
    ['B041', 'Garam', 0.5, 0.1, 0.9, 0.9, 0.1, 'Layak'],
    ['B042', 'Alat kopi', 0.7, 0.8, 0.2, 0.3, 0.3, 'Layak'],
    ['B043', 'Teko', 0.5, 0.1, 0.4, 0.7, 0.9, 'Layak'],
    ['B044', 'Stoples snack', 0.3, 0.4, 0.8, 0.7, 0.5, 'Layak'],
    ['B045', 'Kemoceng', 0.2, 0.5, 0.1, 0.4, 0.6, 'Layak'],
    ['B046', 'Sikat kamar mandi', 0.6, 0.2, 0.8, 0.4, 0.3, 'Tidak Layak'],
    ['B047', 'Sikat kawat', 0.5, 0.6, 0.4, 0.7, 0.8, 'Layak'],
    ['B048', 'Serokan sampah', 0.2, 0.3, 0.6, 0.3, 0.7, 'Layak'],
    ['B049', 'Tempat sampah', 0.7, 0.3, 0.4, 0.1, 0.4, 'Layak'],
    ['B050', 'Sapu', 0.5, 0.7, 0.3, 0.4, 0.6, 'Layak'],
    ['B051', 'Kain Pel', 0.7, 0.8, 0.7, 0.2, 0.6, 'Tidak Layak'],
    ['B052', 'Mesin vakum', 0.4, 0.2, 0.8, 0.7, 0.4, 'Tidak Layak'],
    ['B053', 'kulkas', 0.8, 0.8, 0.5, 0.5, 0.8, 'Layak'],
    ['B054', 'Map', 0.3, 0.7, 0.3, 0.1, 0.6, 'Layak'],
    ['B055', 'Kursi tamu', 0.9, 0.1, 0.5, 0.7, 0.2, 'Tidak Layak'],
    ['B056', 'Kursi pemohon', 0.6, 0.1, 0.7, 0.4, 0.9, 'Layak'],
    ['B057', 'Meja tamu', 0.1, 0.6, 0.2, 0.4, 0.7, 'Layak'],
    ['B058', 'Lakban hitam', 0.7, 0.2, 0.9, 0.5, 0.6, 'Layak'],
    ['B059', 'Penggaris', 0.9, 0.7, 0.4, 0.6, 0.3, 'Layak'],
    ['B060', 'Dispenser', 0.5, 0.4, 0.6, 0.7, 0.8, 'Layak'],
    ['B061', 'Gelas permen', 0.4, 0.9, 0.1, 0.2, 0.9, 'Tidak Layak'],
    ['B062', 'Aqua galon', 0.8, 0.6, 0.6, 0.5, 0.4, 'Layak'],
    ['B063', 'Pengharum ruangan', 0.8, 0.8, 0.4, 0.4, 0.3, 'Layak'],
    ['B064', 'Garpu', 0.2, 0.4, 0.8, 0.6, 0.7, 'Tidak Layak'],
    ['B065', 'sendok', 0.1, 0.6, 0.1, 0.8, 0.6, 'Layak'],
];

$kriteriaMap = ['K001', 'K002', 'K003', 'K004', 'K005'];

$sql = [];
$sql[] = '-- Seed 65 barang + bobot + status aktual + transformasi (Docs/tabel_nilai_dan_hasil_barang_c4_5.md)';
$sql[] = 'SET FOREIGN_KEY_CHECKS = 0;';
$sql[] = 'DELETE FROM permintaan_barang;';
$sql[] = 'DELETE FROM filter_pilih_barang;';
$sql[] = 'DELETE FROM hasil_perhitungan;';
$sql[] = 'DELETE FROM transformasi_data;';
$sql[] = 'DELETE FROM status_aktual_barang;';
$sql[] = 'DELETE FROM nilai_bobot_barang;';
$sql[] = 'DELETE FROM barang;';
$sql[] = 'SET FOREIGN_KEY_CHECKS = 1;';
$sql[] = '';

foreach ($dataset as $row) {
    [$kode, $nama, $k1, $k2, $k3, $k4, $k5, $status] = $row;
    $namaEsc = addslashes($nama);
    $sql[] = "INSERT INTO barang (kode_brg, nm_brg, satuan, stok) VALUES ('{$kode}', '{$namaEsc}', 'Pcs', 50);";
}

$sql[] = '';

foreach ($dataset as $row) {
    [$kode, $nama, $k1, $k2, $k3, $k4, $k5, $status] = $row;
    $bobot = [$k1, $k2, $k3, $k4, $k5];
    foreach ($kriteriaMap as $i => $kodeKriteria) {
        $nilai = number_format($bobot[$i], 1, '.', '');
        $sql[] = "INSERT INTO nilai_bobot_barang (kode_brg, kode_kriteria, bobot_nilai) VALUES ('{$kode}', '{$kodeKriteria}', {$nilai});";
    }
}

$sql[] = '';

foreach ($dataset as $row) {
    [$kode, , , , , , , $status] = $row;
    $sql[] = "INSERT INTO status_aktual_barang (kode_brg, status_aktual) VALUES ('{$kode}', '{$status}');";
}

$sql[] = '';

foreach ($dataset as $row) {
    [$kode, , $k1, $k2, $k3, $k4, $k5, $status] = $row;
    $b1 = toBiner($k1);
    $b2 = toBiner($k2);
    $b3 = toBiner($k3);
    $b4 = toBiner($k4);
    $b5 = toBiner($k5);
    $sql[] = "INSERT INTO transformasi_data (kode_brg, k1_biner, k2_biner, k3_biner, k4_biner, k5_biner, status_aktual, status_prediksi)"
        . " VALUES ('{$kode}', {$b1}, {$b2}, {$b3}, {$b4}, {$b5}, '{$status}', NULL);";
}

$sql[] = '';
$sql[] = '-- Prefill filter data latih with all barang';
foreach ($dataset as $row) {
    $sql[] = "INSERT INTO filter_pilih_barang (kode_brg) VALUES ('{$row[0]}');";
}

$content = implode("\n", $sql) . "\n";
$outFile = __DIR__ . '/seed_barang_c45.sql';
file_put_contents($outFile, $content);

echo 'Wrote ' . $outFile . ' (' . count($dataset) . ' barang)' . PHP_EOL;

// Import if DB available
require_once __DIR__ . '/../config/database.php';
$pdo = db();
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
$pdo->exec('DELETE FROM permintaan_barang');
$pdo->exec('DELETE FROM filter_pilih_barang');
$pdo->exec('DELETE FROM hasil_perhitungan');
$pdo->exec('DELETE FROM transformasi_data');
$pdo->exec('DELETE FROM status_aktual_barang');
$pdo->exec('DELETE FROM nilai_bobot_barang');
$pdo->exec('DELETE FROM barang');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$insBarang = $pdo->prepare(
    'INSERT INTO barang (kode_brg, nm_brg, satuan, stok) VALUES (:kode_brg, :nm_brg, :satuan, :stok)'
);
$insBobot = $pdo->prepare(
    'INSERT INTO nilai_bobot_barang (kode_brg, kode_kriteria, bobot_nilai)
     VALUES (:kode_brg, :kode_kriteria, :bobot_nilai)'
);
$insStatus = $pdo->prepare(
    'INSERT INTO status_aktual_barang (kode_brg, status_aktual)
     VALUES (:kode_brg, :status_aktual)'
);
$insTrans = $pdo->prepare(
    'INSERT INTO transformasi_data
        (kode_brg, k1_biner, k2_biner, k3_biner, k4_biner, k5_biner, status_aktual, status_prediksi)
     VALUES
        (:kode_brg, :k1, :k2, :k3, :k4, :k5, :status_aktual, NULL)'
);
$insFilter = $pdo->prepare('INSERT INTO filter_pilih_barang (kode_brg) VALUES (:kode_brg)');

$pdo->beginTransaction();
try {
    foreach ($dataset as $row) {
        [$kode, $nama, $k1, $k2, $k3, $k4, $k5, $status] = $row;
        $insBarang->execute([
            'kode_brg' => $kode,
            'nm_brg'   => $nama,
            'satuan'   => 'Pcs',
            'stok'     => 50,
        ]);

        $bobot = [
            'K001' => $k1,
            'K002' => $k2,
            'K003' => $k3,
            'K004' => $k4,
            'K005' => $k5,
        ];
        foreach ($bobot as $kodeKriteria => $nilai) {
            $insBobot->execute([
                'kode_brg'      => $kode,
                'kode_kriteria' => $kodeKriteria,
                'bobot_nilai'   => number_format($nilai, 1, '.', ''),
            ]);
        }

        $insStatus->execute([
            'kode_brg'       => $kode,
            'status_aktual'  => $status,
        ]);

        $biner = buildBinerFromBobot($bobot);
        $insTrans->execute([
            'kode_brg'      => $kode,
            'k1'            => $biner['k1_biner'],
            'k2'            => $biner['k2_biner'],
            'k3'            => $biner['k3_biner'],
            'k4'            => $biner['k4_biner'],
            'k5'            => $biner['k5_biner'],
            'status_aktual' => $status,
        ]);

        $insFilter->execute(['kode_brg' => $kode]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Import failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$counts = [
    'barang' => (int) $pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn(),
    'bobot' => (int) $pdo->query('SELECT COUNT(*) FROM nilai_bobot_barang')->fetchColumn(),
    'status' => (int) $pdo->query('SELECT COUNT(*) FROM status_aktual_barang')->fetchColumn(),
    'transformasi' => (int) $pdo->query('SELECT COUNT(*) FROM transformasi_data')->fetchColumn(),
    'filter' => (int) $pdo->query('SELECT COUNT(*) FROM filter_pilih_barang')->fetchColumn(),
    'layak' => (int) $pdo->query("SELECT COUNT(*) FROM status_aktual_barang WHERE status_aktual = 'Layak'")->fetchColumn(),
    'tidak_layak' => (int) $pdo->query("SELECT COUNT(*) FROM status_aktual_barang WHERE status_aktual = 'Tidak Layak'")->fetchColumn(),
];

foreach ($counts as $key => $value) {
    echo $key . ': ' . $value . PHP_EOL;
}

$sample = $pdo->query(
    "SELECT t.kode_brg, b.nm_brg, t.k1_biner, t.k2_biner, t.k3_biner, t.k4_biner, t.k5_biner, t.status_aktual
     FROM transformasi_data t
     INNER JOIN barang b ON b.kode_brg = t.kode_brg
     WHERE t.kode_brg IN ('B001','B003','B015','B065')
     ORDER BY t.kode_brg"
)->fetchAll();

foreach ($sample as $row) {
    echo implode(' | ', [
        $row['kode_brg'],
        $row['nm_brg'],
        $row['k1_biner'],
        $row['k2_biner'],
        $row['k3_biner'],
        $row['k4_biner'],
        $row['k5_biner'],
        $row['status_aktual'],
    ]) . PHP_EOL;
}
