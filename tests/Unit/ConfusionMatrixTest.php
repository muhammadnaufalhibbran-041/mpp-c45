<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ConfusionMatrixTest extends TestCase
{
    public function testPrediksiBarangFollowsTreeBranches(): void
    {
        $tree = [
            'type'      => 'node',
            'attribute' => 'k1_biner',
            'layak'     => 2,
            'tidak_layak' => 2,
            'branches'  => [
                '1' => ['type' => 'leaf', 'decision' => 'Layak', 'layak' => 2, 'tidak_layak' => 0],
                '0' => ['type' => 'leaf', 'decision' => 'Tidak Layak', 'layak' => 0, 'tidak_layak' => 2],
            ],
        ];

        $this->assertSame('Layak', prediksiBarang(['k1_biner' => 1], $tree));
        $this->assertSame('Tidak Layak', prediksiBarang(['k1_biner' => 0], $tree));
    }

    public function testHitungConfusionMatrixMetrics(): void
    {
        $rows = [
            ['status_aktual' => 'Layak', 'status_prediksi' => 'Layak'],       // TP
            ['status_aktual' => 'Layak', 'status_prediksi' => 'Layak'],       // TP
            ['status_aktual' => 'Tidak Layak', 'status_prediksi' => 'Tidak Layak'], // TN
            ['status_aktual' => 'Tidak Layak', 'status_prediksi' => 'Layak'], // FP
            ['status_aktual' => 'Layak', 'status_prediksi' => 'Tidak Layak'], // FN
        ];

        $metrics = hitungConfusionMatrix($rows);

        $this->assertSame(2, $metrics['tp']);
        $this->assertSame(1, $metrics['tn']);
        $this->assertSame(1, $metrics['fp']);
        $this->assertSame(1, $metrics['fn']);
        $this->assertEqualsWithDelta(60.0, $metrics['accuracy'], 0.0001);
        $this->assertEqualsWithDelta(66.6667, $metrics['precision'], 0.01);
        $this->assertEqualsWithDelta(66.6667, $metrics['recall'], 0.01);
        $this->assertEqualsWithDelta(66.6667, $metrics['f1_score'], 0.01);
    }

    public function testHitungConfusionMatrixHandlesEmpty(): void
    {
        $metrics = hitungConfusionMatrix([]);
        $this->assertSame(0.0, $metrics['accuracy']);
        $this->assertSame(0.0, $metrics['precision']);
        $this->assertSame(0.0, $metrics['recall']);
        $this->assertSame(0.0, $metrics['f1_score']);
    }
}
