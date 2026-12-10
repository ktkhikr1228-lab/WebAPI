<?php
declare(strict_types=1);

/**
 * PHP 側で複雑怪奇な Backrooms 3D 迷宮（7x7 グリッド）をランダム生成する。
 * - 再帰バックトラッキングで迷路を生成し、さらに壁を数枚抜いてループ・方向喪失感を作る
 * - スタート地点から最も遠いマスに「EXIT // NO-CLIP」扉を配置
 * - 途中に行き止まりの「偽の扉（WARNING）」や「柱」を配置
 */

const MAZE_ROWS = 7;
const MAZE_COLS = 7;
const CELL_SIZE = 340;
const WALL_H    = 320;

const LIMINAL_BIOMES = [
    [
        'id'       => 'corridor',
        'name'     => '黄ばんだ廊下 (The Lobby)',
        'cellSize' => 320,
        'wallH'    => 300,
        'openWall' => 6,
    ],
    [
        'id'       => 'stairwell',
        'name'     => '無人の階段室 (Stairwell)',
        'cellSize' => 300,
        'wallH'    => 380,
        'openWall' => 5,
    ],
    [
        'id'       => 'airport',
        'name'     => '深夜の空港 (Midnight Airport)',
        'cellSize' => 420,
        'wallH'    => 360,
        'openWall' => 14,
    ],
    [
        'id'       => 'mall',
        'name'     => '閉店後のショッピングモール (Closed Mall)',
        'cellSize' => 380,
        'wallH'    => 340,
        'openWall' => 11,
    ],
    [
        'id'       => 'poolrooms',
        'name'     => '無人プール (Poolrooms)',
        'cellSize' => 350,
        'wallH'    => 330,
        'openWall' => 9,
    ],
];

