<?php
declare(strict_types=1);

require_once __DIR__ . '/api_client.php';
require_once __DIR__ . '/maze.php';

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$space  = load_liminal_space();
$entry  = $space['entry'];
$bg     = $space['bg'];
$status = $space['status'];
$maze   = generate_backrooms_maze();
$mazeJson = json_encode($maze, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

$hasImage = $bg['imageUrl'] !== '';
$bgStyle  = $hasImage ? ' style="--bg-image: url(\'' . h($bg['imageUrl']) . '\');"' : '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($entry['title']) ?> | BACKROOMS 3D LABYRINTH</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= $hasImage ? 'has-photo' : 'procedural-bg' ?>" data-biome="<?= h((string)$maze['biome']['id']) ?>"<?= $bgStyle ?>>
  <!-- CSS 3D 迷宮ビューポート -->
  <div class="viewport" id="viewport" data-maze="<?= h($mazeJson) ?>">
    <div class="world" id="world">
      <?= render_maze_html($maze) ?>
    </div>
  </div>

  <!-- VHS オーバーレイ -->
  <div class="scanlines" aria-hidden="true"></div>
  <div class="vignette" aria-hidden="true"></div>

  <!-- 時々現れる文字化けテキスト用レイヤー -->
  <div class="glitch-toast" id="glitch-toast" aria-live="polite"></div>

  <!-- 迷宮内ゲーム端末モーダル -->
  <div class="game-modal hidden" id="game-modal" role="dialog" aria-modal="true" aria-label="ゲーム端末">
    <div class="game-modal-frame">
      <div class="game-modal-bar">
        <span class="game-modal-title" id="game-modal-title">TERMINAL</span>
        <div class="game-modal-actions">
          <a href="#" target="_blank" rel="noopener noreferrer" class="btn-modal" id="game-modal-ext">別タブで開く ↗</a>
          <button type="button" class="btn-modal btn-close" id="game-modal-close">迷宮へ戻る (ESC)</button>
        </div>
      </div>
      <iframe id="game-iframe" class="game-iframe" src="about:blank" title="Game Terminal" sandbox="allow-scripts allow-same-origin allow-forms allow-popups"></iframe>
    </div>
  </div>

  <!-- 上部 VHS HUD -->
  <header class="vhs-hud">
    <span class="rec">● REC</span>
    <span class="cam" id="biome-hud"><?= h((string)$maze['biome']['name']) ?></span>
    <span class="clock" id="vhs-clock"><?= h($status['recordedAt']) ?></span>
    <span class="time" id="coords-hud">SIGNAL: --m</span>
  </header>

  <!-- 観測レポートオーバーレイ -->
  <aside class="hud-panel" id="hud-panel">
    <div class="terminal-top">
      <span class="badge tone-<?= h($status['tone']) ?>" id="hud-class">
        <?= h($status['class']) ?>
      </span>
      <span class="meta-inline" id="hud-meta">
        HUM: <?= h($status['humHz']) ?> / STABILITY: <?= h($status['stability']) ?>
      </span>
      <button type="button" class="btn-toggle" id="btn-toggle">隠す</button>
    </div>

    <div class="hud-body" id="hud-body">
      <h1 class="level-title" id="hud-title"><?= h($entry['title']) ?></h1>
      <p class="level-sub" id="hud-sub"><?= h($status['description']) ?></p>
      <div class="report-body">
        <p id="hud-extract"><?= nl2br(h($entry['extract'])) ?></p>
      </div>
      <div class="sources" id="hud-sources">
        <span>TEXT: <?= h($entry['source']) ?></span> /
        <span>VISUAL: <?= h($bg['source']) ?></span>
      </div>
    </div>
  </aside>

  <!-- 下部 操作UI -->
  <nav class="controls" aria-label="3D移動操作">
    <div class="dpad">
      <button type="button" class="pad-btn" data-move="forward" title="前進 (W)">▲</button>
      <div class="dpad-mid">
        <button type="button" class="pad-btn" data-move="left" title="左移動 (A)">◀</button>
        <button type="button" class="pad-btn" data-move="backward" title="後退 (S)">▼</button>
        <button type="button" class="pad-btn" data-move="right" title="右移動 (D)">▶</button>
      </div>
    </div>
    <div class="ctrl-hint">画面クリックでマウス視点操作 (ESCで解除)<br>WASD で迷宮を探索 / 光る扉へ触れると No-clip</div>

    <form method="get" action="index.php" class="explore-form" id="explore-form">
      <input type="hidden" name="noclip" value="<?= h((string)time()) ?>">
      <button type="submit" class="btn-explore" id="btn-explore">
        別の空間へ (No-clip)
      </button>
    </form>
  </nav>

  <script src="app.js"></script>
</body>
</html>
