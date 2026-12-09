<?php
/**
 * 皿の定義。1皿 = 1つの Web API。
 * 皿を増やすときは PLATES に1つ足して、plate_fetch() に取り方を1つ足すだけ。
 *
 * plate_fetch() の戻り値は api_get() の結果に次を足したもの:
 *   'neta' => ['title' => 見出し, 'text' => 説明, 'image' => 画像URL|null]
 *   'word' => 皿投入口で合体するときに使う言葉（言葉を出せない皿は null）
 */

require_once __DIR__ . '/api.php';
require_once __DIR__ . '/shop.php';

// kind: 皿の色分け（見た目だけ）
// lang: 'en' なら英語のネタ → MyMemory で日本語にする
// word: 皿投入口の合体で、名前に使う言葉を出せる皿
// sink: 言葉を受け取って検索できる皿（創作寿司の「由来」を調べるのに使う）
const PLATES = [
    'meal'    => ['kind' => 'akami',     'name' => '世界の料理',     'icon' => '🍖', 'api' => 'TheMealDB',     'lang' => 'en', 'word' => true],
    'wiki'    => ['kind' => 'nankotsu',  'name' => '百科事典軟骨',   'icon' => '📖', 'api' => 'Wikipedia',     'word' => true, 'sink' => true],
    'kanji'   => ['kind' => 'nankotsu',  'name' => '漢字の軟骨',     'icon' => '✍️', 'api' => 'kanjiapi.dev',  'word' => true],
    'weather' => ['kind' => 'shirumono', 'name' => '本日の天気汁',   'icon' => '🍲', 'api' => 'Open-Meteo',    'word' => true],
    'poke'    => ['kind' => 'neta',      'name' => 'モンスター軍艦', 'icon' => '👾', 'api' => 'PokeAPI',       'word' => true],
    'music'   => ['kind' => 'neta',      'name' => '流行歌の手巻き', 'icon' => '🎵', 'api' => 'iTunes Search', 'word' => true, 'sink' => true],
    'cat'     => ['kind' => 'neta',      'name' => '猫の手巻き',     'icon' => '🐈', 'api' => 'cataas'],
    'wakeari' => ['kind' => 'wakeari',   'name' => '訳あり皿',       'icon' => '⚠️', 'api' => '訳あり皿API（自作）'],
    // 地下で「1階へ」と判定された液体だけがレーンに混ざる（lane_build には入れない。画面を出すときに差し替える）
    'drink'   => ['kind' => 'drink',     'name' => '創作ドリンク（架空）', 'icon' => '🧪', 'api' => 'PubChem', 'word' => true],
];

// 値段は皿の色（種類）で決まる。本物の回転寿司と同じく、皿のふちの色を見れば値段がわかる
const PLATE_PRICE = [
    'akami'     => 380,
    'nankotsu'  => 240,
    'shirumono' => 180,
    'neta'      => 120,
    'wakeari'   => 50,
    'drink'     => 0,     // ドリンクは時価（lib/receipt.php の price_jika）
];