function generate_backrooms_maze(): array
{
    $biome = LIMINAL_BIOMES[array_rand(LIMINAL_BIOMES)];
    $rows = MAZE_ROWS;
    $cols = MAZE_COLS;

    // 各マスの4方向の壁: N(上,-Z), S(下,+Z), W(左,-X), E(右,+X)
    $cells = [];
    for ($r = 0; $r < $rows; $r++) {
        for ($c = 0; $c < $cols; $c++) {
            $cells[$r][$c] = ['N' => true, 'S' => true, 'W' => true, 'E' => true, 'visited' => false];
        }
    }

    $dirs = [
        'N' => [-1,  0, 'S'],
        'S' => [ 1,  0, 'N'],
        'W' => [ 0, -1, 'E'],
        'E' => [ 0,  1, 'W'],
    ];

    // 1. 再帰バックトラッキング（スタック式）で完全迷路を生成
    $startR = 3;
    $startC = 3;
    $cells[$startR][$startC]['visited'] = true;
    $stack = [[$startR, $startC]];

    while (!empty($stack)) {
        [$cr, $cc] = end($stack);
        $neighbors = [];
        foreach ($dirs as $d => [$dr, $dc, $opp]) {
            $nr = $cr + $dr;
            $nc = $cc + $dc;
            if ($nr >= 0 && $nr < $rows && $nc >= 0 && $nc < $cols && !$cells[$nr][$nc]['visited']) {
                $neighbors[] = [$d, $nr, $nc, $opp];
            }
        }
        if (empty($neighbors)) {
            array_pop($stack);
            continue;
        }
        [$d, $nr, $nc, $opp] = $neighbors[array_rand($neighbors)];
        $cells[$cr][$cc][$d] = false;
        $cells[$nr][$nc][$opp] = false;
        $cells[$nr][$nc]['visited'] = true;
        $stack[] = [$nr, $nc];
    }

    // 2. バイオームに応じた広さ・ループ通路を作るため、内壁をランダムに撤去
    $openCountGoal = (int)$biome['openWall'];
    for ($i = 0; $i < $openCountGoal; $i++) {
        $r = mt_rand(1, $rows - 2);
        $c = mt_rand(1, $cols - 2);
        $dKeys = array_keys($dirs);
        $d = $dKeys[array_rand($dKeys)];
        [$dr, $dc, $opp] = $dirs[$d];
        $nr = $r + $dr;
        $nc = $c + $dc;
        if ($nr >= 0 && $nr < $rows && $nc >= 0 && $nc < $cols) {
            $cells[$r][$c][$d] = false;
            $cells[$nr][$nc][$opp] = false;
        }
    }

    // 3. BFS でスタートから最も遠いマスを探し、そこに EXIT 扉を置く
    $dist = array_fill(0, $rows, array_fill(0, $cols, -1));
    $dist[$startR][$startC] = 0;
    $q = [[$startR, $startC]];
    $exitR = 0;
    $exitC = 0;
    $maxDist = 0;

    while (!empty($q)) {
        [$cr, $cc] = array_shift($q);
        if ($dist[$cr][$cc] > $maxDist) {
            $maxDist = $dist[$cr][$cc];
            $exitR = $cr;
            $exitC = $cc;
        }
        foreach ($dirs as $d => [$dr, $dc, $opp]) {
            if (!$cells[$cr][$cc][$d]) {
                $nr = $cr + $dr;
                $nc = $cc + $dc;
                if ($dist[$nr][$nc] === -1) {
                    $dist[$nr][$nc] = $dist[$cr][$cc] + 1;
                    $q[] = [$nr, $nc];
                }
            }
        }
    }

    // 4. 奇妙な柱とゲーム端末を配置（スタート・ゴール以外のマス）
    $pillars = [];
    $candidateCells = [];
    for ($r = 0; $r < $rows; $r++) {
        for ($c = 0; $c < $cols; $c++) {
            if (($r === $startR && $c === $startC) || ($r === $exitR && $c === $exitC)) {
                continue;
            }
            $candidateCells[] = ['r' => $r, 'c' => $c];
        }
    }
    shuffle($candidateCells);

    // ゲーム端末を config.php の定義数ぶん配置
    $terminals = [];
    $usedKeys = [];
    $defs = defined('GAME_TERMINALS') ? GAME_TERMINALS : [];
    foreach ($defs as $def) {
        $pos = array_shift($candidateCells);
        if ($pos === null) break;
        $usedKeys["{$pos['r']},{$pos['c']}"] = true;
        $terminals[] = [
            'id'   => $def['id'],
            'name' => $def['name'],
            'desc' => $def['desc'],
            'url'  => $def['url'],
            'r'    => $pos['r'],
            'c'    => $pos['c'],
        ];
    }

    // 残りの開けたマスに柱を配置
    foreach ($candidateCells as $pos) {
        $r = $pos['r'];
        $c = $pos['c'];
        $openCount = (!$cells[$r][$c]['N'] ? 1 : 0)
            + (!$cells[$r][$c]['S'] ? 1 : 0)
            + (!$cells[$r][$c]['W'] ? 1 : 0)
            + (!$cells[$r][$c]['E'] ? 1 : 0);
        if ($openCount >= 3 && mt_rand(0, 2) === 0) {
            $pillars[] = ['r' => $r, 'c' => $c];
        }
    }

    // visited フラグは不要なので落とす
    $cleanGrid = [];
    for ($r = 0; $r < $rows; $r++) {
        for ($c = 0; $c < $cols; $c++) {
            $cleanGrid[$r][$c] = [
                'N' => $cells[$r][$c]['N'],
                'S' => $cells[$r][$c]['S'],
                'W' => $cells[$r][$c]['W'],
                'E' => $cells[$r][$c]['E'],
            ];
        }
    }

    return [
        'biome'     => $biome,
        'rows'      => $rows,
        'cols'      => $cols,
        'cellSize'  => (int)$biome['cellSize'],
        'wallH'     => (int)$biome['wallH'],
        'start'     => ['r' => $startR, 'c' => $startC],
        'exit'      => ['r' => $exitR,  'c' => $exitC],
        'grid'      => $cleanGrid,
        'pillars'   => $pillars,
        'terminals' => $terminals,
    ];
}

/**
 * 迷宮データから CSS 3D の壁・床・天井・蛍光灯・柱・EXIT 扉の HTML を生成する
 */
