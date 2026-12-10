<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * cURL で JSON を取得する共通関数
 */
function http_get_json(string $url, array $headers = []): ?array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => API_TIMEOUT,
        CURLOPT_USERAGENT      => API_USER_AGENT,
        CURLOPT_HTTPHEADER     => $headers,
    ]);

    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($body === false || $status < 200 || $status >= 300) {
        return null;
    }

    $decoded = json_decode($body, true);
    return is_array($decoded) ? $decoded : null;
}

/**
 * 1. Backrooms Wiki (MediaWiki API) からランダムな空間情報を取得
 */
function fetch_backrooms_entry(): array
{
    $query = http_build_query([
        'action'       => 'query',
        'generator'    => 'random',
        'grnnamespace' => 0,
        'grnlimit'     => 1,
        'prop'         => 'extracts|pageimages',
        'exintro'      => 'true',
        'explaintext'  => 'true',
        'piprop'       => 'original',
        'format'       => 'json',
    ]);

    $data = http_get_json(BACKROOMS_API_URL . '?' . $query);
    $pages = $data['query']['pages'] ?? null;

    if (is_array($pages) && !empty($pages)) {
        $page = reset($pages);
        $title = trim((string)($page['title'] ?? ''));
        $extract = trim((string)($page['extract'] ?? ''));
        $wikiImage = (string)($page['original']['source'] ?? '');

        if ($title !== '' && $extract !== '') {
            if (mb_strlen($extract, 'UTF-8') > 520) {
                $extract = mb_substr($extract, 0, 520, 'UTF-8') . '...';
            }
            return [
                'ok'      => true,
                'source'  => 'Backrooms Wiki (MediaWiki API)',
                'title'   => $title,
                'extract' => $extract,
                'image'   => is_safe_https_url($wikiImage) ? $wikiImage : '',
            ];
        }
    }

    // フォールバック用ダミーデータ（Level 0 風）
    return [
        'ok'      => false,
        'source'  => 'LOCAL ARCHIVE (FALLBACK)',
        'title'   => 'Level 0 - "The Lobby"',
        'extract' => '湿った古いカーペットの臭い、単調な黄色い壁紙、そして最大音量で唸り続ける蛍光灯のノイズ。約6億平方マイルにわたってランダムに区切られた空の部屋が果てしなく続く空間。方向感覚は容易に失われ、同じ廊下を歩いているはずなのに二度と同じ場所へ戻れないことがある。',
        'image'   => '',
    ];
}

/**
 * 2. Pexels API からリミナルスペース風の背景画像を取得（簡易ファイルキャッシュ付き）
 */
function fetch_pexels_background(): array
{
    if (PEXELS_API_KEY === '') {
        return [
            'ok'           => false,
            'source'       => 'CSS PROCEDURAL FALLBACK (APIキー未設定)',
            'imageUrl'     => '',
            'photographer' => '',
            'keyword'      => '',
        ];
    }

    $keyword = LIMINAL_KEYWORDS[array_rand(LIMINAL_KEYWORDS)];
    $cacheFile = CACHE_DIR . '/pexels_' . sha1($keyword) . '.json';
    $data = null;

    if (is_file($cacheFile) && filemtime($cacheFile) >= time() - PEXELS_CACHE_TTL) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached)) {
            $data = $cached;
        }
    }

    if ($data === null) {
        $url = 'https://api.pexels.com/v1/search?' . http_build_query([
            'query'       => $keyword,
            'per_page'    => 15,
            'orientation' => 'landscape',
        ]);
        $data = http_get_json($url, ['Authorization: ' . PEXELS_API_KEY]);
        if (is_array($data) && !empty($data['photos'])) {
            if (!is_dir(CACHE_DIR)) {
                mkdir(CACHE_DIR, 0777, true);
            }
            file_put_contents($cacheFile, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }
    }

    $photos = $data['photos'] ?? [];
    if (is_array($photos) && !empty($photos)) {
        $pick = $photos[array_rand($photos)];
        $imgUrl = (string)($pick['src']['large2x'] ?? $pick['src']['large'] ?? '');
        if (is_safe_https_url($imgUrl)) {
            return [
                'ok'           => true,
                'source'       => 'Pexels API',
                'imageUrl'     => $imgUrl,
                'photographer' => (string)($pick['photographer'] ?? 'Unknown'),
                'keyword'      => $keyword,
            ];
        }
    }

    return [
        'ok'           => false,
        'source'       => 'CSS PROCEDURAL FALLBACK (通信失敗)',
        'imageUrl'     => '',
        'photographer' => '',
        'keyword'      => $keyword,
    ];
}

function is_safe_https_url(string $url): bool
{
    return $url !== ''
        && filter_var($url, FILTER_VALIDATE_URL) !== false
        && str_starts_with($url, 'https://')
        && preg_match('/[\'"()\\\\\s]/', $url) === 0;
}

/**
 * 空間の危険度・環境ステータスを PHP 側で生成
 */
function generate_level_status(string $text): array
{
    $classes = [
        ['code' => 'Class 0', 'label' => '安全 / 安定 / エンティティなし',     'tone' => 'safe'],
        ['code' => 'Class 1', 'label' => '安全 / 安定 / エンティティ極少',     'tone' => 'safe'],
        ['code' => 'Class 2', 'label' => '不安定 / エンティティ少数',         'tone' => 'warn'],
        ['code' => 'Class 3', 'label' => '不安定 / エンティティ多数',         'tone' => 'warn'],
        ['code' => 'Class 4', 'label' => '危険 / 環境異常 / 脱出困難',        'tone' => 'danger'],
        ['code' => 'Class ?', 'label' => '情報不足 / 観測不能',               'tone' => 'unknown'],
    ];

    $lower = strtolower($text);
    if (str_contains($lower, 'entity') || str_contains($lower, 'hostile') || str_contains($lower, 'danger')) {
        $pick = $classes[mt_rand(2, 4)];
    } else {
        $pick = $classes[array_rand($classes)];
    }

    return [
        'class'       => $pick['code'],
        'description' => $pick['label'],
        'tone'        => $pick['tone'],
        'humHz'       => mt_rand(58, 62) . '.' . mt_rand(0, 9) . ' Hz',
        'stability'   => mt_rand(12, 99) . '%',
        'recordedAt'  => date('Y-m-d H:i:s'),
    ];
}

/**
 * 画面表示用のデータをまとめて組み立てる
 */
function load_liminal_space(): array
{
    $entry = fetch_backrooms_entry();
    $bg = fetch_pexels_background();

    $bgImage = $bg['imageUrl'];
    $bgSource = $bg['source'];
    if ($bgImage === '' && $entry['image'] !== '') {
        $bgImage = $entry['image'];
        $bgSource = 'Backrooms Wiki (PageImage)';
    }

    return [
        'entry'  => $entry,
        'bg'     => [
            'imageUrl'     => $bgImage,
            'source'       => $bgSource,
            'photographer' => $bg['photographer'],
            'keyword'      => $bg['keyword'],
        ],
        'status' => generate_level_status($entry['extract']),
    ];
}