// $shop: 支店（汁物の天気は支店の場所で取る）
function plate_fetch(string $id, array $opt = [], array $shop = DEFAULT_SHOP): array
{
    // word を省略すると見出しをそのまま言葉にする。言葉を出せない皿は PLATES に 'word' がないので使われない
    $neta = fn(array $r, string $title, string $text = '', ?string $image = null, ?string $word = null)
        => $r + ['neta' => ['title' => $title, 'text' => $text, 'image' => $image], 'word' => $word ?? $title];

    switch ($id) {
        case 'meal': // TheMealDB: ランダムなのでキャッシュしない
            $r = api_get('https://www.themealdb.com/api/json/v1/1/random.php', $opt + [
                'check' => fn($d) => isset($d['meals'][0]['strMeal']) ?: 'bad_response',
            ]);
            if (!$r['ok']) return $r;
            $m = $r['data']['meals'][0];
            return $neta($r, $m['strMeal'], "{$m['strArea']} / {$m['strCategory']}", $m['strMealThumb']);

        case 'wiki': // Wikipedia日本語版: ランダム記事
            $r = api_get('https://ja.wikipedia.org/api/rest_v1/page/random/summary', $opt + [
                'check' => fn($d) => isset($d['title']) ?: 'bad_response',
            ]);
            if (!$r['ok']) return $r;
            return $neta($r, $r['data']['title'], mb_strimwidth($r['data']['extract'] ?? '', 0, 200, '…'),
                $r['data']['thumbnail']['source'] ?? null);

        case 'kanji': // kanjiapi.dev: 寿司屋にありそうな漢字から1つ
            $chars = ['鮨', '鮪', '鯛', '鮭', '海', '酢', '米', '茶', '皿', '板', '窓', '口'];
            $c = $chars[array_rand($chars)];
            $r = api_get('https://kanjiapi.dev/v1/kanji/' . rawurlencode($c), $opt + [
                'ttl' => 86400, 'check' => fn($d) => isset($d['kanji']) ?: 'bad_response',
            ]);
            if (!$r['ok']) return $r;
            $d = $r['data'];
            return $neta($r, "「{$d['kanji']}」", "{$d['stroke_count']}画 ／ 意味: " . implode(', ', array_slice($d['meanings'], 0, 4)),
                null, $d['kanji']);

        case 'weather': // Open-Meteo: 支店の場所の今の天気（shop_weather と同じURLなのでキャッシュを共有する）
            $lat = round($shop['y'], 2);
            $lon = round($shop['x'], 2);
            $r = api_get("https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon&current=temperature_2m,weather_code,precipitation&timezone=Asia%2FTokyo",
                $opt + ['ttl' => 600, 'check' => fn($d) => isset($d['current']['weather_code']) ?: 'bad_response']);
            if (!$r['ok']) return $r;
            $c = $r['data']['current'];
            return $neta($r, $shop['city'] . 'は' . weather_name($c['weather_code']), "気温 {$c['temperature_2m']}℃ ／ 降水量 {$c['precipitation']}mm",
                null, weather_name($c['weather_code']));

        case 'poke': // PokeAPI: species は日本語名が取れて、pokemon本体（750KB）より軽い
            $no = random_int(1, 1025);
            $r = api_get("https://pokeapi.co/api/v2/pokemon-species/$no", $opt + [
                'ttl' => 86400, 'check' => fn($d) => isset($d['names']) ?: 'bad_response',
            ]);
            if (!$r['ok']) return $r;
            $name = $r['data']['name'];
            foreach ($r['data']['names'] as $n) {
                if ($n['language']['name'] === 'ja') $name = $n['name'];
            }
            return $neta($r, $name, "No.$no", "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/$no.png");

        case 'music': // iTunes Search: 単品では、お店にちなんだ言葉で曲を探す
            $terms = ['寿司', '回転', '大将', 'わさび', 'まぐろ', 'お茶', '窓口', '地下'];
            return plate_receive('music', $terms[array_rand($terms)], $opt, true);

        case 'cat': // cataas: 猫の写真。言葉は出せない（皿投入口では見た目だけに使う）
            $r = api_get('https://cataas.com/cat?json=true', $opt + [
                'check' => fn($d) => isset($d['url']) ?: 'bad_response',
            ]);
            if (!$r['ok']) return $r;
            return $neta($r, '猫', implode(', ', $r['data']['tags'] ?? []), $r['data']['url']);

        case 'wakeari': // 自作API（api/wakeari.php）。外部APIと同じく HTTP 越しに呼ぶので、失敗も本物の HTTP コードになる
            $r = api_get(self_base_url() . '/api/wakeari.php', $opt + [
                'check' => fn($d) => isset($d['neta']['name']) ?: 'bad_response',
            ]);
            if (!$r['ok']) return $r;
            return $neta($r, $r['data']['neta']['name'], $r['data']['neta']['note']);
    }
    return ['ok' => false, 'error' => 'client', 'status' => 0];
}

/**
 * 受け皿（sink）：渡された言葉で検索する。曲の皿の単品と、創作寿司の「由来」で使う。
 * 見つからなければ api_get() の結果がそのまま not_found（ネタ切れ）になる。
 * $pick: true なら結果から1曲をランダムに選ぶ（単品用）。false なら一番上（同じ言葉なら同じ結果）
 */
