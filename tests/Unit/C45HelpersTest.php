<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class C45HelpersTest extends TestCase
{
    public function testHitungEntropyPureAndMixed(): void
    {
        $this->assertSame(0.0, hitungEntropy(5, 0));
        $this->assertSame(0.0, hitungEntropy(0, 4));
        $this->assertSame(0.0, hitungEntropy(0, 0));
        $this->assertEqualsWithDelta(1.0, hitungEntropy(1, 1), 0.0001);
    }

    public function testHitungSplitInfoHandlesEmptyPartition(): void
    {
        $rows = [
            ['k1_biner' => 1, 'status_aktual' => 'Layak'],
            ['k1_biner' => 1, 'status_aktual' => 'Tidak Layak'],
        ];

        $splitInfo = hitungSplitInfo($rows, 'k1_biner');
        $this->assertSame(0.0, $splitInfo);
        $this->assertFalse(is_nan($splitInfo));
        $this->assertTrue(is_finite($splitInfo));
    }

    public function testHitungGainRatioZeroWhenSplitInfoZero(): void
    {
        $rows = [
            ['k1_biner' => 1, 'status_aktual' => 'Layak'],
            ['k1_biner' => 1, 'status_aktual' => 'Tidak Layak'],
        ];
        $entropy = hitungEntropy(1, 1);
        $gainRatio = hitungGainRatio($rows, 'k1_biner', $entropy);

        $this->assertSame(0.0, $gainRatio);
        $this->assertFalse(is_nan($gainRatio));
    }

    public function testHitungGainPrefersInformativeAttribute(): void
    {
        $rows = [
            ['k1_biner' => 1, 'k2_biner' => 0, 'status_aktual' => 'Layak'],
            ['k1_biner' => 1, 'k2_biner' => 1, 'status_aktual' => 'Layak'],
            ['k1_biner' => 0, 'k2_biner' => 0, 'status_aktual' => 'Tidak Layak'],
            ['k1_biner' => 0, 'k2_biner' => 1, 'status_aktual' => 'Tidak Layak'],
        ];

        $entropy = hitungEntropy(2, 2);
        $gainK1 = hitungGain($rows, 'k1_biner', $entropy);
        $gainK2 = hitungGain($rows, 'k2_biner', $entropy);

        $this->assertGreaterThan($gainK2, $gainK1);
        $this->assertEqualsWithDelta(1.0, $gainK1, 0.0001);
    }

    public function testBangunPohonC45CreatesDecisionLeaves(): void
    {
        $rows = [
            ['kode_brg' => 'A', 'k1_biner' => 1, 'k2_biner' => 1, 'k3_biner' => 1, 'k4_biner' => 1, 'k5_biner' => 1, 'status_aktual' => 'Layak'],
            ['kode_brg' => 'B', 'k1_biner' => 1, 'k2_biner' => 0, 'k3_biner' => 1, 'k4_biner' => 0, 'k5_biner' => 1, 'status_aktual' => 'Layak'],
            ['kode_brg' => 'C', 'k1_biner' => 0, 'k2_biner' => 1, 'k3_biner' => 0, 'k4_biner' => 1, 'k5_biner' => 0, 'status_aktual' => 'Tidak Layak'],
            ['kode_brg' => 'D', 'k1_biner' => 0, 'k2_biner' => 0, 'k3_biner' => 0, 'k4_biner' => 0, 'k5_biner' => 0, 'status_aktual' => 'Tidak Layak'],
        ];

        $hasil = [];
        $nodeCounter = 1;
        $tree = bangunPohonC45($rows, array_keys(C45_ATTRIBUTES), 'ROOT', $nodeCounter, $hasil);
        $rules = pohonKeAturan($tree);

        $this->assertNotSame([], $hasil);
        $this->assertContains($tree['type'], ['node', 'leaf']);
        $this->assertNotSame([], $rules);

        foreach ($hasil as $row) {
            $this->assertFalse(is_nan((float) $row['entropy']));
            if ($row['gain_ratio'] !== null) {
                $this->assertFalse(is_nan((float) $row['gain_ratio']));
                $this->assertTrue(is_finite((float) $row['gain_ratio']));
            }
        }
    }

    public function testKelasMayoritas(): void
    {
        $rows = [
            ['status_aktual' => 'Layak'],
            ['status_aktual' => 'Layak'],
            ['status_aktual' => 'Tidak Layak'],
        ];
        $this->assertSame('Layak', kelasMayoritas($rows));
    }
}
