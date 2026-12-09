<?php
/**
 * 地下実験室の全組み合わせを先に調べて、結果を cache/ に保存する（キャッシュを温める）。
 * ピアレビューの前日か当日の朝に1回動かす。結果の分布（1階に上がる／保管）も出す。
 *
 *   php tools/warm_lab.php
 *
 * PubChem の利用方針（1秒5回・1分400回まで）を守るため、1組ごとに少し待つ。
 * tools/ はブラウザからは開けない（.htaccess）。
 */
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../lib/lab.php';

$n = count(LIQUIDS);
$count = ['up' => 0, 'marked' => 0, 'nodata' => 0, 'unknown' => 0, 'broken' => 0];
$byLiquid = array_fill(0, $n, ['up' => 0, 'all' => 0]);
$rows = [];
for ($a = 0; $a < $n; $a++) {
    for ($b = $a + 1; $b < $n; $b++) {
        $r = lab_mix($a, $b);
        $fresh = array_filter($r['calls'], fn($c) => !$c['cached']);
        $v = $r['ok'] ? $r['verdict'] : 'broken';
        $count[$v]++;
        foreach ([$a, $b] as $i) { $byLiquid[$i]['all']++; if ($v === 'up') $byLiquid[$i]['up']++; }
        $rows[] = sprintf("%-8s %-14s %-12s %s %s", $v, $r['formula'], $r['ok'] ? $r['cid'] : $r['error'], LIQUIDS[$a]['name'] . '+' . LIQUIDS[$b]['name'], $r['ok'] ? $r['title'] . ' ' . implode(',', $r['marks']) : '');
        if ($fresh) usleep(250000 * count($fresh));   // 実際に呼んだ回数ぶん待つ（1秒4回まで）
    }
}
echo implode("\n", $rows), "\n\n";
$total = array_sum($count);
foreach ($count as $k => $v) printf("%-8s %3d (%d%%)\n", $k, $v, round($v * 100 / max(1, $total)));
echo "\n液体ごとの「1階へ」の数:\n";
foreach ($byLiquid as $i => $c) printf("  %-16s %2d / %d\n", LIQUIDS[$i]['name'], $c['up'], $c['all']);
