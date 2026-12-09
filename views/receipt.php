<?php
// お会計の伝票（index.php?receipt=1 から読み込む）。$receipt = receipt_build() の結果
// 伝票は「この回に呼んだ API の一覧」でもある（どの皿でどの API を呼び、何が返り、何ms待ったか）
$yen = fn(int $n) => '¥' . number_format($n);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(t('receipt_title') . '｜' . t('shop_name')) ?></title>
<link rel="stylesheet" href="<?= h(asset('css/style.css')) ?>">
</head>
<body class="receipt-page">

<?php // 伝票が上から刷り出てくる（CSS の animation） ?>
<main class="receipt">
  <header class="receipt__head">
    <h1><?= h(t('shop_name')) ?></h1>
    <p><?= h($receipt['shop']) ?></p>
    <p class="receipt__meta"><?= h($receipt['time']) ?>　<?= h(t('receipt_no', ['no' => $receipt['no']])) ?></p>
  </header>

  <?php if ($receipt['chain']): ?>
    <section class="receipt__chain">
      <h2><?= h(t('receipt_chain')) ?></h2>
      <p><?= h(implode(' → ', $receipt['chain'])) ?></p>
    </section>
  <?php endif; ?>

  <ol class="receipt__rows">
    <?php foreach ($receipt['rows'] as $r): ?>
      <?php if ($r['kind'] === 'lab'): ?>
        <li class="row row--lab">
          <span class="row__label"><?= h(t('receipt_lab')) ?><br><?= h($r['label']) ?></span>
          <span class="row__price"><?= h(t('lab_short_' . $r['verdict'])) ?></span>
        </li>
      <?php elseif ($r['kind'] === 'sushi'): ?>
        <li class="row row--sushi">
          <span class="row__label"><?= h(t('receipt_sushi', ['n' => $r['n']])) ?><br><?= h($r['label']) ?></span>
          <span class="row__price"><small><?= h(t('receipt_jika')) ?></small> <?= h($yen($r['price'])) ?></span>
        </li>
      <?php else: ?>
        <li class="row row--<?= h($r['kind']) ?>">
          <span class="row__label"><?= h($r['label']) ?></span>
          <span class="row__price">
            <?php if ($r['kind'] === 'broken'): ?><?= h(t('receipt_broken')) ?> ¥0
            <?php elseif ($r['kind'] === 'sub'): ?><?= h(t('receipt_service')) ?>
            <?php else: ?><?= h($yen($r['price'])) ?><?php endif; ?>
          </span>
          <?php // 2行目：呼んだ API・HTTP コード・待った時間（技術の記録） ?>
          <span class="row__api">
            <?= h($r['api']) ?>
            <span class="code code--<?= $r['status'] ? intdiv($r['status'], 100) : 5 ?>xx"><?= h(receipt_code($r)) ?></span>
            <?= $r['time'] === null ? h(t('receipt_cached')) : $r['time'] . 'ms' ?>
          </span>
        </li>
      <?php endif; ?>
    <?php endforeach; ?>
  </ol>

  <section class="receipt__sum">
    <?php if ($receipt['broken']): ?>
      <p><?= h(t('receipt_broken_sum', ['n' => count($receipt['broken']), 'codes' => implode('・', $receipt['broken'])])) ?></p>
    <?php endif; ?>
    <p><?= h(t('receipt_calls', ['n' => $receipt['calls'], 'ms' => number_format($receipt['wait'])])) ?></p>
    <p class="receipt__total"><span><?= h(t('receipt_total')) ?></span><span><?= h($yen($receipt['total'])) ?></span></p>
  </section>

  <p class="receipt__thanks"><?= h(t('receipt_thanks')) ?></p>
</main>

<p class="receipt__back"><a href="./"><?= h(t('receipt_back')) ?></a></p>

</body>
</html>
