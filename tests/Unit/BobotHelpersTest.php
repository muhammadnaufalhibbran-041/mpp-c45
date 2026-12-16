<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BobotHelpersTest extends TestCase
{
    public function testToBinerUsesHalfThreshold(): void
    {
        $this->assertSame(0, toBiner(0.1));
        $this->assertSame(0, toBiner(0.4));
        $this->assertSame(1, toBiner(0.5));
        $this->assertSame(1, toBiner(0.8));
        $this->assertSame(1, toBiner(1.0));
    }

    public function testBuildBinerFromBobot(): void
    {
        $biner = buildBinerFromBobot([
            'K001' => 0.7,
            'K002' => 0.3,
            'K003' => 0.5,
            'K004' => 0.2,
            'K005' => 0.9,
        ]);

        $this->assertSame([
            'k1_biner' => 1,
            'k2_biner' => 0,
            'k3_biner' => 1,
            'k4_biner' => 0,
            'k5_biner' => 1,
        ], $biner);
    }

    public function testReadBobotInputFromValidPayload(): void
    {
        $map = $this->sampleSubMap();
        $result = readBobotInputFrom(
            [
                'kode_brg'      => 'brg001',
                'status_aktual' => 'Layak',
                'sub_k001'      => 'Baik',
                'sub_k002'      => 'Sedang',
                'sub_k003'      => '1–2 Tahun',
                'sub_k004'      => '2–3 Hari',
                'sub_k005'      => '3–6 Bulan',
            ],
            ['BRG001', 'BRG002'],
            $map
        );

        $this->assertNull($result['error']);
        $this->assertSame('BRG001', $result['payload']['kode_brg']);
        $this->assertSame('Layak', $result['payload']['status_aktual']);
        $this->assertSame(0.7, $result['payload']['bobot']['K001']);
        $this->assertSame(0.5, $result['payload']['bobot']['K002']);
    }

    public function testReadBobotInputFromRejectsUnknownBarang(): void
    {
        $result = readBobotInputFrom(
            [
                'kode_brg'      => 'BRG999',
                'status_aktual' => 'Layak',
                'sub_k001'      => 'Baik',
                'sub_k002'      => 'Sedang',
                'sub_k003'      => '1–2 Tahun',
                'sub_k004'      => '2–3 Hari',
                'sub_k005'      => '3–6 Bulan',
            ],
            ['BRG001'],
            $this->sampleSubMap()
        );

        $this->assertSame('Barang yang dipilih tidak valid.', $result['error']);
    }

    public function testReadBobotInputFromRejectsInvalidStatus(): void
    {
        $result = readBobotInputFrom(
            [
                'kode_brg'      => 'BRG001',
                'status_aktual' => 'Pending',
                'sub_k001'      => 'Baik',
                'sub_k002'      => 'Sedang',
                'sub_k003'      => '1–2 Tahun',
                'sub_k004'      => '2–3 Hari',
                'sub_k005'      => '3–6 Bulan',
            ],
            ['BRG001'],
            $this->sampleSubMap()
        );

        $this->assertSame('Status aktual wajib Layak atau Tidak Layak.', $result['error']);
    }

    public function testReadBobotInputFromRejectsMissingSubkriteria(): void
    {
        $result = readBobotInputFrom(
            [
                'kode_brg'      => 'BRG001',
                'status_aktual' => 'Tidak Layak',
                'sub_k001'      => 'Baik',
                'sub_k002'      => '',
                'sub_k003'      => '1–2 Tahun',
                'sub_k004'      => '2–3 Hari',
                'sub_k005'      => '3–6 Bulan',
            ],
            ['BRG001'],
            $this->sampleSubMap()
        );

        $this->assertSame('Subkriteria K002 wajib dipilih dari daftar resmi.', $result['error']);
    }

    /**
     * @return array<string, array<string, float>>
     */
    private function sampleSubMap(): array
    {
        return [
            'K001' => ['Baik' => 0.7, 'Buruk' => 0.2],
            'K002' => ['Sedang' => 0.5, 'Tinggi' => 0.7],
            'K003' => ['1–2 Tahun' => 0.5, '3–5 Tahun' => 0.7],
            'K004' => ['2–3 Hari' => 0.8, '> 30 Hari' => 0.1],
            'K005' => ['3–6 Bulan' => 0.6, '< 1 Minggu' => 0.1],
        ];
    }
}
