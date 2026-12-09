<?php
// B1 地下実験室（index.php?floor=b1 から読み込む）
// $labLast：直前に混ぜた結果（lab_mix() の結果に type を足したもの）、$drinks：1階に上がったドリンク、$shelf：標本棚
// 動きはどの結果でも同じ（試験管が傾く → ビーカーに液がたまる → 黒板に字が出る）。泡・煙・爆発は出さない
$sel   = ($labLast['type'] ?? '') === 'mix' ? [$labLast['a'], $labLast['b']] : [];
$marks = function (array $codes): string {
    if (!$codes) return '<span class="marks__none">' . h(t('lab_marks_none')) . '</span>';
    $out = '';
    foreach ($codes as $c) {
        if (!isset(GHS_MARKS[$c])) continue;   // GHS01〜09 以外は出さない
        $out .= '<span class="mark mark--' . h(strtolower($c)) . '" title="' . h($c) . '"><span>' . h(GHS_MARKS[$c]) . '</span></span>';
    }
    return $out;
};
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(t('lab_title') . '｜' . t('shop_name')) ?></title>
<link rel="stylesheet" href="<?= h(asset('css/lab.css')) ?>">
</head>
<body class="lab-page">

<header class="lab-sign">
  <p class="lab-sign__floor">B1</p>
  <h1><?= h(t('lab_title')) ?></h1>
  <p><?= h(t('lab_lead')) ?></p>
</header>

<p class="lab-notice"><?= h(t('lab_notice')) ?></p>

<div class="lab">

<?php // 液体の棚：試験管を2本選んで「混ぜる」。JS なしのフォーム送信で動く ?>
<form method="post" action="./" class="rack">
  <input type="hidden" name="action" value="mix">
  <h2><?= h(t('lab_shelf_title')) ?></h2>
  <ul class="rack__tubes">
    <?php foreach (LIQUIDS as $i => $l): ?>
      <li>
        <label class="tube" style="--hue: <?= ($i * 47) % 360 ?>">
          <input type="checkbox" name="liquid[]" value="<?= $i ?>" <?= in_array($i, $sel, true) ? 'checked' : '' ?>>
          <span class="tube__glass"><span class="tube__liquid"></span></span>
          <span class="tube__name"><?= h($l['name']) ?></span>
          <span class="tube__formula"><?= h($l['formula']) ?></span>
        </label>
      </li>
    <?php endforeach; ?>
  </ul>
  <button type="submit" class="rack__mix"><?= h(t('lab_mix')) ?></button>
</form>

<?php // 黒板：結果 ?>
<section class="board">
  <h2><?= h(t('lab_board')) ?></h2>

  <?php if (!$labLast): ?>
    <p class="board__empty"><?= h(t('lab_board_empty')) ?></p>

  <?php elseif ($labLast['type'] === 'pick2' || $labLast['type'] === 'wait'): ?>
    <p class="board__msg"><?= h(t('lab_' . $labLast['type'])) ?></p>

  <?php else: $m = $labLast; $A = LIQUIDS[$m['a']]; $B = LIQUIDS[$m['b']]; ?>
    <?php // ビーカー：2本から注がれて液がたまる（どの結果でも同じ動き） ?>
    <div class="beaker" aria-hidden="true">
      <span class="beaker__pour beaker__pour--l" style="--hue: <?= ($m['a'] * 47) % 360 ?>"></span>
      <span class="beaker__pour beaker__pour--r" style="--hue: <?= ($m['b'] * 47) % 360 ?>"></span>
      <span class="beaker__glass"><span class="beaker__liquid"></span></span>
    </div>

    <div class="chalk">
      <p class="chalk__pair"><?= h($A['name']) ?> ＋ <?= h($B['name']) ?></p>
      <p class="chalk__sum"><?= h(t('lab_sum')) ?>：<?= h($A['formula']) ?> ＋ <?= h($B['formula']) ?> ＝ <strong><?= h($m['formula']) ?></strong></p>

      <?php if (!$m['ok']): ?>
        <p class="chalk__verdict chalk__verdict--broken"><?= h(t('lab_broken')) ?>（<?= h(t('break_' . $m['error'])) ?>）</p>
        <p class="chalk__down"><a href="?floor=404&amp;from=b1"><?= h(t('down_404')) ?></a></p>
      <?php else: ?>
        <h3 class="chalk__match"><small><?= h(t('lab_match')) ?></small><?= h($m['title']) ?></h3>
        <p class="chalk__note"><?= h(t('lab_match_note')) ?>　<?= h(t('lab_notice')) ?></p>
        <div class="chalk__detail">
          <img src="<?= h(lab_image((int)$m['cid'])) ?>" alt="" class="chalk__structure" width="140" height="140">
          <dl>
            <dt>PubChem CID</dt><dd><?= (int)$m['cid'] ?></dd>
            <dt><?= h(t('lab_marks')) ?></dt><dd class="marks"><?= $marks($m['marks']) ?></dd>
          </dl>
          <p class="chalk__mw"><?= h(t('lab_mw', ['mw' => number_format((float)$m['mw'], 2)])) ?></p>
        </div>
        <p class="chalk__verdict chalk__verdict--<?= h($m['verdict']) ?>"><?= h(t('lab_' . $m['verdict'])) ?></p>
      <?php endif; ?>

      <?php // 呼んだ API（作り置きなら作り置き） ?>
      <p class="chalk__calls">
        <?php foreach ($m['calls'] as $c): ?>
          <span><?= h($c['api']) ?> <?= h(receipt_code($c)) ?> <?= $c['cached'] ? h(t('receipt_cached')) : (int)$c['ms'] . 'ms' ?></span>
        <?php endforeach; ?>
      </p>
    </div>
  <?php endif; ?>
</section>

<?php // 1階に上がったドリンクと標本棚 ?>
<section class="cases">
  <div class="case">
    <h2><?= h(t('lab_drinks')) ?></h2>
    <?php if (!$drinks): ?>
      <p class="case__empty"><?= h(t('lab_drinks_empty')) ?></p>
    <?php else: ?>
      <ul><?php foreach (array_reverse($drinks) as $d): ?>
        <li><strong><?= h($d['word']) ?></strong><span><?= h($d['title']) ?>（<?= h($d['formula']) ?>）</span></li>
      <?php endforeach; ?></ul>
    <?php endif; ?>
  </div>
  <div class="case case--specimen">
    <h2><?= h(t('lab_specimens')) ?></h2>
    <?php if (!$shelf): ?>
      <p class="case__empty"><?= h(t('lab_specimens_empty')) ?></p>
    <?php else: ?>
      <ul><?php foreach (array_reverse($shelf) as $d): ?>
        <li><strong><?= h($d['title']) ?></strong><span><?= h($d['formula']) ?>・<?= h(t('lab_short_' . $d['verdict'])) ?></span>
          <span class="marks marks--small"><?= $d['marks'] ? $marks($d['marks']) : '' ?></span></li>
      <?php endforeach; ?></ul>
    <?php endif; ?>
    <p class="case__notice"><?= h(t('lab_notice')) ?></p>
  </div>
</section>

</div>

<p class="lab-back"><a href="./"><?= h(t('lab_back')) ?></a></p>
<p class="lab-credit"><a href="https://pubchem.ncbi.nlm.nih.gov/" target="_blank" rel="noopener"><?= h(t('credit_pubchem')) ?></a></p>

</body>
</html>
