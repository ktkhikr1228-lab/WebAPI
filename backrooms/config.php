<?php
declare(strict_types=1);

// Pexels APIキー（環境変数 PEXELS_API_KEY があれば優先。未設定でもCSSフォールバックで動作）
define('PEXELS_API_KEY', getenv('PEXELS_API_KEY') ?: '');

// 通信設定
define('API_TIMEOUT', 5);
define('API_USER_AGENT', 'BackroomsExplorer/1.0 (PHP; university project)');

// キャッシュ保存先（Pexels検索結果の簡易キャッシュ用）
define('CACHE_DIR', __DIR__ . '/cache');
define('PEXELS_CACHE_TTL', 600); // 10分

// Backrooms Wiki (MediaWiki API)
define('BACKROOMS_API_URL', 'https://backrooms.fandom.com/api.php');

// Pexels API 検索キーワード候補（リミナルスペース系）
const LIMINAL_KEYWORDS = [
    'empty hallway',
    'abandoned mall',
    'fluorescent light',
    'empty corridor',
    'indoor pool',
    'empty parking garage',
    'empty office',
];

// 3D 迷宮内に配置するゲーム端末一覧（増やしたいときはここに足すだけ）
const GAME_TERMINALS = [
    [
        'id'    => 'board-shift',
        'name'  => 'TERMINAL-A // BOARD SHIFT',
        'desc'  => 'オセロ × ミニ将棋 × World API',
        'url'   => '../muscle_sushi/index.php',
    ],
    [
        'id'    => 'azure-game',
        'name'  => 'TERMINAL-B // EXTERNAL NODE',
        'desc'  => '外部サーバー接続ゲーム',
        'url'   => 'https://green-grass-074a8ec00.8.azurestaticapps.net/',
    ],
];
