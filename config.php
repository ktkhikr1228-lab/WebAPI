<?php
// 設定はここに集める。課題条件やデモ環境が変わったらここだけ直す。

const API_TIMEOUT         = 5;   // 1回の通信の最大秒数。超えたら失敗として扱う
const API_CONNECT_TIMEOUT = 3;   // 接続までの最大秒数
// 連絡先のURLを入れる（Wikimedia は連絡先のない User-Agent を1分10回に制限する。入れると200回）
const API_USER_AGENT      = 'SushiEndpoint/0.2 (https://github.com/ktkhikr1228-lab/WebAPI; university class project)';

const CACHE_DIR = __DIR__ . '/cache';

// 自分のサーバーの場所。自作APIを、外部APIと同じく HTTP 越しに呼ぶために使う。
// ブラウザから開かれたときは、今動いている場所（ポートとフォルダ）から組み立てるので、
// htdocs のどのフォルダに置いても、どのポートで動かしても書き換えは要らない。
// 宛先はいつも自分自身（127.0.0.1）。Host ヘッダーはお客さんが書き換えられるので使わない（よそのサーバーを呼ばされないため）
const SELF_BASE_URL_CLI = 'http://localhost/muscle_sushi';   // コマンドライン（tools/）から動かすときだけ使う

function self_base_url(): string
{
    if (!isset($_SERVER['SERVER_PORT'], $_SERVER['SCRIPT_NAME'])) {
        return SELF_BASE_URL_CLI;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $port  = (int)$_SERVER['SERVER_PORT'];
    $dir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return ($https ? 'https' : 'http') . '://127.0.0.1:' . $port . $dir;
}

const DEBUG = true;        // 提出前に false にする
