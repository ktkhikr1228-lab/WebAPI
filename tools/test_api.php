<?php
// 手順2の試験: 共通関数 api_get() が各パターンで正しく「割れる／割れない」か確かめる
// 使い方: C:\xampp\php\php.exe tools\test_api.php
require_once __DIR__ . '/../lib/api.php';

function show(string $label, array $r): void
{
    printf("%-34s ok=%-5s error=%-12s status=%3d %5dms cached=%s\n",
        $label, $r['ok'] ? 'true' : 'false', $r['error'] ?? '-', $r['status'], $r['ms'], $r['cached'] ? 'yes' : 'no');
}

$poke = 'https://pokeapi.co/api/v2/pokemon/66';
@unlink(api_cache_path($poke));

show('成功（PokeAPI, キャッシュ60秒）', api_get($poke, ['ttl' => 60]));
show('2回目はキャッシュから',           api_get($poke, ['ttl' => 60]));
show('404 → ネタ切れ',                  api_get('https://pokeapi.co/api/v2/pokemon/999999'));
show('200なのに中身エラー（REST Countries）', api_get('https://restcountries.com/v3.1/alpha/jp', [
    'check' => fn($d) => isset($d[0]['name']) ?: 'bad_response',
]));

$trivia = fn($d) => match ($d['response_code'] ?? -1) { 0 => true, 5 => 'rate_limit', default => 'bad_response' };
show('Trivia 1回目',                    api_get('https://opentdb.com/api.php?amount=1', ['check' => $trivia]));
show('Trivia 連打 → お一人様制限',      api_get('https://opentdb.com/api.php?amount=1', ['check' => $trivia]));

show('タイムアウト（MyMemory を1秒で）', api_get('https://api.mymemory.translated.net/get?q=muscle&langpair=en|ja', ['timeout' => 1]));
show('存在しないドメイン',              api_get('https://no-such-host.invalid/'));
show('演出確認（simulate=server）',     api_get($poke, ['simulate' => 'server']));
