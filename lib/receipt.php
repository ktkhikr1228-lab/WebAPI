<?php
/**
 * お会計（伝票）。
 *
 * 皿を取るたび・皿投入口に入れるたびに、セッションの 'log' に1行ずつ記録する。
 * お会計を押すと、その記録から伝票を作って 'receipt' に移し、記録は空にする（支店と天気はそのまま）。
 *
 * 値段：
 *   取れた皿   … 皿の色（種類）ごとの値段（PLATE_PRICE）
 *   割れた皿   … 0円。「破損」と HTTP コードを書く
 *   創作寿司   … 合体料は「時価」。名前から決める（同じ名前ならいつも同じ値段）
 *   翻訳・由来・一曲など、ついでに呼んだ API … サービス（0円）。呼んだ記録だけ載せる
 * 応答時間（ms）は値段とは別の欄に出す。キャッシュから返したものは「作り置き」と書く。
 */

require_once __DIR__ . '/plates.php';
require_once __DIR__ . '/lab.php';

const RECEIPT_LOG_MAX = 60;   // セッションが大きくなりすぎないように、記録はこの行数まで

// 皿を取った結果を記録する（$r は plate_fetch() の結果。生データは外してあるもの）
function log_plate(string $id, array $r): void
{
    log_push([
        'type'  => 'plate',
        'id'    => $id,
        'title' => $r['ok'] ? $r['neta']['title'] : null,
        'call'  => call_record(PLATES[$id]['api'], $r),
        'subs'  => $r['calls'] ?? [],   // 翻訳など、ついでに呼んだ API
    ]);
}

// 皿投入口の結果を記録する。単品は皿の行がもうあるので、合体したときだけ
function log_sushi(array $sushi): void
{
    if ($sushi['type'] !== 'sushi') return;
    log_push(['type' => 'sushi', 'name' => $sushi['name'], 'n' => count($sushi['plates']), 'subs' => $sushi['calls']]);
}

function log_push(array $row): void
{
    $_SESSION['log'][] = $row;
    if (count($_SESSION['log']) > RECEIPT_LOG_MAX) array_shift($_SESSION['log']);
}

// HTTP コードの表示。通信できなかった（status=0）ときは失敗の種類を出す
function receipt_code(array $c): string
{
    return $c['status'] ? 'HTTP ' . $c['status'] : t('receipt_nocode_' . $c['error']);
}

// 地下で混ぜた結果を記録する（$m は lab_mix() の結果）
function log_lab(array $m): void
{
    $label = LIQUIDS[$m['a']]['name'] . '＋' . LIQUIDS[$m['b']]['name'] . ($m['ok'] ? ' → ' . $m['title'] : '');
    log_push(['type' => 'lab', 'label' => $label, 'verdict' => $m['ok'] ? $m['verdict'] : 'broken', 'subs' => $m['calls']]);
}

// 時価：名前から 300〜1,990円 を決める（10円単位）。ハッシュなので同じ名前なら同じ値段
function price_jika(string $name): int
{
    return 300 + (crc32($name) % 170) * 10;
}

/**
 * 記録から伝票を作る。セッションに入れて表示するので、表示に要るものだけの配列にする
 */
function receipt_build(array $log, array $shop, array $chain): array
{
    $rows   = [];
    $broken = [];
    $total  = 0;
    $calls  = 0;
    $wait   = 0;   // 実際に通信して待った時間の合計（作り置きは数えない）

    $line = function (array $c, string $label, int $price, string $kind) use (&$rows, &$calls, &$wait) {
        $calls++;
        if (!$c['cached']) $wait += $c['ms'];
        $rows[] = [
            'kind'   => $kind,   // main / sub / broken
            'label'  => $label,
            'api'    => $c['api'],
            'status' => (int)$c['status'],
            'error'  => $c['error'],   // 通信できず status が 0 のときに代わりに出す
            'time'   => $c['cached'] ? null : (int)$c['ms'],   // null＝作り置き
            'price'  => $price,
        ];
    };

    foreach ($log as $row) {
        if ($row['type'] === 'plate') {
            $p = PLATES[$row['id']] ?? null;
            if (!$p) continue;   // 皿の種類を減らす前の記録
            if ($row['call']['ok']) {
                $price = $p['kind'] === 'drink' ? price_jika($row['title']) : PLATE_PRICE[$p['kind']];
                $line($row['call'], $p['name'] . '（' . $row['title'] . '）', $price, 'main');
                $total += $price;
            } else {
                $line($row['call'], $p['name'], 0, 'broken');
                $broken[] = receipt_code($row['call']);
            }
        } elseif ($row['type'] === 'sushi') {
            $price = price_jika($row['name']);
            $rows[] = ['kind' => 'sushi', 'label' => $row['name'], 'n' => $row['n'], 'price' => $price];
            $total += $price;
        } elseif ($row['type'] === 'lab') {
            // 地下で混ぜた記録。お代はいただかない。上がった／保管した を書く
            $rows[] = ['kind' => 'lab', 'label' => $row['label'], 'verdict' => $row['verdict'], 'price' => 0];
        }
        foreach ($row['subs'] ?? [] as $c) {
            $line($c, t('receipt_sub_' . $c['api']), 0, 'sub');
        }
    }

    date_default_timezone_set('Asia/Tokyo');
    return [
        'no'     => sprintf('%04d', random_int(1, 9999)),
        'time'   => date('Y/m/d H:i'),
        'shop'   => shop_name($shop),
        'chain'  => array_map(fn($s) => $s['label'], $chain),
        'rows'   => $rows,
        'broken' => $broken,
        'calls'  => $calls,
        'wait'   => $wait,
        'total'  => $total,
    ];
}
