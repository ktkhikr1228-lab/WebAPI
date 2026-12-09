<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/texts.php';
require_once __DIR__ . '/lib/plates.php';
require_once __DIR__ . '/lib/sushi.php';
require_once __DIR__ . '/lib/receipt.php';   // lib/lab.php も読み込む

session_start();

// 試験用: 最初からやり直す
if (DEBUG && ($_POST['reset'] ?? '') === '1') {
    $_SESSION = [];
}

// レーンの並びはセッションごとに1回だけ決める。
// 再読み込みのたびに並びが変わると、時刻同期でレーン位置を合わせても皿が入れ替わって見えてしまうため。
// 皿の種類を変えたとき（LANE_VERSION を上げたとき）だけ、古いセッションのレーンも並べ直す
if (empty($_SESSION['lane']) || ($_SESSION['lane_v'] ?? 0) !== LANE_VERSION) {
    $_SESSION['lane']   = lane_build();
    $_SESSION['lane_v'] = LANE_VERSION;
    unset($_SESSION['last']);  // 前の皿の種類の結果は表示できないので消す
}
$_SESSION['eaten'] ??= [];
$_SESSION['hand']  ??= [];   // 手元の皿（最大 HAND_MAX 枚）
$_SESSION['log']   ??= [];   // 伝票用の記録（lib/receipt.php）
$_SESSION['drinks'] ??= [];  // 地下から1階に上がったドリンク（lib/lab.php）
$_SESSION['shelf']  ??= [];  // 地下の標本棚
// 筋肉回転寿司だったころのセッションの名残を消す
unset($_SESSION['bulk'], $_SESSION['skill'], $_SESSION['peak'], $_SESSION['bonus']);

// 支店がまだなければ、郵便番号なしで東京駅前店を開く（入口で止めない。開いた瞬間にレーンが回っている状態にする）
if (empty($_SESSION['shop'])) {
    [$_SESSION['shop'], $_SESSION['shop_chain']] = shop_open('');
}

