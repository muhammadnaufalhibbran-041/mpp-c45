<?php

declare(strict_types=1);

/**
 * Pure C4.5 helpers — entropy, gain ratio, recursive tree builder.
 */

const C45_ATTRIBUTES = [
    'k1_biner' => 'K001 (Kualitas Barang)',
    'k2_biner' => 'K002 (Jumlah Permintaan)',
    'k3_biner' => 'K003 (Durabilitas)',
    'k4_biner' => 'K004 (Lead Time)',
    'k5_biner' => 'K005 (Kedaluwarsa)',
];

/**
 * Entropy of a binary class distribution (Layak / Tidak Layak).
 * Returns 0 when empty or pure (avoids log(0)).
 */
function hitungEntropy(int $layak, int $tidakLayak): float
{
    $total = $layak + $tidakLayak;
    if ($total === 0 || $layak === 0 || $tidakLayak === 0) {
        return 0.0;
    }

    $pLayak = $layak / $total;
    $pTidak = $tidakLayak / $total;

    return (-$pLayak * log($pLayak, 2)) - ($pTidak * log($pTidak, 2));
}

/**
 * Count Layak / Tidak Layak in a dataset subset.
 *
 * @param list<array<string, mixed>> $rows
 * @return array{layak: int, tidak_layak: int, total: int}
 */
function hitungKelas(array $rows): array
{
    $layak = 0;
    $tidakLayak = 0;

    foreach ($rows as $row) {
        if ((string) ($row['status_aktual'] ?? '') === 'Layak') {
            $layak++;
        } else {
            $tidakLayak++;
        }
    }

    return [
        'layak'       => $layak,
        'tidak_layak' => $tidakLayak,
        'total'       => $layak + $tidakLayak,
    ];
}

/**
 * Majority class label; ties prefer Layak.
 *
 * @param list<array<string, mixed>> $rows
 */
function kelasMayoritas(array $rows): string
{
    $counts = hitungKelas($rows);
    if ($counts['tidak_layak'] > $counts['layak']) {
        return 'Tidak Layak';
    }

    return 'Layak';
}

/**
 * Information Gain for a binary attribute.
 *
 * @param list<array<string, mixed>> $rows
 */
function hitungGain(array $rows, string $atribut, float $entropyS): float
{
    $total = count($rows);
    if ($total === 0) {
        return 0.0;
    }

    $parts = pisahDataset($rows, $atribut);
    $weighted = 0.0;

    foreach ($parts as $subset) {
        if ($subset === []) {
            continue;
        }
        $counts = hitungKelas($subset);
        $entropySubset = hitungEntropy($counts['layak'], $counts['tidak_layak']);
        $weighted += (count($subset) / $total) * $entropySubset;
    }

    return $entropyS - $weighted;
}

/**
 * Split information for a binary attribute (safe against empty partitions).
 *
 * @param list<array<string, mixed>> $rows
 */
function hitungSplitInfo(array $rows, string $atribut): float
{
    $total = count($rows);
    if ($total === 0) {
        return 0.0;
    }

    $parts = pisahDataset($rows, $atribut);
    $splitInfo = 0.0;

    foreach ($parts as $subset) {
        $size = count($subset);
        if ($size === 0) {
            continue;
        }
        $ratio = $size / $total;
        $splitInfo -= $ratio * log($ratio, 2);
    }

    return $splitInfo;
}

/**
 * Gain Ratio = Gain / SplitInfo (0 when SplitInfo is 0).
 *
 * @param list<array<string, mixed>> $rows
 */
function hitungGainRatio(array $rows, string $atribut, float $entropyS): float
{
    $gain = hitungGain($rows, $atribut, $entropyS);
    $splitInfo = hitungSplitInfo($rows, $atribut);

    if ($splitInfo == 0.0) {
        return 0.0;
    }

    return $gain / $splitInfo;
}

/**
 * Split rows by binary attribute value 0 / 1.
 *
 * @param list<array<string, mixed>> $rows
 * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
 */
function pisahDataset(array $rows, string $atribut): array
{
    $parts = [0 => [], 1 => []];

    foreach ($rows as $row) {
        $value = (int) ($row[$atribut] ?? 0);
        $key = $value === 1 ? 1 : 0;
        $parts[$key][] = $row;
    }

    return $parts;
}

