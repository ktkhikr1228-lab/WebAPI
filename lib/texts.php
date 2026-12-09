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
    'receipt_sub_PubChem 式検索' => '└ 式の照合',
    'receipt_sub_PubChem 物性'   => '└ 名前と分子量',
    'receipt_sub_PubChem GHS'    => '└ 危険マークの確認',
    'receipt_lab'           => '地下実験室',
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
    'kind_drink'     => '地下より',

    // B1 地下実験室
    'stairs'           => '階段（B1 地下実験室へ）',
    'lab_title'        => 'B1 地下実験室',
    'lab_lead'         => '棚の液体を2つお選びください。化学式を足し、同じ式を持つ物質を PubChem で照合いたします',
    'lab_notice'       => '化学式を足しているだけで、実際の化学反応ではありません。実在の物質は口にしないでください',
    'lab_shelf_title'  => '液体の棚',
    'lab_mix'          => '混ぜる',
    'lab_back'         => '階段を上がって1階へ戻る',
    'lab_pick2'        => '液体はちょうど2つお選びください',
    'lab_wait'         => 'ただいま前の照合中でございます。少々お待ちください',
    'lab_board'        => '黒板',
    'lab_board_empty'  => 'まだ何も混ぜておりません',
    'lab_sum'          => '式の合計',
    'lab_match'        => '式の合計が一致した物質',
    'lab_match_note'   => '式が同じだけの別の物質です。混ぜてもこの物質はできません',
    'lab_mw'           => '分子量 {mw}',
    'lab_marks'        => '危険マーク（GHS）',
    'lab_marks_none'   => 'なし',
    'lab_up'           => '評価済みで、危険マークはございません。本日の創作ドリンク（架空）として、1階のレーンにお出しいたします',
    'lab_marked'       => '危険物のため、地下にて保管いたします',
    'lab_nodata'       => '未評価のため、大将が味見を拒否いたしました。地下にて保管いたします',
    'lab_unknown'      => '危険マークを確認できませんでした。念のため地下にて保管いたします',
    'lab_short_up'      => '1階へ',
    'lab_short_marked'  => '保管（危険）',
    'lab_short_nodata'  => '保管（未評価）',
    'lab_short_unknown' => '保管（確認できず）',
    'lab_short_broken'  => '照合できず',
    'lab_broken'       => '照合できませんでした',
    'lab_specimens'    => '標本棚',
    'lab_specimens_empty' => '標本はまだございません',
    'lab_drinks'       => '1階に上がったドリンク',
    'lab_drinks_empty' => 'まだございません',
    'drink_text'       => '地下で照合した物質：{title}（{formula}・分子量 {mw}）。創作ドリンク（架空）です。実在の物質は口にしないでください',

    // B404 存在しない階（外部 API なし。文言は丁寧なまま、誰もいないのに案内だけが続く）
    'down_404'         => '下の階へ（B404）',
    'b404_title'       => 'B404',
    'b404_lead'        => 'お探しのネタは、この階にもございません',
    'b404_plates'      => '1階で割れたお皿が {n} 枚、こちらへ流れ着いております',
    'b404_plates_none' => 'レーンには、何も流れておりません',
    'b404_counter'     => '大将',
    'b404_absent'      => 'ただいま席を外しております',
    'b404_back'        => '1階へ戻る',
    'b404_back_b1'     => 'B1 地下実験室へ戻る',
    // 大将のセリフ。garble が true の行は、本物の文字化け（UTF-8 を Shift_JIS として読み直したもの）にして出す
    'b404_line1'       => 'いらっしゃいませ',
    'b404_line2'       => '本日は、どなたもいらっしゃいません',
    'b404_line3'       => 'レーンは止めておりません。どなたかお越しになるかもしれませんので',
    'b404_line4'       => '割れたお皿は、すべてこの階に届くことになっております',
    'b404_line5'       => 'お帰りの階段は、あちらでございます',
    'b404_line6'       => 'またのお越しを、お待ちしておりません',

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
    'credit_pubchem'    => '化学データ：PubChem（NIH / NCBI）',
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

// 本物の文字化けを作る：UTF-8 のバイト列を Shift_JIS として読み直す（「いらっしゃいませ」→「縺?ｉ縺｣…」）。
// 読めないバイトは「?」になる。結果はいつも正しい UTF-8 の文字列なので、ほかの文字と同じく h() を通して出す
function garble(string $s): string
{
    return function_exists('mb_convert_encoding') ? (string)mb_convert_encoding($s, 'UTF-8', 'SJIS-win') : $s;
}
