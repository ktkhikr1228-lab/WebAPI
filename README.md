# 寿司処 エンドポイント

既存の Web API を組み合わせた回転寿司のWebアプリ（大学の課題「Webプログラミング応用実験 課題2」）。
PHP＋HTML＋CSS。JS は補助のみで、アニメーションは CSS で作っている。

- レーンの皿＝Web API。皿を取ると、その API を呼んでネタが出る（料理・百科事典・漢字・天気・モンスター・流行歌・猫）
- API が失敗すると皿が割れる。わざと失敗を返す自作 API「訳あり皿」（`api/wakeari.php`）もある
- 取った皿を「皿投入口」に入れると、全部の言葉が合体して「創作寿司」になる（由来は Wikipedia、一曲は iTunes で検索）
- 郵便番号を入れると、住所→駅→天気の API の連鎖で支店が決まる。天気でレーンの速さが変わる

詳しい仕様は [docs/spec.md](docs/spec.md)。

## 動かし方
1. XAMPP（PHP 8 以上、curl 拡張）の `htdocs/muscle_sushi` に置く
2. Apache を起動して http://localhost/muscle_sushi/ を開く

`config.php` の `SELF_BASE_URL` は、置いた場所の URL に合わせる（訳あり皿 API を HTTP 越しに呼ぶため）。

## ファイル
| 場所 | 中身 |
|---|---|
| `index.php` | 1階（レーン・手元の皿・皿投入口・カウンター） |
| `lib/api.php` | API を呼ぶ共通の関数（成功も失敗も同じ形で返す。キャッシュ付き） |
| `lib/plates.php` | 皿の定義と、皿ごとの API の呼び方 |
| `lib/sushi.php` | 手元の皿と皿投入口（創作寿司の名前・由来・一曲） |
| `lib/shop.php` | 支店（郵便番号→住所→駅→天気） |
| `lib/texts.php` | 画面の文言 |
| `views/` | 支店を変える画面、創作寿司の表示 |
| `api/wakeari.php` | 自作 API「訳あり皿」 |
| `css/style.css` | 見た目（高級寿司屋：墨と白木） |
| `docs/` | 仕様書、API の調査 |
