<?php
/**
 * 手順1: 候補APIの生存確認
 * 使い方: C:\xampp\php\php.exe tools\check_apis.php
 * 結果:   samples/<key>.json (レスポンス本文), samples/_result.json (一覧)
 * ピアレビュー前日にもう一度流して、死んだAPIがないか確認する用。
 */

$apis = [
    // key => [皿の種類, 名前, URL]
    'openfoodfacts' => ['赤身', 'Open Food Facts', 'https://world.openfoodfacts.org/api/v2/product/4901777018686.json'],
    'themealdb'     => ['赤身', 'TheMealDB', 'https://www.themealdb.com/api/json/v1/1/random.php'],
    'wikipedia_ja'  => ['軟骨', 'Wikipedia REST (ja)', 'https://ja.wikipedia.org/api/rest_v1/page/random/summary'],
    'opentdb'       => ['軟骨', 'Open Trivia DB', 'https://opentdb.com/api.php?amount=1'],
    'kanjiapi'      => ['軟骨', 'kanjiapi.dev', 'https://kanjiapi.dev/v1/kanji/' . rawurlencode('筋')],
    'openmeteo'     => ['汁物', 'Open-Meteo', 'https://api.open-meteo.com/v1/forecast?latitude=35.68&longitude=139.76&current=temperature_2m,weather_code,precipitation,wind_speed_10m&timezone=Asia%2FTokyo'],
    'pokeapi'       => ['ネタ', 'PokeAPI', 'https://pokeapi.co/api/v2/pokemon/66'],
    'dogceo'        => ['ネタ', 'Dog CEO', 'https://dog.ceo/api/breeds/image/random'],
    'cataas'        => ['ネタ', 'Cataas', 'https://cataas.com/cat?json=true'],
    'adviceslip'    => ['ネタ', 'Advice Slip', 'https://api.adviceslip.com/advice'],
    'chucknorris'   => ['ネタ', 'Chuck Norris', 'https://api.chucknorris.io/jokes/random'],
    'yesno'         => ['ネタ', 'yesno.wtf', 'https://yesno.wtf/api'],
    'zipcloud'      => ['日本', 'zipcloud', 'https://zipcloud.ibsnet.co.jp/api/search?zipcode=1000001'],
    'heartrails_geo'=> ['日本', 'HeartRails Geo', 'https://geoapi.heartrails.com/api/json?method=searchByPostal&postal=1000001'],
    'heartrails_exp'=> ['日本', 'HeartRails Express', 'https://express.heartrails.com/api/json?method=getStations&x=139.7671&y=35.6812'],
    'mymemory'      => ['連鎖', 'MyMemory翻訳', 'https://api.mymemory.translated.net/get?q=' . rawurlencode('protein is justice') . '&langpair=en|ja'],
    'frankfurter'   => ['連鎖', 'Frankfurter (.dev)', 'https://api.frankfurter.dev/v1/latest?base=JPY&symbols=USD,EUR'],
    'frankfurter_old'=> ['連鎖', 'Frankfurter (.app)', 'https://api.frankfurter.app/latest?from=JPY&to=USD,EUR'],
    'itunes'        => ['連鎖', 'iTunes Search', 'https://itunes.apple.com/search?term=' . rawurlencode('筋肉') . '&country=JP&media=music&limit=2'],
    'httpcat'       => ['エラー', 'http.cat', 'https://http.cat/404'],
    // 手順2のエラー処理用: わざと404を出す
    'pokeapi_404'   => ['エラー試験', 'PokeAPI (存在しないID)', 'https://pokeapi.co/api/v2/pokemon/999999'],
];

$dir = dirname(__DIR__) . '/samples';
if (!is_dir($dir)) mkdir($dir, 0777, true);

$results = [];
foreach ($apis as $key => [$kind, $name, $url]) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_USERAGENT      => 'MuscleSushi/0.1 (university class project)',
    ]);
    $body = curl_exec($ch);
    $info = curl_getinfo($ch);
    $err  = curl_error($ch);

    $ctype = (string)($info['content_type'] ?? '');
    $json  = is_string($body) ? json_decode($body, true) : null;
    $isJson = $json !== null;

    if (is_string($body) && $body !== '') {
        $ext = $isJson ? 'json' : (str_contains($ctype, 'image') ? 'jpg' : 'txt');
        $out = $isJson ? json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $body;
        file_put_contents("$dir/$key.$ext", $out);
    }

    $results[$key] = [
        'kind' => $kind, 'name' => $name, 'url' => $url,
        'http' => $info['http_code'], 'ms' => (int)round($info['total_time'] * 1000),
        'type' => $ctype, 'bytes' => is_string($body) ? strlen($body) : 0,
        'json' => $isJson, 'curl_error' => $err,
    ];
    printf("%-6s %-24s %3d %5dms %-5s %s\n", $kind, $name, $info['http_code'],
        $results[$key]['ms'], $isJson ? 'JSON' : '-', $err);
}

file_put_contents("$dir/_result.json", json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
