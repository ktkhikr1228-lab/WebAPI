<?php
// B404 存在しない階（index.php?floor=404 から読み込む）
// 外部 API は一切呼ばない。JS もなし（HTML と CSS だけ）。
// $broken：このお客さんが1階で割ったお皿の数、$from：戻り先（'b1' か ''）。どちらも index.php が作って渡す
$shown = min((int)$broken, 8);   // レーンに流すのは8枚まで
// 大将のセリフ：true の行は文字化けさせる
// 最初は普通に話し、後ろへ行くほど崩れていく
$lines = [1 => false, 2 => false, 3 => true, 4 => false, 5 => true, 6 => true];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(t('b404_title') . '｜' . garble(t('shop_name'))) ?></title>
<link rel="stylesheet" href="<?= h(asset('css/floor404.css')) ?>">
</head>
<body class="b404">

<?php // 蛍光灯（部屋全体にかぶせる薄い層。ちらつきは CSS だけ） ?>
<div class="b404__light" aria-hidden="true"></div>

<?php // 天井の蛍光灯と、奥へ続く床（遠近法） ?>
<div class="b404__room" aria-hidden="true">
  <div class="b404__ceiling">
    <?php for ($i = 0; $i < 4; $i++): ?><span class="tube tube--<?= $i ?>"></span><?php endfor; ?>
  </div>
  <div class="b404__floor"></div>
</div>

<main class="b404__main">

  <?php // エレベーターの階数表示 ?>
  <div class="indicator">
    <span class="indicator__arrow">▼</span>
    <?php // 降りてくる途中の階 → B404 に切り替わる（CSS の animation だけ） ?>
    <span class="indicator__floor">
      <span class="indicator__from" aria-hidden="true"><?= $from === 'b1' ? 'B1' : '1F' ?></span>
      <span class="indicator__to"><?= h(t('b404_title')) ?></span>
    </span>
  </div>

  <?php // 色の抜けたのれん。店の名前も文字化けしている ?>
  <header class="noren">
    <p class="noren__name"><?= h(garble(t('shop_name'))) ?></p>
    <h1 class="noren__lead"><?= h(t('b404_lead')) ?></h1>
  </header>

  <?php // 空のレーン。流れてくるのは、1階で割れたお皿だけ ?>
  <section class="lane">
    <div class="lane__belt">
      <?php if ($shown): ?>
        <div class="lane__strip" style="--n: <?= $shown ?>">
          <?php foreach ([0, 1] as $copy): ?>
            <?php for ($i = 0; $i < $shown; $i++): ?>
              <span class="shard" style="--tilt: <?= ($i * 37) % 50 - 25 ?>deg"<?= $copy ? ' aria-hidden="true"' : '' ?>>
                <span class="shard__half shard__half--l"></span><span class="shard__half shard__half--r"></span>
              </span>
            <?php endfor; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <p class="lane__note"><?= h($broken ? t('b404_plates', ['n' => $broken]) : t('b404_plates_none')) ?></p>
  </section>

  <?php // 誰もいないカウンター。セリフだけが残っている ?>
  <section class="counter">
    <p class="counter__plate"><?= h(t('b404_counter')) ?><small><?= h(t('b404_absent')) ?></small></p>
    <ol class="voice">
      <?php foreach ($lines as $n => $isGarbled): $text = t('b404_line' . $n); ?>
        <li class="voice__line<?= $isGarbled ? ' voice__line--garbled' : '' ?>" style="--i: <?= $n ?>"<?= $isGarbled ? ' aria-hidden="true"' : '' ?>><?= h($isGarbled ? garble($text) : $text) ?></li>
      <?php endforeach; ?>
    </ol>
  </section>

  <p class="back"><a href="./<?= $from === 'b1' ? '?floor=b1' : '' ?>"><?= h(t($from === 'b1' ? 'b404_back_b1' : 'b404_back')) ?></a></p>
</main>

</body>
</html>
