<?php
/**
 * 画面の文言はすべてここに集める。画面側は t('キー') で取り出す。
 * 文言を1か所に集めておくと、言い回しの調整や仕様書への転記がここだけで済む。
 * 店の文言は丁寧で真面目なまま（真顔の演出）。おかしいのは起きることだけ。
 */

const TEXTS = [
    'shop_name'     => '寿司処 エンドポイント',
    'shop_sub'      => 'いらっしゃいませ。お好きなお皿をお取りください',
    'thanks'        => 'お皿をお取りいただきありがとうございます',
    'counter_title' => 'お客様のカウンター',
    'counter_empty' => 'まだ何も召し上がっていません。レーンからお皿をお取りください',
    'eaten_count'   => '召し上がったお皿：{n}枚',
    'lane_hint'     => 'お皿は時計回りに流れております',
    'translated_from' => '原文：',

    // 手元の皿と皿投入口
    'hand_title'        => 'お手元のお皿 {n}／{max}',
    'hand_full'         => 'お手元のお皿がいっぱいでございます。先に皿投入口へお入れください',
    'slot_empty'        => '皿投入口',
    'slot_single'       => '皿投入口へ入れる（単品）',
    'slot_merge'        => '皿投入口へ入れる（合体）',
    'single_title'      => '1枚のため、合体はいたしませんでした',
    'single_text'       => '単品としてお出しいたします。2枚以上お入れいただくと、創作寿司をお作りいたします',
    'sushi_title'       => '{n}枚のお皿から、創作寿司をお作りいたしました',
    'sushi_nameless'    => '名もなき握り',
    'sushi_origin'      => '由来',
    'sushi_origin_none' => '由来は定かではございません',
    'sushi_song'        => 'この一貫に合う一曲',
    'sushi_song_none'   => '合う曲が見つかりませんでした',

    // お会計（伝票）
    'checkout'          => 'お会計',
    'receipt_title'     => 'お会計伝票',
    'receipt_no'        => '伝票番号 {no}',
    'receipt_chain'     => 'ご来店経路',
    'receipt_sushi'     => '創作寿司（{n}枚合体）',
    'receipt_jika'      => '時価',
    'receipt_service'   => 'サービス',
    'receipt_broken'    => '破損',
    'receipt_cached'    => '作り置き',
    'receipt_sub_MyMemory'  => '└ 翻訳',
    'receipt_sub_Wikipedia' => '└ 由来調べ',
    'receipt_sub_iTunes'    => '└ 一曲選び',
    'receipt_nocode_timeout' => '応答なし',
    'receipt_nocode_network' => '通信不可',
    'receipt_broken_sum'=> '破損したお皿 {n}枚（{codes}）',
    'receipt_calls'     => 'お呼びしたAPI {n}回 ／ お待たせした時間 {ms}ms',
    'receipt_total'     => '合計',
    'receipt_thanks'    => '毎度ありがとうございます。またのお越しをお待ちしております',
    'receipt_back'      => '1階へ戻る',

    // 皿の種類（色分けのためだけ）
    'kind_akami'     => '赤身',
    'kind_nankotsu'  => '軟骨',
    'kind_shirumono' => '汁物',
    'kind_neta'      => 'ネタ皿',
    'kind_wakeari'   => '訳あり',

    // 皿が割れたとき（api_get() の error の種類ごと）
    'break_title'        => 'お皿が割れました',
    'break_not_found'    => 'ネタ切れでございます',
    'break_rate_limit'   => 'お一人様、この皿は5秒に1枚までとなっております',
    'break_server'       => '大将が倒れました',
    'break_timeout'      => 'お皿が回ってまいりません',
    'break_network'      => 'お店に電話がつながりません',
    'break_bad_response' => '中身がおかしなお皿でございました',
    'break_client'       => 'そのご注文は承れません',

    // 入口・お店
    'entrance_title'      => '支店のご案内',
    'entrance_lead'       => 'お近くの郵便番号をお教えください。最寄りの支店をご案内いたします',
    'entrance_zip'        => '郵便番号',
    'entrance_enter'      => 'のれんをくぐる',
    'entrance_back'       => '支店を変えずに戻る',
    'entrance_privacy'    => '郵便番号はお店を決めるためだけに外部のAPI（HeartRails Geo）へ送信し、保存はいたしません',
    'shop_name_station'   => '{station}駅前店',
    'shop_name_city'      => '{city}店',
    'shop_access'         => '{line} {station}駅より徒歩{walk}分',
    'shop_zip_invalid'    => '郵便番号は7桁でお願いいたします',
    'shop_geo_failed'     => 'その郵便番号の支店は見つかりませんでした',
    'shop_station_failed' => '近くに駅がございませんでした',
    'shop_fallback'       => 'ご案内できる支店がなかったため、東京駅前店にお通しいたしました',
    'shop_change'         => '支店を変える',
    'weather_now'         => '{city}の天気：{weather} {temp}℃',
    'weather_unknown'     => '本日の天気は確認できませんでした',
    'lane_sunny'          => 'レーンは通常の速さでございます',
    'lane_cloudy'         => '曇りのため、レーンを少々ゆっくり回しております',
    'lane_fog'            => '霧のため、レーンをゆっくり回しております',
    'lane_rain'           => '雨の日はレーンが速くなっております',
    'lane_snow'           => '雪のため、レーンが凍りかけております',
    'lane_storm'          => '雷雨のため、レーンが制御できません',
    'lane_unknown'        => 'レーンは通常の速さでございます',

    'credit_weather'    => '天気データ：Open-Meteo.com（CC BY 4.0）',
    'credit_heartrails' => '住所・駅データ：HeartRails Geo API / HeartRails Express',
    'credit_itunes'     => '曲データ：iTunes Search API（Apple）',
    'debug_reset'       => '【試験用】最初から',
];

function t(string $key, array $vars = []): string
{
    $text = TEXTS[$key] ?? $key;
    $pairs = [];
    foreach ($vars as $k => $v) {
        $pairs['{' . $k . '}'] = (string)$v;
    }
    return strtr($text, $pairs);
}

// HTMLに出すときの安全対策（APIから来た文字列も必ずこれを通す）
function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// CSS などのファイルの URL に更新時刻を付ける（?v=…）。
// ファイルを変えたとき、ブラウザに古いものを使い回させないため
function asset(string $path): string
{
    return $path . '?v=' . filemtime(__DIR__ . '/../' . $path);
}
