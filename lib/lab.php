<?php
/**
 * B1 地下実験室：液体を2つ選んで「混ぜる」。
 *
 * 1) 2つの液体の化学式の原子の数を足す（H2O ＋ C2H6O → C2H8O2）。実際の化学反応ではない
 * 2) PubChem で、その化学式を持つ物質を探す（fastformula）→ 一番小さい CID（古くから登録されている物質）を選ぶ
 * 3) その物質の名前・分子量（property）と、危険マーク（GHS Classification）を調べる
 * 4) 判定（3つ）：
 *      up      … GHS の評価があり「Not Classified」で、危険マークがない → 1階にドリンクとして上がる
 *      marked  … 危険マークがある → 地下の標本棚に保管
 *      nodata  … GHS のデータがない（404） → 保管（大将が味見を拒否）
 *    GHS の取得に失敗したとき（timeout など）は unknown として保管する（皿は割らない）
 *    1)〜2) で物質が見つからない・通信に失敗したときだけ、皿が割れる扱いにする
 *
 * 安全のため：
 *   - フォームから受け取るのは液体の番号だけ。化学式と CID はサーバー側で作り、検証してから URL に入れる
 *   - 危険マークは「GHS01〜09」の番号だけを取り出す（PubChem の URL や文字をそのまま画面に出さない）
 *   - 結果は「式の合計が一致した物質」と書く（「できた」とは書かない）。手順・分量・濃度は出さない
 */

require_once __DIR__ . '/plates.php';   // call_record()

const LAB_TIMEOUT   = 4;              // 地下の API は少し短く（1回の「混ぜる」で最大3回呼ぶため）
const LAB_CACHE_TTL = 14 * 86400;     // 混ぜた結果は化学式ごとに2週間覚える（レビュー前に tools/warm_lab.php で温める）
const LAB_INTERVAL  = 2;              // 「混ぜる」の連打を防ぐ秒数
const DRINKS_MAX    = 5;              // 1階に上がるドリンクの数
const SHELF_MAX     = 12;             // 標本棚に並べる数（古いものから下げる）

const PUG = 'https://pubchem.ncbi.nlm.nih.gov/rest/pug';

/**
 * 棚の液体。日常の液体（食品や食品添加物の水溶液）だけ。混ぜると実際に危ない家庭の液体（漂白剤・アンモニア・塩酸など）は入れない。
 * formula は溶けている物質の化学式。名前は自分で付けた日本語（皿の言葉にも使う）
 */
const LIQUIDS = [
    // 先頭の2段（1段4本）は「1階へ」になる組み合わせを隣どうしに置く（数分しか触らない人にもドリンクが上がるところを見せるため）
    // お酒＋乳酸液、乳酸液＋お酢、お酢＋プロピレングリコール、水＋ブドウ糖液、ビタミンC液＋ソルビトール液（お酢＋アラニン液も）
    ['name' => 'お酒',           'formula' => 'C2H6O',     'cid' => 702],
    ['name' => '乳酸液',         'formula' => 'C3H6O3',    'cid' => 612],
    ['name' => 'お酢',           'formula' => 'C2H4O2',    'cid' => 176],
    ['name' => 'プロピレングリコール', 'formula' => 'C3H8O2', 'cid' => 1030],
    ['name' => '水',             'formula' => 'H2O',       'cid' => 962],
    ['name' => 'ブドウ糖液',     'formula' => 'C6H12O6',   'cid' => 5793],
    ['name' => 'ビタミンC液',    'formula' => 'C6H8O6',    'cid' => 54670067],
    ['name' => 'ソルビトール液', 'formula' => 'C6H14O6',   'cid' => 5780],
    ['name' => 'アラニン液',     'formula' => 'C3H7NO2',   'cid' => 5950],
    ['name' => 'グリセリン',     'formula' => 'C3H8O3',    'cid' => 753],
    ['name' => '砂糖水',         'formula' => 'C12H22O11', 'cid' => 5988],
    ['name' => 'レモン汁',       'formula' => 'C6H8O7',    'cid' => 311],
    ['name' => 'りんご酸液',     'formula' => 'C4H6O5',    'cid' => 525],
    ['name' => '食塩水',         'formula' => 'NaCl',      'cid' => 5234],
    ['name' => '重曹水',         'formula' => 'CHNaO3',    'cid' => 516892],
    ['name' => 'グリシン液',     'formula' => 'C2H5NO2',   'cid' => 750],
    ['name' => 'キシリトール液', 'formula' => 'C5H12O5',   'cid' => 6912],
    ['name' => 'ぶどうの酸',     'formula' => 'C4H6O6',    'cid' => 875],
    ['name' => 'うま味液',       'formula' => 'C5H9NO4',   'cid' => 33032],
    ['name' => 'エリスリトール液', 'formula' => 'C4H10O4', 'cid' => 222285],
];

