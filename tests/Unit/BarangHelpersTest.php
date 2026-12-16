<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BarangHelpersTest extends TestCase
{
    public function testIsCsvHeaderRowDetectsKnownHeaders(): void
    {
        $this->assertTrue(isCsvHeaderRow(['kode_brg', 'nm_brg', 'satuan', 'stok']));
        $this->assertTrue(isCsvHeaderRow(['Kode Barang', 'Nama', 'Satuan', 'Stok']));
        $this->assertFalse(isCsvHeaderRow(['BRG001', 'Pulpen', 'Pcs', '10']));
    }

    public function testParseCsvBarangRowValid(): void
    {
        $parsed = parseCsvBarangRow(['brg001', '  Pulpen Biru  ', '', '25']);

        $this->assertNotNull($parsed);
        $this->assertSame('BRG001', $parsed['kode_brg']);
        $this->assertSame('Pulpen Biru', $parsed['nm_brg']);
        $this->assertSame('Pcs', $parsed['satuan']);
        $this->assertSame(25, $parsed['stok']);
    }

    public function testParseCsvBarangRowRejectsInvalidKode(): void
    {
        $this->assertNull(parseCsvBarangRow(['BRG 001', 'Pulpen', 'Pcs', '10']));
        $this->assertNull(parseCsvBarangRow(['', 'Pulpen', 'Pcs', '10']));
    }

    public function testParseCsvBarangRowRejectsNonNumericStok(): void
    {
        $this->assertNull(parseCsvBarangRow(['BRG001', 'Pulpen', 'Pcs', '10.5']));
        $this->assertNull(parseCsvBarangRow(['BRG001', 'Pulpen', 'Pcs', '-1']));
        $this->assertNull(parseCsvBarangRow(['BRG001', 'Pulpen', 'Pcs', 'abc']));
    }

    public function testReadBarangInputFromValidPayload(): void
    {
        $result = readBarangInputFrom([
            'kode_brg' => 'brg010',
            'nm_brg'   => 'Map Folio',
            'satuan'   => 'Pcs',
            'stok'     => '40',
        ]);

        $this->assertNull($result['error']);
        $this->assertSame('BRG010', $result['payload']['kode_brg']);
        $this->assertSame(40, $result['payload']['stok']);
    }

    public function testReadBarangInputFromRequiresNama(): void
    {
        $result = readBarangInputFrom([
            'kode_brg' => 'BRG010',
            'nm_brg'   => '',
            'satuan'   => 'Pcs',
            'stok'     => '1',
        ]);

        $this->assertNotNull($result['error']);
        $this->assertSame('Nama barang wajib diisi.', $result['error']);
    }

    public function testValidateCsvUploadRejectsWrongExtension(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'csv');
        self::assertNotFalse($tmp);
        file_put_contents($tmp, "kode_brg,nm_brg,satuan,stok\nBRG001,Test,Pcs,1\n");

        $error = validateCsvUpload([
            'name'     => 'barang.xlsx',
            'type'     => 'text/csv',
            'tmp_name' => $tmp,
            'error'    => UPLOAD_ERR_OK,
            'size'     => filesize($tmp),
        ]);

        @unlink($tmp);

        $this->assertSame('Hanya file ber ekstensi .csv yang diizinkan.', $error);
    }

    public function testValidateCsvUploadAcceptsValidCsv(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'csv');
        self::assertNotFalse($tmp);
        $csvPath = $tmp . '.csv';
        rename($tmp, $csvPath);
        file_put_contents($csvPath, "kode_brg,nm_brg,satuan,stok\nBRG001,Test,Pcs,1\n");

        $error = validateCsvUpload([
            'name'     => 'barang.csv',
            'type'     => 'text/csv',
            'tmp_name' => $csvPath,
            'error'    => UPLOAD_ERR_OK,
            'size'     => filesize($csvPath),
        ]);

        @unlink($csvPath);

        $this->assertNull($error);
    }

    public function testValidateCsvUploadRejectsOversizedFile(): void
    {
        $error = validateCsvUpload([
            'name'     => 'barang.csv',
            'type'     => 'text/csv',
            'tmp_name' => __FILE__,
            'error'    => UPLOAD_ERR_OK,
            'size'     => 3 * 1024 * 1024,
        ]);

        $this->assertSame('Ukuran file maksimal 2MB.', $error);
    }
}
