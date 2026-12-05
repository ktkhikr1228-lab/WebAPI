<?php
/**
 * 手元の皿と皿投入口（全部合体）。
 *
 * 手元の皿：レーンから取れた皿を最大 HAND_MAX 枚まで積んでおく（セッションの 'hand'）。
 * 皿投入口：手元の皿を全部入れる。
 *   1枚 → 合体しない（単品）
 *   2枚以上 → 全部合体して「創作寿司」が1貫できる
 *     名前：入れた皿の言葉を「AとBのC握り」の型でつなぐ（最後の言葉が主役）
 *     由来：主役の言葉で Wikipedia を検索した説明文の1文
 *     一曲：主役の言葉で iTunes を検索した曲（「この一貫に合う一曲」）
 *     見た目：1枚目の皿の画像をシャリに乗せる（画像どうしは重ねない。形と比率が揃わず崩れるため）
 */

require_once __DIR__ . '/plates.php';

const HAND_MAX  = 5;   // 手元に積める皿の数
const WORD_MAX  = 16;  // 名前に使う言葉1つの長さ（長い記事名で木札があふれないように）

/**
 * 取れた皿を手元に積む形にする。セッションに入れるので、表示に要るものだけ残す
 */
function hand_item(string $id, array $r): array
{
    return [
        'id'    => $id,
        // 言葉を出せない皿（猫・訳あり）は null。名前には入らず、見た目だけに使う
        'word'  => !empty(PLATES[$id]['word']) ? ($r['word'] ?? null) : null,
        'title' => $r['neta']['title'],
        'image' => $r['neta']['image'],
    ];
}

/**
 * 皿投入口：手元の皿を全部入れた結果を返す
 */
function sushi_make(array $hand): array
{
    // 1枚だけなら合体しない
    if (count($hand) === 1) {
        return ['type' => 'single', 'plate' => $hand[0]];
    }

    // 名前に使う言葉（言葉を出せない皿は飛ばす）
    $words = [];
    foreach ($hand as $p) {
        if ($p['word'] !== null && $p['word'] !== '') {
            $words[] = mb_strimwidth(trim($p['word']), 0, WORD_MAX * 2, '…');
        }
    }

    $sushi = [
        'type'   => 'sushi',
        'name'   => sushi_name($words),
        'plates' => array_map(fn($p) => ['id' => $p['id'], 'word' => $p['word']], $hand),
        'image'  => sushi_image($hand),
        'origin' => null,   // 由来（Wikipedia）
        'song'   => null,   // 一曲（iTunes）
        'calls'  => [],     // 呼んだ API と結果（伝票と画面の小さな表示に使う）
    ];

    // 主役の言葉がなければ（猫と訳あり皿だけ）、由来も曲も調べられない
    $main = end($words);
    if ($main === false) return $sushi;

    // 由来：主役の言葉で Wikipedia を検索し、説明文の最初の1文だけ使う
    $w = plate_receive('wiki', $main);
    $sushi['calls'][] = sushi_call('Wikipedia', $w);
    if ($w['ok']) {
        $sushi['origin'] = ['title' => $w['neta']['title'], 'text' => first_sentence($w['neta']['text'])];
    }

    // 一曲：同じ言葉で iTunes を検索する
    $m = plate_receive('music', $main);
    $sushi['calls'][] = sushi_call('iTunes', $m);
    if ($m['ok']) {
        $sushi['song'] = ['title' => $m['neta']['title'], 'artist' => $m['word'], 'image' => $m['neta']['image']];
    }

    return $sushi;
}

/**
 * 名前：「AとBのC握り」。最後の言葉が主役、それより前は「と」でつなぐ
 *   0語 → 「名もなき握り」（猫や訳あり皿だけを入れたとき）
 *   1語 → 「C握り」
 */
function sushi_name(array $words): string
{
    $n = count($words);
    if ($n === 0) return t('sushi_nameless');
    $main = array_pop($words);
    if ($n === 1) return $main . '握り';
    return implode('と', $words) . 'の' . $main . '握り';
}

// 見た目：1枚目の皿の画像。1枚目が画像のない皿（漢字・天気など）なら、画像のある最初の皿
function sushi_image(array $hand): ?string
{
    foreach ($hand as $p) {
        if ($p['image']) return $p['image'];
    }
    return null;
}

// 呼んだ API の結果を、画面と伝票に出す形にする
function sushi_call(string $api, array $r): array
{
    return ['api' => $api, 'ok' => $r['ok'], 'status' => $r['status'], 'ms' => $r['ms'], 'cached' => $r['cached'] ?? false, 'error' => $r['error']];
}

// 説明文の最初の1文（「。」まで）。由来は短いほうがもっともらしい
function first_sentence(string $text): string
{
    $pos = mb_strpos($text, '。');
    return $pos === false ? $text : mb_substr($text, 0, $pos + 1);
}
