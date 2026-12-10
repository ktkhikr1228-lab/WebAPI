<?php
/**
 * オセロのルールだけを持つ部品。画面や通信のことは知らない。
 *
 * 盤は 8×8 の配列。中身は 'B'（黒）/ 'W'（白）/ null（空き）。
 * 後で API の特殊ルール（置けないマスなど）を足すときは、ここに引数を足していく。
 */

declare(strict_types=1);

const SIZE  = 8;
const BLACK = 'B';
const WHITE = 'W';
const DIRS  = [[-1, -1], [-1, 0], [-1, 1], [0, -1], [0, 1], [1, -1], [1, 0], [1, 1]];

function opponent(string $color): string
{
    return $color === BLACK ? WHITE : BLACK;
}

function color_name(string $color): string
{
    return $color === BLACK ? '黒' : '白';
}

function on_board(int $r, int $c): bool
{
    return $r >= 0 && $r < SIZE && $c >= 0 && $c < SIZE;
}

function new_board(): array
{
    $b = array_fill(0, SIZE, array_fill(0, SIZE, null));
    $b[3][3] = WHITE;
    $b[4][4] = WHITE;
    $b[3][4] = BLACK;
    $b[4][3] = BLACK;
    return $b;
}

/** (r, c) に置いたときにひっくり返る石の位置。置けないなら空配列 */
function flips(array $b, int $r, int $c, string $color): array
{
    if (!on_board($r, $c) || $b[$r][$c] !== null) {
        return [];
    }
    $opp = opponent($color);
    $all = [];
    foreach (DIRS as [$dr, $dc]) {
        $line = [];
        $y = $r + $dr;
        $x = $c + $dc;
        while (on_board($y, $x) && $b[$y][$x] === $opp) {
            $line[] = [$y, $x];
            $y += $dr;
            $x += $dc;
        }
        if ($line && on_board($y, $x) && $b[$y][$x] === $color) {
            array_push($all, ...$line);
        }
    }
    return $all;
}

/** 置ける手の一覧: [[r, c, 返る枚数], ...] */
function legal_moves(array $b, string $color): array
{
    $moves = [];
    for ($r = 0; $r < SIZE; $r++) {
        for ($c = 0; $c < SIZE; $c++) {
            $n = count(flips($b, $r, $c, $color));
            if ($n > 0) {
                $moves[] = [$r, $c, $n];
            }
        }
    }
    return $moves;
}

/** 手を打った後の盤と、返った石の位置。置けない手なら null */
function apply_move(array $b, int $r, int $c, string $color): ?array
{
    $f = flips($b, $r, $c, $color);
    if (!$f) {
        return null;
    }
    $b[$r][$c] = $color;
    foreach ($f as [$y, $x]) {
        $b[$y][$x] = $color;
    }
    return ['board' => $b, 'flipped' => $f];
}

function count_stones(array $b): array
{
    $n = [BLACK => 0, WHITE => 0];
    foreach ($b as $row) {
        foreach ($row as $cell) {
            if ($cell !== null) {
                $n[$cell]++;
            }
        }
    }
    return $n;
}

/**
 * CPU の手。角を最優先、角の斜め隣（X打ち）は避け、あとは多く返せる手。同点はランダム。
 * 置ける手がなければ null。
 */
function cpu_choose(array $b, string $color): ?array
{
    $moves = legal_moves($b, $color);
    if (!$moves) {
        return null;
    }
    $best  = [];
    $score = PHP_INT_MIN;
    foreach ($moves as [$r, $c, $n]) {
        $s = $n;
        $edgeR = $r === 0 || $r === SIZE - 1;
        $edgeC = $c === 0 || $c === SIZE - 1;
        if ($edgeR && $edgeC) {
            $s += 100;                       // 角
        } elseif (in_array($r, [1, SIZE - 2], true) && in_array($c, [1, SIZE - 2], true)) {
            $s -= 50;                        // 角の斜め隣
        } elseif ($edgeR || $edgeC) {
            $s += 5;                         // 辺
        }
        if ($s > $score) {
            $score = $s;
            $best  = [[$r, $c]];
        } elseif ($s === $score) {
            $best[] = [$r, $c];
        }
    }
    return $best[array_rand($best)];
}

/* ---------------- 1 ゲーム分の状態 ---------------- */

/** mode: 'cpu'（人が黒・CPU が白）/ 'local'（同じ画面で 2 人） */
function new_game(string $mode): array
{
    return [
        'board'   => new_board(),
        'turn'    => BLACK,
        'mode'    => $mode,
        'cpu'     => WHITE,
        'over'    => false,
        'last'    => null,      // 最後に置かれたマス [r, c]
        'flipped' => [],        // 最後の手で返った石（アニメーション用）
        'message' => $mode === 'cpu' ? 'あなたは黒です。先手どうぞ。' : '黒の番からです。',
    ];
}

/** 手番を進める。相手が置けなければパス、どちらも置けなければ終局 */
function advance_turn(array $g): array
{
    $next = opponent($g['turn']);
    if (legal_moves($g['board'], $next)) {
        $g['turn'] = $next;
    } elseif (legal_moves($g['board'], $g['turn'])) {
        $g['message'] .= ' ' . color_name($next) . 'は置ける所がないのでパス。';
    } else {
        $g['over'] = true;
        $n = count_stones($g['board']);
        $g['message'] = $n[BLACK] === $n[WHITE] ? '引き分け！'
            : ($n[BLACK] > $n[WHITE] ? '黒の勝ち！' : '白の勝ち！');
    }
    return $g;
}

/** 1 手打つ。打てなければ null */
function play(array $g, int $r, int $c): ?array
{
    if ($g['over']) {
        return null;
    }
    $res = apply_move($g['board'], $r, $c, $g['turn']);
    if ($res === null) {
        return null;
    }
    $g['board']   = $res['board'];
    $g['last']    = [$r, $c];
    $g['flipped'] = $res['flipped'];
    $g['message'] = color_name($g['turn']) . 'が置いて ' . count($res['flipped']) . ' 枚返した。';
    return advance_turn($g);
}

/** CPU の番が続く限り打たせる（人がパスなら CPU が連続で打つ） */
function run_cpu(array $g): array
{
    while ($g['mode'] === 'cpu' && !$g['over'] && $g['turn'] === $g['cpu']) {
        $mv = cpu_choose($g['board'], $g['turn']);
        if ($mv === null) {
            break;                          // advance_turn の後なので本来ここには来ない
        }
        $g = play($g, $mv[0], $mv[1]) ?? $g;
    }
    return $g;
}
