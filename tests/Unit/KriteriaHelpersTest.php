<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class KriteriaHelpersTest extends TestCase
{
    public function testIsValidKodeKriteria(): void
    {
        $this->assertTrue(isValidKodeKriteria('K001'));
        $this->assertTrue(isValidKodeKriteria('k005'));
        $this->assertFalse(isValidKodeKriteria('K1'));
        $this->assertFalse(isValidKodeKriteria('KK01'));
        $this->assertFalse(isValidKodeKriteria(''));
    }

    public function testReadSubkriteriaInputFromValid(): void
    {
        $result = readSubkriteriaInputFrom([
            'kode_kriteria'    => 'k001',
            'nama_subkriteria' => 'Baik',
            'nilai_bobot'      => '0.7',
        ]);

        $this->assertNull($result['error']);
        $this->assertSame('K001', $result['payload']['kode_kriteria']);
        $this->assertSame('Baik', $result['payload']['nama_subkriteria']);
        $this->assertSame('0.7', $result['payload']['nilai_bobot']);
    }

    public function testReadSubkriteriaInputFromRejectsOutOfRangeBobot(): void
    {
        $tooLow = readSubkriteriaInputFrom([
            'kode_kriteria'    => 'K001',
            'nama_subkriteria' => 'Buruk',
            'nilai_bobot'      => '0.0',
        ]);
        $tooHigh = readSubkriteriaInputFrom([
            'kode_kriteria'    => 'K001',
            'nama_subkriteria' => 'Buruk',
            'nilai_bobot'      => '1.1',
        ]);

        $this->assertSame('Nilai bobot harus antara 0.1 sampai 1.0.', $tooLow['error']);
        $this->assertSame('Nilai bobot harus antara 0.1 sampai 1.0.', $tooHigh['error']);
    }

    public function testReadSubkriteriaInputFromRejectsNonNumericBobot(): void
    {
        $result = readSubkriteriaInputFrom([
            'kode_kriteria'    => 'K001',
            'nama_subkriteria' => 'Standar',
            'nilai_bobot'      => 'abc',
        ]);

        $this->assertSame('Nilai bobot harus numerik.', $result['error']);
    }

    public function testReadSubkriteriaInputFromAcceptsBoundaryValues(): void
    {
        $min = readSubkriteriaInputFrom([
            'kode_kriteria'    => 'K002',
            'nama_subkriteria' => 'Min',
            'nilai_bobot'      => '0.1',
        ]);
        $max = readSubkriteriaInputFrom([
            'kode_kriteria'    => 'K002',
            'nama_subkriteria' => 'Max',
            'nilai_bobot'      => '1.0',
        ]);

        $this->assertNull($min['error']);
        $this->assertNull($max['error']);
        $this->assertSame('0.1', $min['payload']['nilai_bobot']);
        $this->assertSame('1.0', $max['payload']['nilai_bobot']);
    }
}
