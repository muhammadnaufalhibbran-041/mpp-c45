<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class PermintaanHelpersTest extends TestCase
{
    public function testReadPermintaanInputFromValid(): void
    {
        $result = readPermintaanInputFrom(
            [
                'kode_brg'    => 'brg001',
                'jumlah'      => '5',
                'keterangan'  => 'Untuk unit layanan',
            ],
            [
                'kode_brg'         => 'BRG001',
                'stok'             => 10,
                'status_prediksi'  => 'Layak',
            ]
        );

        $this->assertNull($result['error']);
        $this->assertSame('BRG001', $result['payload']['kode_brg']);
        $this->assertSame(5, $result['payload']['jumlah']);
    }

    public function testReadPermintaanInputFromRejectsOverStock(): void
    {
        $result = readPermintaanInputFrom(
            ['kode_brg' => 'BRG001', 'jumlah' => '20'],
            ['kode_brg' => 'BRG001', 'stok' => 10, 'status_prediksi' => 'Layak']
        );

        $this->assertSame('Jumlah permintaan tidak boleh melebihi stok tersedia.', $result['error']);
    }

    public function testReadPermintaanInputFromRejectsNonLayak(): void
    {
        $result = readPermintaanInputFrom(
            ['kode_brg' => 'BRG001', 'jumlah' => '1'],
            ['kode_brg' => 'BRG001', 'stok' => 10, 'status_prediksi' => 'Tidak Layak']
        );

        $this->assertSame('Hanya barang berprediksi Layak yang dapat diajukan.', $result['error']);
    }

    public function testGenerateKodePermintaanFormat(): void
    {
        $kode = generateKodePermintaan(2);
        $this->assertMatchesRegularExpression('/^PRM-\d{8}-2-[A-F0-9]{4}$/', $kode);
    }
}