/**
 * Evaluate all remaining attributes and return metrics + best attribute.
 *
 * @param list<array<string, mixed>> $rows
 * @param list<string> $atributTersedia
 * @return array{
 *   entropy: float,
 *   metrics: list<array<string, mixed>>,
 *   best_attribute: ?string,
 *   best_gain_ratio: float
 * }
 */
function evaluasiAtribut(array $rows, array $atributTersedia): array
{
    $counts = hitungKelas($rows);
    $entropyS = hitungEntropy($counts['layak'], $counts['tidak_layak']);
    $metrics = [];
    $bestAttribute = null;
    $bestGainRatio = 0.0;

    foreach ($atributTersedia as $atribut) {
        $parts = pisahDataset($rows, $atribut);
        $gain = hitungGain($rows, $atribut, $entropyS);
        $splitInfo = hitungSplitInfo($rows, $atribut);
        $gainRatio = ($splitInfo == 0.0) ? 0.0 : ($gain / $splitInfo);

        $metrics[] = [
            'atribut'     => $atribut,
            'entropy'     => $entropyS,
            'gain'        => $gain,
            'split_info'  => $splitInfo,
            'gain_ratio'  => $gainRatio,
            'total'       => $counts,
            'parts'       => [
                1 => hitungKelas($parts[1]),
                0 => hitungKelas($parts[0]),
            ],
        ];

        if ($gainRatio > $bestGainRatio) {
            $bestGainRatio = $gainRatio;
            $bestAttribute = $atribut;
        }
    }

    return [
        'entropy'          => $entropyS,
        'metrics'          => $metrics,
        'best_attribute'   => $bestAttribute,
        'best_gain_ratio'  => $bestGainRatio,
    ];
}

/**
 * Recursively build a C4.5 decision tree.
 *
 * @param list<array<string, mixed>> $rows
 * @param list<string> $atributTersedia
 * @param list<array<string, mixed>> $hasilRows accumulated hasil_perhitungan rows
 * @return array<string, mixed>
 */
function bangunPohonC45(
    array $rows,
    array $atributTersedia,
    string $parentCondition,
    int &$nodeCounter,
    array &$hasilRows
): array {
    $nodeId = $nodeCounter++;
    $counts = hitungKelas($rows);
    $entropy = hitungEntropy($counts['layak'], $counts['tidak_layak']);

    if ($entropy == 0.0 || $atributTersedia === [] || $counts['total'] === 0) {
        $decision = kelasMayoritas($rows);
        appendLeafHasil($hasilRows, $nodeId, $parentCondition, $counts, $entropy, $decision);

        return [
            'type'             => 'leaf',
            'node'             => $nodeId,
            'parent_condition' => $parentCondition,
            'decision'         => $decision,
            'layak'            => $counts['layak'],
            'tidak_layak'      => $counts['tidak_layak'],
            'entropy'          => $entropy,
        ];
    }

    $evaluasi = evaluasiAtribut($rows, $atributTersedia);
    appendNodeHasil($hasilRows, $nodeId, $parentCondition, $evaluasi);

    if ($evaluasi['best_attribute'] === null || $evaluasi['best_gain_ratio'] <= 0.0) {
        $decision = kelasMayoritas($rows);
        return [
            'type'             => 'leaf',
            'node'             => $nodeId,
            'parent_condition' => $parentCondition,
            'decision'         => $decision,
            'layak'            => $counts['layak'],
            'tidak_layak'      => $counts['tidak_layak'],
            'entropy'          => $entropy,
            'note'             => 'stopped_gain_ratio',
        ];
    }

    $best = $evaluasi['best_attribute'];
    $remaining = array_values(array_filter(
        $atributTersedia,
        static fn(string $attr): bool => $attr !== $best
    ));
    $parts = pisahDataset($rows, $best);
    $branches = [];

    foreach ([1, 0] as $value) {
        $subset = $parts[$value];
        $condition = $best . ' = ' . $value;

        if ($subset === []) {
            $branches[(string) $value] = [
                'type'             => 'leaf',
                'node'             => $nodeCounter++,
                'parent_condition' => $condition,
                'decision'         => kelasMayoritas($rows),
                'layak'            => 0,
                'tidak_layak'      => 0,
                'entropy'          => 0.0,
                'note'             => 'empty_branch',
            ];
            continue;
        }

        $branches[(string) $value] = bangunPohonC45(
            $subset,
            $remaining,
            $condition,
            $nodeCounter,
            $hasilRows
        );
    }

    return [
        'type'             => 'node',
        'node'             => $nodeId,
        'parent_condition' => $parentCondition,
        'attribute'        => $best,
        'attribute_label'  => C45_ATTRIBUTES[$best] ?? $best,
        'gain_ratio'       => $evaluasi['best_gain_ratio'],
        'entropy'          => $entropy,
        'layak'            => $counts['layak'],
        'tidak_layak'      => $counts['tidak_layak'],
        'branches'         => $branches,
    ];
}