// ---- POST：支店を変える・皿を取る・皿投入口・お会計 ----
// セッションのロック：PHP はセッションを開いている間、同じお客さんのほかのリクエストを待たせる。
// API を待つ（最大5秒×数回）あいだ開いたままだと、ほかのタブや次のクリックまで止まってしまう。
// そこで API を呼ぶ前に session_write_close() で閉じ、結果を書くときだけ session_start() で開き直す。
// 処理したらすぐ GET にリダイレクトする（PRGパターン）。
// こうすると再読み込みしても同じ皿をもう一度取ってしまわない。
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (string)($_POST['plate'] ?? '');
    $back = strtok($_SERVER['REQUEST_URI'], '?');   // 処理のあとに戻る場所

    if ($action === 'enter') {
        // 郵便番号 → 住所 → 駅 の連鎖で支店を決める
        session_write_close();
        $opened = shop_open($_POST['zip'] ?? '');   // API を3回つなぐ
        session_start();
        [$_SESSION['shop'], $_SESSION['shop_chain']] = $opened;
    } elseif ($action === 'insert') {
        // 皿投入口：手元の皿を全部入れる（1枚からいつでも）。入れたら手元は空になる
        if ($_SESSION['hand']) {
            $hand = $_SESSION['hand'];
            session_write_close();
            $sushi = sushi_make($hand);   // 由来と一曲で API を2〜3回呼ぶ
            session_start();
            // 入れた皿だけ手元から外す（待っている間にほかのタブで取った皿は残す）
            $_SESSION['hand'] = array_slice($_SESSION['hand'], count($hand));
            $_SESSION['last'] = $sushi;
            log_sushi($sushi);
        }
    } elseif ($action === 'mix') {
        // 地下：液体を2つ混ぜる。フォームから受け取るのは液体の番号だけ（式と CID はサーバー側で作る）
        $back .= '?floor=b1';
        $sel  = $_POST['liquid'] ?? [];
        $pick = is_array($sel) && count($sel) === 2 ? lab_pick(...array_values($sel)) : null;
        if ($pick === null) {
            $_SESSION['lab_last'] = ['type' => 'pick2'];
        } elseif (time() - ($_SESSION['lab_at'] ?? 0) < LAB_INTERVAL) {
            $_SESSION['lab_last'] = ['type' => 'wait'];
        } else {
            $_SESSION['lab_at'] = time();
            session_write_close();
            $m = lab_mix(...$pick);   // PubChem を最大3回（作り置きがあれば0回）
            session_start();
            $_SESSION['lab_last'] = ['type' => 'mix'] + $m;
            log_lab($m);
            if ($m['ok']) {
                $keep = ['formula' => $m['formula'], 'word' => $m['word'], 'cid' => $m['cid'], 'title' => $m['title'], 'mw' => $m['mw'], 'verdict' => $m['verdict'], 'marks' => $m['marks']];
                // 「1階へ」はドリンクとしてレーンへ（同じ式は1杯まで）。それ以外は標本棚へ
                $list = $m['verdict'] === 'up' ? 'drinks' : 'shelf';
                $_SESSION[$list] = array_values(array_filter($_SESSION[$list], fn($d) => $d['formula'] !== $m['formula']));
                $_SESSION[$list][] = $keep;
                $max = $list === 'drinks' ? DRINKS_MAX : SHELF_MAX;
                $_SESSION[$list] = array_slice($_SESSION[$list], -$max);
            }
        }
    } elseif (preg_match('/^drink:(\d)$/', $id, $dm) && isset($_SESSION['drinks'][(int)$dm[1]])) {
        // 地下から上がったドリンクの皿。混ぜたときに調べた内容を出すだけなので API は呼ばない（伝票には PubChem の作り置きとして載る）
        if (count($_SESSION['hand']) >= HAND_MAX) {
            $_SESSION['last'] = ['type' => 'full'];
        } else {
            $d = $_SESSION['drinks'][(int)$dm[1]];
            $r = ['ok' => true, 'status' => 200, 'ms' => 0, 'cached' => true, 'error' => null, 'url' => '',
                  'neta' => ['title' => $d['word'], 'image' => lab_image((int)$d['cid']),
                             'text' => t('drink_text', ['title' => $d['title'], 'formula' => $d['formula'], 'mw' => number_format((float)$d['mw'], 2)])],
                  'word' => $d['word']];
            $_SESSION['last'] = ['type' => 'plate', 'id' => 'drink'] + $r;
            $_SESSION['eaten'][] = ['id' => 'drink', 'ok' => true];
            log_plate('drink', $r);
            $_SESSION['hand'][] = hand_item('drink', $r);
        }
    } elseif ($action === 'checkout') {
        // お会計：記録から伝票を作り、その回の記録を空にする（支店と天気はそのまま）
        if ($_SESSION['log']) {
            $_SESSION['receipt'] = receipt_build($_SESSION['log'], $_SESSION['shop'], $_SESSION['shop_chain'] ?? []);
            $_SESSION['log'] = $_SESSION['eaten'] = $_SESSION['hand'] = $_SESSION['drinks'] = $_SESSION['shelf'] = [];
            unset($_SESSION['last'], $_SESSION['lab_last']);
            header('Location: ?receipt=1', true, 303);
            exit;
        }
    } elseif (isset(PLATES[$id]) && $id !== 'drink') {
        if (count($_SESSION['hand']) >= HAND_MAX) {
            // 手元がいっぱいのときは API を呼ばずに案内だけ出す
            $_SESSION['last'] = ['type' => 'full'];
        } else {
            $shop = $_SESSION['shop'];
            session_write_close();   // API を待つ間はセッションを閉じる（下の「セッションのロック」）
            $r = plate_fetch($id, [], $shop);
            // 英語のネタなら MyMemory で日本語にする
            if ($r['ok'] && (PLATES[$id]['lang'] ?? '') === 'en') {
                $r = plate_translate($r);
            }
            unset($r['data']); // 生データは大きいのでセッションには入れない
            session_start();         // 結果を書くために開き直す（待っている間の、ほかのタブの変更も読み直される）
            $_SESSION['last'] = ['type' => 'plate', 'id' => $id] + $r;
            $_SESSION['eaten'][] = ['id' => $id, 'ok' => $r['ok']];
            log_plate($id, $r);
            // 取れた皿だけ手元に積む（割れた皿は積まない）。待っている間にほかのタブで埋まったら積まない
            if ($r['ok'] && count($_SESSION['hand']) < HAND_MAX) $_SESSION['hand'][] = hand_item($id, $r);
        }
    }
    header('Location: ' . $back, true, 303);
    exit;
}

