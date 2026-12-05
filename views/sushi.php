<?php
// 皿投入口の結果（index.php のカウンターから読み込む）。$last = sushi_make() の結果
// 動きの順番（すべて CSS の animation-delay で並べる）：
//   ① 入れた皿が静かに沈む → ② 握りが下駄に置かれる → ③ 木札が出る
?>
<?php if ($last['type'] === 'single'): $sp = $last['plate']; $p = PLATES[$sp['id']]; ?>
  <article class="dish dish--<?= h($p['kind']) ?>">
    <p class="dish__thanks"><?= h(t('single_title')) ?></p>
    <div class="dish__plate">
      <?php if ($sp['image']): ?>
        <img src="<?= h($sp['image']) ?>" alt="" class="dish__img">
      <?php else: ?>
        <span class="dish__icon"><?= $p['icon'] ?></span>
      <?php endif; ?>
    </div>
    <h3 class="dish__title"><?= h($sp['title']) ?></h3>
    <p class="dish__text"><?= h(t('single_text')) ?></p>
  </article>

<?php else: $s = $last; ?>
  <article class="sushi">
    <p class="dish__thanks"><?= h(t('sushi_title', ['n' => count($s['plates'])])) ?></p>

    <div class="sushi__stage">
      <?php // ① 入れた皿（小さなアイコン）が、上から順に投入口へ吸い込まれる ?>
      <ol class="sushi__intake">
        <?php foreach ($s['plates'] as $i => $sp): ?>
          <li style="--i: <?= $i ?>"><?= PLATES[$sp['id']]['icon'] ?></li>
        <?php endforeach; ?>
      </ol>


      <?php // ② 創作寿司：シャリの上に1枚目の皿の画像を乗せる ?>
      <div class="nigiri">
        <div class="nigiri__neta">
          <?php if ($s['image']): ?>
            <img src="<?= h($s['image']) ?>" alt="">
          <?php else: ?>
            <span><?= PLATES[$s['plates'][0]['id']]['icon'] ?></span>
          <?php endif; ?>
        </div>
        <div class="nigiri__shari"></div>
      </div>
    </div>

    <?php // 木札：名前・由来・一曲を書いたお品書き ?>
    <div class="kifuda">
      <h3 class="kifuda__name"><?= h($s['name']) ?></h3>
      <dl class="kifuda__list">
        <dt><?= h(t('sushi_origin')) ?></dt>
        <dd><?= $s['origin'] ? h($s['origin']['text']) : h(t('sushi_origin_none')) ?></dd>
        <dt><?= h(t('sushi_song')) ?></dt>
        <dd><?= $s['song'] ? h('「' . $s['song']['title'] . '」' . $s['song']['artist']) : h(t('sushi_song_none')) ?></dd>
      </dl>
    </div>

    <?php // どの API をどう呼んだか（技術の見せ場。小さく出す） ?>
    <p class="dish__meta">
      <?php foreach ($s['calls'] as $c): ?>
        <?= h($c['api']) ?>
        <span class="code code--<?= $c['status'] ? intdiv((int)$c['status'], 100) : 5 ?>xx">HTTP <?= (int)$c['status'] ?></span>
        <?= $c['cached'] ? 'cache' : (int)$c['ms'] . 'ms' ?>
      <?php endforeach; ?>
    </p>
  </article>
<?php endif; ?>