/**
 * @param list<array<string, mixed>> $hasilRows
 * @param array{layak: int, tidak_layak: int, total: int} $counts
 */
function appendLeafHasil(
    array &$hasilRows,
    int $nodeId,
    string $parentCondition,
    array $counts,
    float $entropy,
    string $decision
): void {
    $hasilRows[] = [
        'node'             => $nodeId,
        'parent_condition' => $parentCondition,
        'atribut'          => 'KEPUTUSAN',
        'value'            => $decision,
        'jumlah_kasus'     => $counts['total'],
        'tidak_layak'      => $counts['tidak_layak'],
        'layak'            => $counts['layak'],
        'entropy'          => $entropy,
        'gain'             => null,
        'split_info'       => null,
        'gain_ratio'       => null,
    ];
}

/**
 * @param list<array<string, mixed>> $hasilRows
 * @param array{entropy: float, metrics: list<array<string, mixed>>} $evaluasi
 */
function appendNodeHasil(
    array &$hasilRows,
    int $nodeId,
    string $parentCondition,
    array $evaluasi
): void {
    foreach ($evaluasi['metrics'] as $metric) {
        $atribut = (string) $metric['atribut'];
        $total = $metric['total'];

        $hasilRows[] = [
            'node'             => $nodeId,
            'parent_condition' => $parentCondition,
            'atribut'          => $atribut,
            'value'            => 'Total',
            'jumlah_kasus'     => $total['total'],
            'tidak_layak'      => $total['tidak_layak'],
            'layak'            => $total['layak'],
            'entropy'          => $metric['entropy'],
            'gain'             => $metric['gain'],
            'split_info'       => $metric['split_info'],
            'gain_ratio'       => $metric['gain_ratio'],
        ];

        foreach ([1, 0] as $value) {
            $part = $metric['parts'][$value];
            $label = $value === 1 ? '1' : '0';
            $hasilRows[] = [
                'node'             => $nodeId,
                'parent_condition' => $parentCondition,
                'atribut'          => $atribut,
                'value'            => $label,
                'jumlah_kasus'     => $part['total'],
                'tidak_layak'      => $part['tidak_layak'],
                'layak'            => $part['layak'],
                'entropy'          => hitungEntropy($part['layak'], $part['tidak_layak']),
                'gain'             => null,
                'split_info'       => null,
                'gain_ratio'       => null,
            ];
        }
    }
}

/**
 * Flatten tree into IF ... THEN rule strings.
 *
 * @param array<string, mixed> $tree
 * @return list<string>
 */
function pohonKeAturan(array $tree, string $prefix = 'IF'): array
{
    if (($tree['type'] ?? '') === 'leaf') {
        $decision = (string) ($tree['decision'] ?? 'Layak');
        if ($prefix === 'IF') {
            return ['THEN ' . $decision . ' (semua kasus homogen / leaf root)'];
        }
        return [$prefix . ' THEN ' . $decision];
    }

    $label = (string) ($tree['attribute_label'] ?? $tree['attribute'] ?? 'Atribut');
    $rules = [];
    $branches = $tree['branches'] ?? [];

    foreach ($branches as $value => $child) {
        $clause = $label . ' = ' . $value;
        $nextPrefix = ($prefix === 'IF')
            ? 'IF ' . $clause
            : $prefix . ' AND ' . $clause;
        $rules = array_merge($rules, pohonKeAturan($child, $nextPrefix));
    }

    return $rules;
}

/**
 * Render a decision-tree node as nested HTML list items.
 *
 * @param array<string, mixed> $node
 */