// ---- 画面（GET） ----
// 「支店を変える」を押したときだけ入口を出す
if (isset($_GET['change'])) {
    require __DIR__ . '/views/entrance.php';
    exit;
}
// B1 地下実験室（外部 API は「混ぜる」の POST のときだけ。画面を出すだけなら呼ばない）
if (isset($_GET['floor']) && $_GET['floor'] === 'b1') {
    $labLast = $_SESSION['lab_last'] ?? null;
    $drinks  = $_SESSION['drinks'];
    $shelf   = $_SESSION['shelf'];
    session_write_close();
    require __DIR__ . '/views/lab.php';
    exit;
}
// B404 存在しない階（割れた皿の下の「下の階へ」から）。外部 API は呼ばない（天気を取りに行く前にここで終える）
if (isset($_GET['floor']) && $_GET['floor'] === '404') {
    // このお客さんが1階で割ったお皿の数だけを読む
    $broken = count(array_filter($_SESSION['eaten'], fn($e) => is_array($e) && ($e['ok'] ?? null) === false));
    session_write_close();
    $from = ($_GET['from'] ?? '') === 'b1' ? 'b1' : '';   // 戻り先（地下から来たら地下へ）。b1 以外は1階
    // 外部へは何も読み込まないことをブラウザにも守らせる（画像・フォント・スクリプトなし）
    header("Content-Security-Policy: default-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self'; base-uri 'none'; form-action 'none'");
    header('Referrer-Policy: no-referrer');
    require __DIR__ . '/views/floor404.php';
    exit;
}
// お会計のあとだけ伝票を出す（伝票がなければお店に戻す）
if (isset($_GET['receipt'])) {
    if (empty($_SESSION['receipt'])) {
        header('Location: ./', true, 303);
        exit;
    }
    $receipt = $_SESSION['receipt'];
    require __DIR__ . '/views/receipt.php';
    exit;
}

$shop    = $_SESSION['shop'];
$chain   = $_SESSION['shop_chain'] ?? [];
$last    = $_SESSION['last'] ?? null;
$eaten   = $_SESSION['eaten'];
$lane    = $_SESSION['lane'];
$hand    = $_SESSION['hand'];
$hasLog  = (bool)$_SESSION['log'];
$drinks  = $_SESSION['drinks'];
// 地下から上がったドリンクを、レーンの決まった位置（2, 5, 8…枚目）に差し替えて出す。
// セッションのレーンの並びは変えない（時刻同期で位置を保っているため。並びが変わると皿が飛んで見える）
foreach (array_keys($drinks) as $j) {
    $lane[1 + $j * 3] = 'drink:' . $j;
}
$full    = count($hand) >= HAND_MAX;
session_write_close();             // 画面を出すだけなので、ここから先はセッションを書かない（天気の API を待つ間も止めない）
$weather = shop_weather($shop);    // 表示のたびに取り直す（10分キャッシュ）。居続けると天気が変わることもある
// 皿投入口ができる前のセッションの結果（type がない）は、皿を取った結果として扱う
if ($last && !isset($last['type'])) $last['type'] = 'plate';

// 時刻同期: 「今」がレーン1周の中のどこかを計算し、負の animation-delay にする。
// 負の delay を与えると、CSSアニメーションは途中から始まる → 再読み込みしてもレーンが回り続けて見える。
// 天気でレーンの速さが変わる。速さが変わっても「今の時刻 ÷ 1周の秒数」の余りで位置を出すので、同期は崩れない
$lap    = LANE_LAP_BY_WEATHER[$weather['group']];
$offset = -fmod(microtime(true), $lap);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(t('shop_name') . ' ' . shop_name($shop)) ?></title>
<link rel="stylesheet" href="<?= h(asset('css/style.css')) ?>">
</head>
<body class="weather--<?= h($weather['group']) ?>">

<?php // 左右に分ける：左＝縦に流れるレーン（画面の高さに固定）、右＝看板・支店・カウンター ?>
<div class="shop">

