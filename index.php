<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/othello.php';

session_start();

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/* ---------- 操作を受ける（POST → 処理 → GET に戻す） ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'new') {
        $mode = ($_POST['mode'] ?? '') === 'local' ? 'local' : 'cpu';
        $_SESSION['game'] = new_game($mode);
    } elseif ($action === 'move' && isset($_SESSION['game'])) {
        $g = $_SESSION['game'];
        // マスのボタンは "行,列" を送ってくる（例: "2,3"）
        $isHumanTurn = $g['mode'] === 'local' || $g['turn'] !== $g['cpu'];
        if (preg_match('/^([0-7]),([0-7])$/', (string)($_POST['rc'] ?? ''), $m) && $isHumanTurn) {
            $next = play($g, (int)$m[1], (int)$m[2]);
            if ($next !== null) {
                $_SESSION['game'] = run_cpu($next);
            }
        }
    }
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'), true, 303);
    exit;
}

$g = $_SESSION['game'] ?? new_game('cpu');
$_SESSION['game'] = $g;

$count   = count_stones($g['board']);
$canPlay = !$g['over'] && ($g['mode'] === 'local' || $g['turn'] !== $g['cpu']);
$legal   = [];
if ($canPlay) {
    foreach (legal_moves($g['board'], $g['turn']) as [$r, $c]) {
        $legal["$r,$c"] = true;
    }
}
$flipped = [];
foreach ($g['flipped'] as [$r, $c]) {
    $flipped["$r,$c"] = true;
}
$last = $g['last'] ? implode(',', $g['last']) : '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>オセロ（仮）</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="wrap">
  <h1>オセロ（仮）</h1>

  <section class="status">
    <div class="score">
      <span class="chip black"></span> 黒 <?= $count[BLACK] ?>
      <span class="sep">–</span>
      <span class="chip white"></span> 白 <?= $count[WHITE] ?>
    </div>
    <p class="turn">
      <?php if ($g['over']): ?>
        終局
      <?php else: ?>
        <?= h(color_name($g['turn'])) ?>の番<?= $g['mode'] === 'cpu' ? ($g['turn'] === $g['cpu'] ? '（CPU）' : '（あなた）') : '' ?>
      <?php endif; ?>
    </p>
    <p class="message"><?= h($g['message']) ?></p>
  </section>

  <form method="post" class="board" aria-label="盤">
    <input type="hidden" name="action" value="move">
    <?php for ($r = 0; $r < SIZE; $r++): ?>
      <?php for ($c = 0; $c < SIZE; $c++):
        $key   = "$r,$c";
        $stone = $g['board'][$r][$c];
        $cls   = ['cell'];
        if ($key === $last)          { $cls[] = 'last'; }
        if (isset($legal[$key]))     { $cls[] = 'legal'; }
      ?>
        <?php if (isset($legal[$key])): ?>
          <button type="submit" class="<?= implode(' ', $cls) ?>" name="rc" value="<?= $key ?>"
                  aria-label="<?= $r + 1 ?>行<?= $c + 1 ?>列に置く"></button>
        <?php else: ?>
          <div class="<?= implode(' ', $cls) ?>">
            <?php if ($stone !== null): ?>
              <span class="stone <?= $stone === BLACK ? 'black' : 'white' ?><?= isset($flipped[$key]) ? ' flip' : '' ?><?= $key === $last ? ' placed' : '' ?>"></span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endfor; ?>
    <?php endfor; ?>
  </form>

  <form method="post" class="controls">
    <input type="hidden" name="action" value="new">
    <button name="mode" value="cpu">CPU と対戦</button>
    <button name="mode" value="local">ふたりで対戦</button>
  </form>
</main>
</body>
</html>