function render_maze_html(array $maze): string
{
    $rows = $maze['rows'];
    $cols = $maze['cols'];
    $cs   = $maze['cellSize'];
    $wh   = $maze['wallH'];
    $halfH = intdiv($wh, 2);
    $totalW = $cols * $cs;
    $totalD = $rows * $cs;

    $html = '';

    // 巨大な床と天井
    $cx = $totalW / 2;
    $cz = $totalD / 2;
    $html .= sprintf(
        '<div class="plane maze-floor" style="width:%dpx;height:%dpx;margin-left:%dpx;margin-top:%dpx;transform:translate3d(%dpx,%dpx,%dpx) rotateX(90deg);"></div>',
        $totalW, $totalD, -$totalW / 2, -$totalD / 2, (int)$cx, $halfH, (int)$cz
    );
    $html .= sprintf(
        '<div class="plane maze-ceiling" style="width:%dpx;height:%dpx;margin-left:%dpx;margin-top:%dpx;transform:translate3d(%dpx,%dpx,%dpx) rotateX(-90deg);"></div>',
        $totalW, $totalD, -$totalW / 2, -$totalD / 2, (int)$cx, -$halfH, (int)$cz
    );

    // 各マスの壁と蛍光灯
    for ($r = 0; $r < $rows; $r++) {
        for ($c = 0; $c < $cols; $c++) {
            $cell = $maze['grid'][$r][$c];
            $x = ($c + 0.5) * $cs;
            $z = ($r + 0.5) * $cs;
            $isExit = ($r === $maze['exit']['r'] && $c === $maze['exit']['c']);

            // 蛍光灯（約半数のマスに配置、たまに不気味に点滅）
            if (($r + $c) % 2 === 0 || $isExit) {
                $flicker = (($r * 7 + $c * 3) % 5 === 0) ? ' flicker-bad' : '';
                $html .= sprintf(
                    '<div class="plane ceil-light%s" style="transform:translate3d(%dpx,%dpx,%dpx) rotateX(-90deg);"></div>',
                    $flicker, (int)$x, -$halfH + 2, (int)$z
                );
            }

            // 北壁 (N)
            if ($cell['N']) {
                $html .= sprintf(
                    '<div class="plane maze-wall" style="width:%dpx;height:%dpx;margin-left:%dpx;margin-top:%dpx;transform:translate3d(%dpx,0,%dpx);"></div>',
                    $cs + 2, $wh, -intdiv($cs + 2, 2), -$halfH, (int)$x, (int)($r * $cs)
                );
            }
            // 南壁 (S: 最南端のみ重複防止で描画)
            if ($cell['S'] && $r === $rows - 1) {
                $html .= sprintf(
                    '<div class="plane maze-wall" style="width:%dpx;height:%dpx;margin-left:%dpx;margin-top:%dpx;transform:translate3d(%dpx,0,%dpx);"></div>',
                    $cs + 2, $wh, -intdiv($cs + 2, 2), -$halfH, (int)$x, (int)(($r + 1) * $cs)
                );
            }
            // 西壁 (W)
            if ($cell['W']) {
                $html .= sprintf(
                    '<div class="plane maze-wall" style="width:%dpx;height:%dpx;margin-left:%dpx;margin-top:%dpx;transform:translate3d(%dpx,0,%dpx) rotateY(90deg);"></div>',
                    $cs + 2, $wh, -intdiv($cs + 2, 2), -$halfH, (int)($c * $cs), (int)$z
                );
            }
            // 東壁 (E: 最東端のみ重複防止で描画)
            if ($cell['E'] && $c === $cols - 1) {
                $html .= sprintf(
                    '<div class="plane maze-wall" style="width:%dpx;height:%dpx;margin-left:%dpx;margin-top:%dpx;transform:translate3d(%dpx,0,%dpx) rotateY(90deg);"></div>',
                    $cs + 2, $wh, -intdiv($cs + 2, 2), -$halfH, (int)(($c + 1) * $cs), (int)$z
                );
            }

            // EXIT 扉（ゴールマスの中央に光るポータル扉を配置）
            if ($isExit) {
                $html .= sprintf(
                    '<div class="plane exit-portal" id="noclip-door" style="transform:translate3d(%dpx,%dpx,%dpx);">'
                    . '<span class="door-sign">EXIT // NO-CLIP</span>'
                    . '<span class="door-hint">触れると次の空間へ</span>'
                    . '</div>',
                    (int)$x, $halfH - 125, (int)$z
                );
            }
        }
    }

    // 奇妙な柱（2面クロスで構成。バイオームの天井高に合わせる）
    foreach ($maze['pillars'] as $p) {
        $px = ($p['c'] + 0.5) * $cs;
        $pz = ($p['r'] + 0.5) * $cs;
        $html .= sprintf(
            '<div class="plane pillar-face" style="height:%dpx;margin-top:%dpx;transform:translate3d(%dpx,0,%dpx);"></div>'
            . '<div class="plane pillar-face" style="height:%dpx;margin-top:%dpx;transform:translate3d(%dpx,0,%dpx) rotateY(90deg);"></div>',
            $wh, -$halfH, (int)$px, (int)$pz,
            $wh, -$halfH, (int)$px, (int)$pz
        );
    }

    // ゲーム端末（シアン色に光る監視端末）
    foreach (($maze['terminals'] ?? []) as $t) {
        $tx = ($t['c'] + 0.5) * $cs;
        $tz = ($t['r'] + 0.5) * $cs;
        $name = htmlspecialchars((string)$t['name'], ENT_QUOTES, 'UTF-8');
        $desc = htmlspecialchars((string)$t['desc'], ENT_QUOTES, 'UTF-8');
        $id   = htmlspecialchars((string)$t['id'], ENT_QUOTES, 'UTF-8');
        $html .= sprintf(
            '<div class="plane game-terminal" data-terminal-id="%s" style="transform:translate3d(%dpx,%dpx,%dpx);">'
            . '<span class="term-tag">PLAYABLE TERMINAL</span>'
            . '<span class="term-name">%s</span>'
            . '<span class="term-desc">%s</span>'
            . '</div>',
            $id, (int)$tx, $halfH - 95, (int)$tz, $name, $desc
        );
    }

    return $html;
}