<form method="post" class="lane-form">
  <div class="lane<?= $full ? ' lane--full' : '' ?>" style="--lap: <?= $lap ?>s; --offset: <?= sprintf('%.2f', $offset) ?>s;">
    <div class="strip">
      <?php // 同じ並びを2回出して、半分（-50%）動いたら最初に戻す＝継ぎ目のない無限ループ ?>
      <?php foreach ([0, 1] as $copy): ?>
        <?php foreach ($lane as $id): $dj = str_starts_with($id, 'drink:') ? (int)substr($id, 6) : null; $p = PLATES[$dj === null ? $id : 'drink']; ?>
          <button type="submit" name="plate" value="<?= h($id) ?>" class="plate plate--<?= h($p['kind']) ?>"
                  <?= $copy ? 'tabindex="-1" aria-hidden="true"' : '' ?>>
            <span class="plate__icon"><?= $p['icon'] ?></span>
            <span class="plate__kind"><?= h(t('kind_' . $p['kind'])) ?></span>
            <span class="plate__name"><?= h($dj === null ? $p['name'] : $drinks[$dj]['word']) ?></span>
          </button>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </div>
  </div>
  <p class="lane-hint"><?= h(t('lane_hint')) ?></p>

  <?php // 手元の皿と皿投入口。レーンのすぐ下に、取った皿がたまっていく ?>
  <section class="hand">
    <h2 class="hand__title"><?= h(t('hand_title', ['n' => count($hand), 'max' => HAND_MAX])) ?></h2>
    <ol class="hand__plates">
      <?php for ($i = 0; $i < HAND_MAX; $i++): $hp = $hand[$i] ?? null; ?>
        <?php if ($hp): ?>
          <li class="hand__plate plate--<?= h(PLATES[$hp['id']]['kind']) ?>" title="<?= h($hp['title']) ?>">
            <span class="hand__icon"><?= PLATES[$hp['id']]['icon'] ?></span>
            <span class="hand__word"><?= h($hp['word'] ?? '―') ?></span>
          </li>
        <?php else: ?>
          <li class="hand__plate hand__plate--empty"></li>
        <?php endif; ?>
      <?php endfor; ?>
    </ol>
    <button type="submit" name="action" value="insert" class="slot" <?= $hand ? '' : 'disabled' ?>>
      <span class="slot__mouth"></span>
      <span class="slot__label"><?= h(t($hand ? (count($hand) === 1 ? 'slot_single' : 'slot_merge') : 'slot_empty')) ?></span>
    </button>
  </section>

  <?php if (DEBUG): ?>
    <p class="debug"><button type="submit" name="reset" value="1"><?= h(t('debug_reset')) ?></button></p>
  <?php endif; ?>
</form>

<div class="side">

<header class="noren">
  <h1><?= h(t('shop_name')) ?></h1>
  <p class="noren__branch"><?= h(shop_name($shop)) ?></p>
  <p><?= h(t('shop_sub')) ?></p>
</header>

<?php // 支店の情報。どのAPIをどうつないで店が決まったかを見せる ?>
<section class="shopinfo">
  <?php if ($chain): ?>
    <ol class="chain">
      <?php foreach ($chain as $step): ?>
        <li class="<?= $step['ok'] ? '' : 'chain--ng' ?>"><?= h($step['label']) ?></li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
  <?php // 郵便番号は入れたのに店が決まらなかった＝東京駅前店に回した ?>
  <?php if ($chain && $shop['zip'] === null): ?>
    <p class="shopinfo__note"><?= h(t('shop_fallback')) ?></p>
  <?php endif; ?>
  <?php if ($shop['station'] !== null): ?>
    <p><?= h(t('shop_access', ['line' => $shop['line'], 'station' => $shop['station'], 'walk' => $shop['walk']])) ?></p>
  <?php endif; ?>
  <p>
    <?= $weather['ok']
        ? h(t('weather_now', ['city' => $shop['city'], 'weather' => $weather['name'], 'temp' => $weather['temp']]))
        : h(t('weather_unknown')) ?>
    ／ <?= h(t('lane_' . $weather['group'])) ?>
  </p>
  <p><a href="?change=1" class="shopinfo__change"><?= h(t('shop_change')) ?></a></p>