// GHS の危険マーク（番号 → 日本語の呼び名）。絵は CSS で作る
const GHS_MARKS = [
    'GHS01' => '爆弾', 'GHS02' => '炎', 'GHS03' => '円上の炎', 'GHS04' => 'ガスボンベ', 'GHS05' => '腐食性',
    'GHS06' => 'どくろ', 'GHS07' => '感嘆符', 'GHS08' => '健康有害性', 'GHS09' => '環境',
];

// "C2H6O" → ['C' => 2, 'H' => 6, 'O' => 1]（棚の式は括弧なし。読めない式は null）
function formula_parse(string $f): ?array
{
    if (!preg_match('/^([A-Z][a-z]?\d*)+$/', $f)) return null;
    preg_match_all('/([A-Z][a-z]?)(\d*)/', $f, $m, PREG_SET_ORDER);
    $atoms = [];
    foreach ($m as [, $el, $n]) {
        $atoms[$el] = ($atoms[$el] ?? 0) + ($n === '' ? 1 : (int)$n);
    }
    return $atoms;
}

// 原子の数を Hill 記法の文字列に戻す（C があれば C、H、残りはアルファベット順。なければ全部アルファベット順）
function formula_string(array $atoms): string
{
    $out = '';
    if (isset($atoms['C'])) {
        foreach (['C', 'H'] as $el) {
            if (isset($atoms[$el])) { $out .= $el . ($atoms[$el] > 1 ? $atoms[$el] : ''); unset($atoms[$el]); }
        }
    }
    ksort($atoms);
    foreach ($atoms as $el => $n) $out .= $el . ($n > 1 ? $n : '');
    return $out;
}

// 2つの液体の式を足す
function formula_add(string $a, string $b): string
{
    $sum = formula_parse($a);
    foreach (formula_parse($b) as $el => $n) $sum[$el] = ($sum[$el] ?? 0) + $n;
    return formula_string($sum);
}

// フォームから来た番号を検証する（0〜19 の整数で、2つが違うもの）。だめなら null
function lab_pick(mixed $a, mixed $b): ?array
{
    foreach ([$a, $b] as $v) {
        if (!is_string($v) || !ctype_digit($v) || !isset(LIQUIDS[(int)$v])) return null;
    }
    return (int)$a === (int)$b ? null : [(int)$a, (int)$b];
}

/**
 * 混ぜる。戻り値：
 *   ok      => false なら皿が割れる（error / status は api_get と同じ）
 *   formula, cid, title, mw, verdict（up / marked / nodata / unknown）, marks（['GHS02', …]）
 *   calls   => 伝票用の API の記録
 */
