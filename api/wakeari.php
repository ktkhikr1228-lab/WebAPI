<?php
/**
 * 自作API「訳あり皿」
 *
 * 呼ばれるたびに、わざと失敗を混ぜて返す Web API。
 * 外部APIのエラーは狙って起こせないので、「皿が割れる」演出をレビュアーに確実に見せるために作った。
 * 1階の訳あり皿は、これを外部APIと同じく HTTP 越しに呼ぶ（lib/plates.php の 'wakeari'）。
 *
 * 呼び方:  GET api/wakeari.php
 *          GET api/wakeari.php?force=404   （結果を指定する。試験・仕様書の説明用）
 *              force に使える値: 200, 404, 429, 500, timeout, broken
 *
 * 返すもの（すべて JSON。ただし broken はわざと壊れた中身、timeout は応答が遅れる）:
 *   200: {"status":200,"neta":{"name":"…","note":"…"}}
 *   404: {"status":404,"error":"not_found","message":"…"}
 *   429: {"status":429,"error":"rate_limit","message":"…"}   ＋ Retry-After ヘッダー
 *   500: {"status":500,"error":"server","message":"…"}
 */

// 出る確率（合計100）。成功は少なめにして、数回押せばほぼ確実に割れるようにする
const WAKEARI_ODDS = [
    '200'     => 20,
    '404'     => 25,
    '429'     => 20,
    '500'     => 15,
    'broken'  => 10,
    'timeout' => 10,
];
// 成功したときの「訳あり品」
const WAKEARI_ITEMS = [
    ['name' => '端切れのまぐろ',     'note' => '形は悪いですが、味は同じでございます'],
    ['name' => '少し焦げた玉子',     'note' => '大将が目を離しました'],
    ['name' => 'シャリだけ',         'note' => 'ネタは本日、旅に出ております'],
    ['name' => '去年の新香',         'note' => '漬かりすぎております'],
    ['name' => '返品されたいくら',   'note' => '一度お客様のもとへ伺っております'],
];

$force = $_GET['force'] ?? '';
if (!isset(WAKEARI_ODDS[$force])) {
    // 確率どおりに1つ選ぶ
    $n = random_int(1, 100);
    foreach (WAKEARI_ODDS as $result => $odds) {
        $n -= $odds;
        if ($n <= 0) { $force = (string)$result; break; }
    }
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$send = function (int $status, array $body): never {
    http_response_code($status);
    echo json_encode(['status' => $status] + $body, JSON_UNESCAPED_UNICODE);
    exit;
};

switch ($force) {
    case '200':
        $send(200, ['neta' => WAKEARI_ITEMS[array_rand(WAKEARI_ITEMS)]]);
    case '404':
        $send(404, ['error' => 'not_found', 'message' => '訳あり品は売り切れました']);
    case '429':
        header('Retry-After: 5');
        $send(429, ['error' => 'rate_limit', 'message' => '訳あり品はお一人様5秒に1皿まででございます']);
    case '500':
        $send(500, ['error' => 'server', 'message' => '大将が訳ありの事情で倒れました']);
    case 'broken':
        // 200 なのに JSON として読めない中身（「中身がおかしなお皿」になる）
        http_response_code(200);
        echo '{"status":200,"neta":{"name":"割れ';
        exit;
    case 'timeout':
        // 呼ぶ側のタイムアウト（config.php の API_TIMEOUT＝5秒）より長く待たせる
        sleep(7);
        $send(200, ['neta' => ['name' => '遅すぎた皿', 'note' => 'お客様はもういらっしゃいませんでした']]);
}
