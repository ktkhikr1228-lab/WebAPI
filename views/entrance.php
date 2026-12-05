<?php
// 「支店を変える」の画面（index.php?change=1 から読み込む）。郵便番号で支店が決まる。
// 最初の来店では出さない（開いた瞬間に東京駅前店でレーンが回っている状態にするため）
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(t('shop_name')) ?></title>
<link rel="stylesheet" href="<?= h(asset('css/style.css')) ?>">
</head>
<body class="entrance-page">

<header class="noren noren--entrance">
  <h1><?= h(t('shop_name')) ?></h1>
</header>

<main class="counter entrance">
  <h2><?= h(t('entrance_title')) ?></h2>
  <p><?= h(t('entrance_lead')) ?></p>

  <form method="post" action="./" class="entrance__form">
    <input type="hidden" name="action" value="enter">
    <label>
      <span class="entrance__label"><?= h(t('entrance_zip')) ?></span>
      <input type="text" name="zip" inputmode="numeric" maxlength="8" placeholder="100-0005" autocomplete="postal-code" class="entrance__zip" autofocus>
    </label>
    <button type="submit" class="entrance__enter"><?= h(t('entrance_enter')) ?></button>
  </form>

  <p><a href="./" class="entrance__skip"><?= h(t('entrance_back')) ?></a></p>

  <p class="entrance__privacy"><?= h(t('entrance_privacy')) ?></p>
</main>

</body>
</html>
