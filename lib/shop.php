<?php
/**
 * 入口：郵便番号からお店を決める（3つのAPIの連鎖）
 *   郵便番号 →（HeartRails Geo）住所・緯度経度 →（HeartRails Express）最寄り駅 →（Open-Meteo）その場所の天気
 * どこで失敗しても店は開ける（入口で止まるとデモ全体が止まるため）。
 */

require_once __DIR__ . '/api.php';
require_once __DIR__ . '/texts.php';

// 郵便番号を入れなかった人・見つからなかった人のお店
const DEFAULT_SHOP = [
    'zip' => null, 'pref' => '東京都', 'city' => '千代田区',
    'x' => 139.7671, 'y' => 35.6812,
    'station' => '東京', 'line' => 'JR山手線', 'walk' => 1,
];

/**
 * お店を開く。戻り値: [お店の情報, 連鎖の記録]
 * 連鎖の記録は画面に「〒 → 住所 → 駅」と出すためのもの（各段の成否も入れる）
 */
function shop_open(?string $zipInput): array
{
    $shop  = DEFAULT_SHOP;
    $chain = [];

    // 全角数字やハイフン入りでも受け付ける
    $zip = preg_replace('/\D/', '', mb_convert_kana((string)$zipInput, 'n'));
    if ($zip === '') {
        return [$shop, $chain];
    }
    $chain[] = ['label' => '〒' . substr($zip, 0, 3) . '-' . substr($zip, 3), 'ok' => true];
    if (strlen($zip) !== 7) {
        $chain[] = ['label' => t('shop_zip_invalid'), 'ok' => false];
        return [$shop, $chain];
    }

    // 1) 郵便番号 → 住所・緯度経度
    $geo = api_get("https://geoapi.heartrails.com/api/json?method=searchByPostal&postal=$zip", [
        'ttl'   => 7 * 86400,   // 住所は変わらないので1週間覚える
        'check' => fn($d) => isset($d['response']['location'][0]['x']) ?: 'not_found',  // 200 のまま error を返すので中身で判定
    ]);
    if (!$geo['ok']) {
        $chain[] = ['label' => t('shop_geo_failed'), 'ok' => false];
        return [$shop, $chain];
    }
    $loc = $geo['data']['response']['location'][0];
    $shop = [
        'zip' => $zip, 'pref' => $loc['prefecture'], 'city' => $loc['city'],
        'x' => (float)$loc['x'], 'y' => (float)$loc['y'],
        'station' => null, 'line' => null, 'walk' => null,
    ];
    $chain[] = ['label' => $loc['prefecture'] . $loc['city'], 'ok' => true];

    // 2) 緯度経度 → 最寄り駅
    $exp = api_get("https://express.heartrails.com/api/json?method=getStations&x={$shop['x']}&y={$shop['y']}", [
        'ttl'   => 7 * 86400,
        'check' => fn($d) => isset($d['response']['station'][0]['name']) ?: 'not_found',   // 周りに駅が無いと空配列
    ]);
    if ($exp['ok']) {
        $st = $exp['data']['response']['station'][0];
        $shop['station'] = $st['name'];
        $shop['line']    = $st['line'];
        $shop['walk']    = max(1, (int)ceil(distance_m($st['distance']) / 80));  // 不動産の表記と同じ「80mで徒歩1分」
        $chain[] = ['label' => $st['name'] . '駅', 'ok' => true];
    } else {
        $chain[] = ['label' => t('shop_station_failed'), 'ok' => false];
    }

    return [$shop, $chain];
}

// "210m" / "1.2km" → メートル
function distance_m(string $s): float
{
    $n = (float)$s;
    return str_contains($s, 'km') ? $n * 1000 : $n;
}

// 店名：駅が分かれば「○○駅前店」、無ければ「○○市店」
function shop_name(array $shop): string
{
    return $shop['station'] !== null
        ? t('shop_name_station', ['station' => $shop['station']])
        : t('shop_name_city', ['city' => $shop['city']]);
}

/**
 * その場所の今の天気（表示のたびに呼ぶ。10分キャッシュ）
 * 戻り値: ['ok', 'code', 'temp', 'name', 'group'] 失敗時は ok=false
 */
function shop_weather(array $shop): array
{
    // 緯度経度を小数2桁（約1km）に丸めて、近くのお客さんとキャッシュを共有する
    $lat = round($shop['y'], 2);
    $lon = round($shop['x'], 2);
    $r = api_get("https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon&current=temperature_2m,weather_code,precipitation&timezone=Asia%2FTokyo", [
        'ttl'   => 600,
        'check' => fn($d) => isset($d['current']['weather_code']) ?: 'bad_response',
    ]);
    if (!$r['ok']) {
        return ['ok' => false, 'group' => 'unknown'];
    }
    $c = $r['data']['current'];
    return [
        'ok' => true, 'code' => $c['weather_code'], 'temp' => $c['temperature_2m'], 'rain' => $c['precipitation'],
        'name' => weather_name($c['weather_code']), 'group' => weather_group($c['weather_code']),
    ];
}

// 天気コード（WMO）を日本語に
function weather_name(int $code): string
{
    return match (true) {
        $code === 0  => '快晴',
        $code <= 2   => '晴れ',
        $code === 3  => '曇り',
        $code <= 48  => '霧',
        $code <= 57  => '霧雨',
        $code <= 67  => '雨',
        $code <= 77  => '雪',
        $code <= 82  => 'にわか雨',
        $code <= 86  => 'にわか雪',
        default      => '雷雨',
    };
}

// 天気コード（WMO）をおおまかな種類に
function weather_group(int $code): string
{
    return match (true) {
        $code <= 2  => 'sunny',
        $code === 3 => 'cloudy',
        $code <= 48 => 'fog',
        $code <= 67, ($code >= 80 && $code <= 82) => 'rain',
        $code <= 86 => 'snow',
        default     => 'storm',
    };
}

// 天気ごとのレーン1周の秒数（短いほど速い）
const LANE_LAP_BY_WEATHER = [
    'sunny'   => 48,
    'cloudy'  => 56,
    'fog'     => 64,   // 霧で見えにくいので、ゆっくり
    'rain'    => 30,   // 雨の日はレーンが速い
    'snow'    => 72,   // 雪の日は凍ってゆっくり
    'storm'   => 20,   // 雷雨は暴走
    'unknown' => 48,
];