function lab_mix(int $ia, int $ib): array
{
    $A = LIQUIDS[$ia];
    $B = LIQUIDS[$ib];
    $formula = formula_add($A['formula'], $B['formula']);
    $base = ['a' => $ia, 'b' => $ib, 'formula' => $formula, 'word' => lab_word($ia, $ib)];

    // 化学式ごとの結果を覚えておく（GHS の 404＝データなし も「結果」として覚える。api_get は成功しか覚えないため）
    $saved = lab_cache_read($formula);
    if ($saved !== null) {
        $saved['calls'] = array_map(fn($c) => ['cached' => true] + $c, $saved['calls']);
        return $base + $saved;
    }

    // 式は自分で作ったものだが、URL に入れる前にもう一度形を確かめる
    if (!preg_match('/^[A-Z][A-Za-z0-9]{0,40}$/', $formula)) {
        return $base + ['ok' => false, 'error' => 'client', 'status' => 0, 'ms' => 0, 'calls' => []];
    }
    $opt = ['timeout' => LAB_TIMEOUT, 'https_only' => true, 'max_bytes' => 512 * 1024];
    $calls = [];

    // 1) 式で探す
    $r = api_get(PUG . '/compound/fastformula/' . rawurlencode($formula) . '/cids/JSON?MaxRecords=20', $opt + [
        // すぐ結果を返さず「待ってね」（Waiting / ListKey）が来たときも、中身がないので割れる
        'check' => fn($d) => !empty($d['IdentifierList']['CID']) ?: 'bad_response',
    ]);
    $calls[] = call_record('PubChem 式検索', $r);
    if (!$r['ok']) return $base + $r + ['calls' => $calls];
    $cids = array_filter($r['data']['IdentifierList']['CID'], fn($c) => is_int($c) && $c > 0);
    if (!$cids) return $base + ['ok' => false, 'error' => 'not_found', 'status' => $r['status'], 'ms' => $r['ms'], 'calls' => $calls];
    $cid = min($cids);

    // 2) 名前と分子量
    $r = api_get(PUG . "/compound/cid/$cid/property/Title,MolecularWeight/JSON", $opt + [
        'check' => fn($d) => isset($d['PropertyTable']['Properties'][0]) ?: 'bad_response',
    ]);
    $calls[] = call_record('PubChem 物性', $r);
    if (!$r['ok']) return $base + $r + ['calls' => $calls];
    $prop  = $r['data']['PropertyTable']['Properties'][0];
    $title = mb_strimwidth((string)($prop['Title'] ?? "CID $cid"), 0, 120, '…');
    $mw    = (float)($prop['MolecularWeight'] ?? 0);

    // 3) 危険マーク。失敗しても結果は出す（判定は unknown＝保管）
    $r = api_get("https://pubchem.ncbi.nlm.nih.gov/rest/pug_view/data/compound/$cid/JSON?heading=GHS+Classification", $opt + ['json' => false]);
    $calls[] = call_record('PubChem GHS', $r);
    [$verdict, $marks] = match (true) {
        $r['ok']                     => ghs_judge((string)$r['data']),
        $r['error'] === 'not_found'  => ['nodata', []],
        default                      => ['unknown', []],
    };

    $result = ['ok' => true, 'status' => 200, 'cid' => $cid, 'title' => $title, 'mw' => $mw, 'verdict' => $verdict, 'marks' => $marks, 'calls' => $calls];
    if ($verdict !== 'unknown') lab_cache_write($formula, $result);   // 通信の失敗は覚えない（次はもう一度調べる）
    return $base + $result;
}

// GHS の応答から判定する。危険マークは「GHS01〜09」の番号だけを取り出す
function ghs_judge(string $body): array
{
    preg_match_all('#/images/ghs/(GHS0[1-9])\.svg#', $body, $m);
    $marks = array_values(array_unique($m[1]));
    sort($marks);
    if ($marks) return ['marked', $marks];
    if (preg_match('/Not Classified|does not meet GHS hazard criteria/i', $body)) return ['up', []];
    return ['nodata', []];
}

// 皿の言葉：「お酢の水割り」。英語の物質名は長いので、皿と創作寿司には日本語の液体名を使う
function lab_word(int $ia, int $ib): string
{
    return LIQUIDS[$ib]['name'] . 'の' . LIQUIDS[$ia]['name'] . '割り';
}

// 構造式の画像（CID は整数にしてから組み立てる）
function lab_image(int $cid): string
{
    return PUG . '/compound/cid/' . $cid . '/PNG';
}

// ---- 化学式ごとの結果の保存（cache/ に lab_ を付けて置く。api_get のキャッシュとは別） ----

function lab_cache_path(string $formula): string
{
    return CACHE_DIR . '/lab_' . sha1($formula) . '.json';
}

function lab_cache_read(string $formula): ?array
{
    $path = lab_cache_path($formula);
    if (!is_file($path) || filemtime($path) < time() - LAB_CACHE_TTL) return null;
    $saved = json_decode((string)file_get_contents($path), true);
    // 読み出した CID もあらためて整数か確かめる
    if (!is_array($saved) || !is_int($saved['cid'] ?? null)) return null;
    return $saved;
}

function lab_cache_write(string $formula, array $result): void
{
    if (!is_dir(CACHE_DIR)) mkdir(CACHE_DIR, 0777, true);
    file_put_contents(lab_cache_path($formula), json_encode($result, JSON_UNESCAPED_UNICODE), LOCK_EX);
}