</section>

<main class="counter">
  <h2><?= h(t('counter_title')) ?></h2>

  <?php if (!$last): ?>
    <p class="counter__empty"><?= h(t('counter_empty')) ?></p>

  <?php elseif ($last['type'] === 'full'): ?>
    <p class="counter__notice"><?= h(t('hand_full')) ?></p>

  <?php elseif ($last['type'] === 'single' || $last['type'] === 'sushi'): ?>
    <?php require __DIR__ . '/views/sushi.php'; ?>

  <?php elseif ($last['ok']):$p = PLATES[$last['id']]; $n = $last['neta']; ?>
    <?php // ページごと読み直すので、CSSの登場アニメーションは皿を取るたびに最初から動く ?>
    <article class="dish dish--<?= h($p['kind']) ?>">
      <p class="dish__thanks"><?= h(t('thanks')) ?></p>
      <div class="dish__plate">
        <?php if ($n['image']): ?>
          <img src="<?= h($n['image']) ?>" alt="" class="dish__img">
        <?php else: ?>
          <span class="dish__icon"><?= $p['icon'] ?></span>
        <?php endif; ?>
      </div>
      <h3 class="dish__title"><?= h($n['title']) ?></h3>
      <?php if (isset($n['original'])): ?>
        <p class="dish__original"><?= h(t('translated_from')) ?> <?= h($n['original']) ?></p>
      <?php endif; ?>
      <p class="dish__text"><?= h($n['text']) ?></p>
      <p class="dish__meta"><?= h(t('kind_' . $p['kind'])) ?>・<?= h($p['name']) ?>
        <span class="code code--<?= intdiv((int)$last['status'], 100) ?>xx">HTTP <?= (int)$last['status'] ?></span>
        <?= $last['cached'] ? 'cache' : $last['ms'] . 'ms' ?></p>
    </article>

  <?php else: $code = break_cat_code($last); ?>
    <article class="dish dish--broken">
      <p class="dish__thanks"><?= h(t('break_title')) ?></p>
      <div class="broken">
        <span class="broken__half broken__half--l"></span>
        <span class="broken__half broken__half--r"></span>
        <img src="https://http.cat/<?= $code ?>" alt="HTTP <?= $code ?>" class="broken__cat">
      </div>
      <h3 class="dish__title"><?= h(t('break_' . $last['error'])) ?></h3>
      <p class="dish__meta"><?= h(PLATES[$last['id']]['name']) ?>・<?= h($last['error']) ?>
        <span class="code code--<?= $last['status'] ? intdiv((int)$last['status'], 100) : 5 ?>xx">HTTP <?= (int)$last['status'] ?></span></p>
      <?php // 割れた皿からだけ行ける、存在しない階（どの割れ方でも B404 へ） ?>
      <p class="down"><a href="?floor=404"><?= h(t('down_404')) ?></a></p>
    </article>
  <?php endif; ?>

  <p class="counter__count"><?= h(t('eaten_count', ['n' => count($eaten)])) ?></p>
</main>

<p class="stairs"><a href="?floor=b1"><?= h(t('stairs')) ?></a></p>

<?php // お会計。記録が1つもなければ押せない ?>
<form method="post" class="checkout">
  <button type="submit" name="action" value="checkout" class="checkout__button" <?= $hasLog ? '' : 'disabled' ?>>
    <?= h(t('checkout')) ?>
  </button>
</form>

<footer class="footer">
  <a href="https://open-meteo.com/" target="_blank" rel="noopener"><?= h(t('credit_weather')) ?></a><br>
  <a href="https://geoapi.heartrails.com/" target="_blank" rel="noopener"><?= h(t('credit_heartrails')) ?></a><br>
  <a href="https://performance-partners.apple.com/search-api" target="_blank" rel="noopener"><?= h(t('credit_itunes')) ?></a><br>
  <a href="https://pubchem.ncbi.nlm.nih.gov/" target="_blank" rel="noopener"><?= h(t('credit_pubchem')) ?></a>
</footer>

</div><!-- /.side -->
</div><!-- /.shop -->

</body>
</html>