function renderTreeHtml(array $node): void
{
    $type = (string) ($node['type'] ?? 'leaf');

    if ($type === 'leaf') {
        $decision = (string) ($node['decision'] ?? '-');
        $badge = $decision === 'Layak' ? 'success' : 'danger';
        echo '<li><div class="tree-box tree-leaf badge text-bg-' . e($badge) . '">'
            . 'Leaf: ' . e($decision)
            . ' <span class="fw-normal">(L:' . e((string) ($node['layak'] ?? 0))
            . ' / TL:' . e((string) ($node['tidak_layak'] ?? 0)) . ')</span>'
            . '</div></li>';
        return;
    }

    $label = (string) ($node['attribute_label'] ?? $node['attribute'] ?? 'Node');
    $gainRatio = number_format((float) ($node['gain_ratio'] ?? 0), 4);
    echo '<li>';
    echo '<div class="tree-box tree-node">'
        . '<strong>' . e($label) . '</strong>'
        . '<div class="small text-muted">Gain Ratio: ' . e($gainRatio) . '</div>'
        . '</div>';

    $branches = $node['branches'] ?? [];
    if (!is_array($branches) || $branches === []) {
        echo '</li>';
        return;
    }

    echo '<ul>';
    foreach ($branches as $value => $child) {
        echo '<li><div class="tree-branch-label">= ' . e((string) $value) . '</div><ul>';
        if (is_array($child)) {
            renderTreeHtml($child);
        }
        echo '</ul></li>';
    }
    echo '</ul></li>';
}

/**
 * Predict class label for one barang row using the decision tree.
 *
 * @param array<string, mixed> $row
 * @param array<string, mixed> $tree
 */
function prediksiBarang(array $row, array $tree): string
{
    $node = $tree;

    while (($node['type'] ?? '') === 'node') {
        $attribute = (string) ($node['attribute'] ?? '');
        $value = (string) ((int) ($row[$attribute] ?? 0));
        $branches = $node['branches'] ?? [];

        if (!is_array($branches) || !isset($branches[$value]) || !is_array($branches[$value])) {
            return kelasMayoritasFromNode($node);
        }

        $node = $branches[$value];
    }

    $decision = (string) ($node['decision'] ?? 'Layak');
    return in_array($decision, ['Layak', 'Tidak Layak'], true) ? $decision : 'Layak';
}

/**
 * @param array<string, mixed> $node
 */
function kelasMayoritasFromNode(array $node): string
{
    $layak = (int) ($node['layak'] ?? 0);
    $tidakLayak = (int) ($node['tidak_layak'] ?? 0);
    return $tidakLayak > $layak ? 'Tidak Layak' : 'Layak';
}

/**
 * Build confusion matrix and derived metrics (Layak = positive class).
 *
 * @param list<array{status_aktual: string, status_prediksi: string}> $rows
 * @return array{
 *   tp: int, tn: int, fp: int, fn: int,
 *   accuracy: float, precision: float, recall: float, f1_score: float
 * }
 */
function hitungConfusionMatrix(array $rows): array
{
    $tp = 0;
    $tn = 0;
    $fp = 0;
    $fn = 0;

    foreach ($rows as $row) {
        $aktual = (string) ($row['status_aktual'] ?? '');
        $prediksi = (string) ($row['status_prediksi'] ?? '');

        if ($aktual === 'Layak' && $prediksi === 'Layak') {
            $tp++;
        } elseif ($aktual === 'Tidak Layak' && $prediksi === 'Tidak Layak') {
            $tn++;
        } elseif ($aktual === 'Tidak Layak' && $prediksi === 'Layak') {
            $fp++;
        } elseif ($aktual === 'Layak' && $prediksi === 'Tidak Layak') {
            $fn++;
        }
    }

    $total = $tp + $tn + $fp + $fn;
    $accuracy = $total === 0 ? 0.0 : (($tp + $tn) / $total) * 100;
    $precision = ($tp + $fp) === 0 ? 0.0 : ($tp / ($tp + $fp)) * 100;
    $recall = ($tp + $fn) === 0 ? 0.0 : ($tp / ($tp + $fn)) * 100;
    $f1 = ($precision + $recall) == 0.0
        ? 0.0
        : 2 * (($precision * $recall) / ($precision + $recall));

    return [
        'tp'        => $tp,
        'tn'        => $tn,
        'fp'        => $fp,
        'fn'        => $fn,
        'accuracy'  => $accuracy,
        'precision' => $precision,
        'recall'    => $recall,
        'f1_score'  => $f1,
    ];
}