function plate_receive(string $id, string $word, array $opt = [], bool $pick = false): array
{
    $neta = fn(array $r, string $title, string $text, ?string $image, string $word)
        => $r + ['neta' => ['title' => $title, 'text' => $text, 'image' => $image], 'word' => $word];

    switch ($id) {
        case 'wiki': // Wikipedia日本語版: 検索で一番近い記事を探す（題名ぴったりの記事はめったにないため）
            // 検索結果に説明・抜粋・画像まで入っているので、要約APIは呼ばない（Wikipedia は回数制限が厳しいので1回で済ませる）
            $r = api_get('https://ja.wikipedia.org/w/rest.php/v1/search/page?limit=1&q=' . rawurlencode($word), $opt + [
                'ttl' => 86400, 'check' => fn($d) => !empty($d['pages'][0]['title']) ?: 'not_found',
            ]);
            if (!$r['ok']) return $r;
            $p = $r['data']['pages'][0];
            $text = trim(($p['description'] ?? '') . ' ' . html_entity_decode(strip_tags($p['excerpt'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $img = isset($p['thumbnail']['url']) ? 'https:' . $p['thumbnail']['url'] : null;
            return $neta($r, $p['title'], mb_strimwidth($text, 0, 200, '…'), $img, $p['title']);

        case 'music': // iTunes Search: 日本のストアで曲を探す。0件なら「ネタ切れ」。次に渡す言葉は歌手名
            $r = api_get('https://itunes.apple.com/search?country=JP&media=music&entity=song&limit=10&term=' . rawurlencode($word), $opt + [
                'ttl' => 86400, 'check' => fn($d) => !empty($d['results']) ?: 'not_found',
            ]);
            if (!$r['ok']) return $r;
            $list = $r['data']['results'];
            $s = $pick ? $list[array_rand($list)] : $list[0];
            return $neta($r, $s['trackName'] ?? '名無しの曲', ($s['artistName'] ?? '?') . ' ／ ' . ($s['collectionName'] ?? ''),
                $s['artworkUrl100'] ?? null, $s['artistName'] ?? '');
    }
    return ['ok' => false, 'error' => 'client', 'status' => 0];
}

// レーンの並びを作る。全種類が均等に出るように、混ぜた一覧をつなげて LANE_PLATES 枚に切る
function lane_build(): array
{
    $ids = array_values(array_diff(array_keys(PLATES), ['drink']));   // ドリンクは地下から上がったときだけ
    $lane = [];
    while (count($lane) < LANE_PLATES) {
        shuffle($ids);
        $lane = array_merge($lane, $ids);
    }
    return array_slice($lane, 0, LANE_PLATES);
}

/**
 * 英語のネタの見出しを MyMemory で日本語にする（2つ目のAPIを重ねる）。
 * 失敗しても皿は割らない（本体のネタは取れているので）。英語のまま出して、失敗の種類だけ残す。
 */
function plate_translate(array $r): array
{
    $original = $r['neta']['title'];
    $t = api_get('https://api.mymemory.translated.net/get?q=' . rawurlencode($original) . '&langpair=en|ja', [
        'ttl'     => 86400,   // 同じ文は1日覚える（MyMemory は1日に訳せる文字数に上限がある）
        'timeout' => 6,       // MyMemory は4秒台のことがあるので少し長め
        'check'   => fn($d) => match ((int)($d['responseStatus'] ?? 0)) {
            200 => isset($d['responseData']['translatedText']) ?: 'bad_response',
            429 => 'rate_limit',
            default => 'bad_response',
        },
    ]);
    $r['calls'][] = call_record('MyMemory', $t);   // 伝票に「翻訳」として載せる
    if ($t['ok']) {
        $r['neta']['title']    = html_entity_decode($t['data']['responseData']['translatedText'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $r['neta']['original'] = $original;
        // 合体で使う言葉も日本語にする（見出しをそのまま言葉にしている皿のとき）
        if (($r['word'] ?? null) === $original) $r['word'] = $r['neta']['title'];
    } else {
        $r['neta']['translate_error'] = $t['error'];
    }
    return $r;
}

// 呼んだ API の結果を、画面と伝票に出す形にする（生データは入れない。セッションに残すため）
function call_record(string $api, array $r): array
{
    return ['api' => $api, 'ok' => $r['ok'], 'status' => $r['status'], 'ms' => $r['ms'], 'cached' => $r['cached'] ?? false, 'error' => $r['error']];
}

// 割れた皿に出す http.cat の番号（通信できず status=0 のときは近い番号で代用）
function break_cat_code(array $r): int
{
    return match ($r['error']) {
        'timeout'      => 408,
        'network'      => 503,
        'not_found'    => 404,
        'rate_limit'   => 429,
        'bad_response' => 418,
        default        => $r['status'] >= 400 ? $r['status'] : 500,
    };
}
