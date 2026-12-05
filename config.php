<?php
// 設定はここに集める。課題条件やデモ環境が変わったらここだけ直す。

const API_TIMEOUT         = 5;   // 1回の通信の最大秒数。超えたら「皿が回ってこない」
const API_CONNECT_TIMEOUT = 3;   // 接続までの最大秒数
// 連絡先のURLを入れる（Wikimedia は連絡先のない User-Agent を1分10回に制限する。入れると200回）
const API_USER_AGENT      = 'SushiEndpoint/0.2 (https://github.com/ktkhikr1228-lab/WebAPI; university class project)';

const CACHE_DIR = __DIR__ . '/cache';

// 自分のサーバーの場所。自作API（訳あり皿）を、外部APIと同じく HTTP 越しに呼ぶために使う
const SELF_BASE_URL = 'http://localhost/muscle_sushi';

// レーンが1周する秒数は天気で決まる（shop.php の LANE_LAP_BY_WEATHER）
const LANE_PLATES  = 16;   // レーン半周分に並ぶ皿の数
const LANE_VERSION = 3;    // 皿の種類を変えたら上げる。古いセッションのレーンを並べ直すため

const DEBUG = true;        // true の間だけ「最初から」ボタンを出す。提出前に false にする
