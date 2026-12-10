<?php
declare(strict_types=1);

require_once __DIR__ . '/othello.php';
require_once __DIR__ . '/shogi.php';
require_once __DIR__ . '/victory.php';

/**
 * BOARD SHIFT ゲームエンジン本体。
 * board-shift の lib/game/engine.ts を PHP へ忠実に移植。
 */

const MAX_TURNS = 16;

const TIME_PRESETS = [
    'blitz'    => ['label' => 'Blitz (10s)',    'seconds' => 10],
    'standard' => ['label' => 'Standard (25s)', 'seconds' => 25],
    'tactical' => ['label' => 'Tactical (60s)', 'seconds' => 60],
];

const GP_SKILLS = [
    [
        'id'          => 'lock_stone',
        'name'        => 'ロックストーン',
        'cost'        => 5,
        'description' => '次に置くオセロ石を1ターン裏返されない状態にする',
    ],
    [
        'id'          => 'force_shift',
        'name'        => '強制シフト',
        'cost'        => 5,
        'description' => '手番を消費せず今すぐ操作盤面を切り替える（1ターン1回）',
    ],
    [
        'id'          => 'cross_convert',
        'name'        => 'クロスコンバート',
        'cost'        => 8,
        'description' => 'オセロの自石2枚を犠牲にし、将棋の持ち駒に「歩」を1枚生成',
    ],
];

function create_initial_game_state(array $options = []): array
{
    $timeMode = $options['timeMode'] ?? 'standard';
    if (!isset(TIME_PRESETS[$timeMode])) {
        $timeMode = 'standard';
    }
    $initialGp = (int)($options['initialGp'] ?? 3);
    $conditions = $options['conditions'] ?? pick_random_victory_conditions(3);
    $worldMeta = $options['worldMeta'] ?? null;

    return [
        'turn'                    => 1,
        'maxTurns'                => MAX_TURNS,
        'timeMode'                => $timeMode,
        'turnDuration'            => TIME_PRESETS[$timeMode]['seconds'],
        'turnStartedAt'           => microtime(true),
        'activePlayerBoard'       => 'othello',
        'othelloBoard'            => create_initial_othello_board(),
        'shogi'                   => create_initial_shogi_state(),
        'gp'                      => ['player' => $initialGp, 'cpu' => $initialGp],
        'totalGpEarned'           => ['player' => $initialGp, 'cpu' => $initialGp],
        'maxOthelloFlipInOneMove' => ['player' => 0, 'cpu' => 0],
        'pendingLockStone'        => false,
        'shiftedThisTurn'         => false,
        'lastTurnVictim'          => [
            'playerLostPiece'  => false,
            'playerWasChecked' => false,
        ],
        'lastOthelloMove'         => null,
        'lastOthelloFlipped'      => [],
        'conditions'              => $conditions,
        'worldMeta'               => $worldMeta,
        'winner'                  => null,
        'status'                  => 'playing',
        'logs'                    => ['ゲーム開始！奇数ターンはオセロ、偶数ターンはミニ将棋を操作します。'],
    ];
}

function add_gp(array &$state, string $who, int $amount): void
{
    if ($amount <= 0) {
        return;
    }
    $state['gp'][$who] += $amount;
    $state['totalGpEarned'][$who] += $amount;
}

function append_log(array &$state, string $message): void
{
    array_unshift($state['logs'], $message);
    $state['logs'] = array_slice($state['logs'], 0, 12);
}

function find_gp_skill(string $skillId): ?array
{
    foreach (GP_SKILLS as $skill) {
        if ($skill['id'] === $skillId) {
            return $skill;
        }
    }
    return null;
}

function use_gp_skill(array $state, string $skillId): array
{
    if ($state['status'] !== 'playing') {
        return $state;
    }
    $skill = find_gp_skill($skillId);
    if ($skill === null || $state['gp']['player'] < $skill['cost']) {
        return $state;
    }

    $next = $state;

    if ($skillId === 'lock_stone') {
        if ($next['pendingLockStone'] || $next['activePlayerBoard'] !== 'othello') {
            return $state;
        }
        $next['gp']['player'] -= $skill['cost'];
        $next['pendingLockStone'] = true;
        append_log($next, '【スキル】ロックストーン待機：次のオセロ石は1ターン裏返されません。');
        return $next;
    }

    if ($skillId === 'force_shift') {
        if ($next['shiftedThisTurn']) {
            return $state;
        }
        $next['gp']['player'] -= $skill['cost'];
        $next['shiftedThisTurn'] = true;
        $next['activePlayerBoard'] = $next['activePlayerBoard'] === 'othello' ? 'shogi' : 'othello';
        $boardName = $next['activePlayerBoard'] === 'othello' ? 'オセロ' : 'ミニ将棋';
        append_log($next, "【スキル】強制シフト発動！今すぐ {$boardName} へ切り替えました。");
        return $next;
    }

    if ($skillId === 'cross_convert') {
        $playerStones = [];
        for ($r = 0; $r < OTHELLO_SIZE; $r++) {
            for ($c = 0; $c < OTHELLO_SIZE; $c++) {
                $cell = $next['othelloBoard'][$r][$c];
                if ($cell !== null && $cell['owner'] === 'player') {
                    $playerStones[] = ['row' => $r, 'col' => $c];
                }
            }
        }
        if (count($playerStones) < 2) {
            return $state;
        }

        $next['gp']['player'] -= $skill['cost'];
        for ($i = 0; $i < 2; $i++) {
            $t = $playerStones[$i];
            $next['othelloBoard'][$t['row']][$t['col']] = null;
        }
        $next['shogi']['hands']['player'][] = 'pawn';
        append_log($next, '【スキル】クロスコンバート！オセロ石2枚を将棋の持ち駒「歩」に変換。');
        return $next;
    }

    return $state;
}

/**
 * 1ターンを進行させる（プレイヤー着手 → CPU同時着手 → 勝利条件判定 → シフト）。
 * 不正な手の場合は元の $state をそのまま返す（呼び出し側は turn の変化等で判定可能）。
 */
function resolve_turn(array $state, array $playerMove, float $remainingTimeRatio, bool $isTimeout = false): array
{
    if ($state['status'] !== 'playing') {
        return $state;
    }
    if (($playerMove['board'] ?? '') !== $state['activePlayerBoard']) {
        return $state;
    }

    $next = $state;
    $next['lastTurnVictim'] = ['playerLostPiece' => false, 'playerWasChecked' => false];
    $next['lastOthelloMove'] = null;
    $next['lastOthelloFlipped'] = [];

    $turnGpBreakdown = [];

    // 1. 不利時のキャッチアップ補償
    $stonesBefore = count_othello_stones($next['othelloBoard']);
    if ($stonesBefore['cpu'] - $stonesBefore['player'] >= 5) {
        add_gp($next, 'player', 2);
        $turnGpBreakdown[] = '劣勢補償+2';
    }
    if (!empty($state['lastTurnVictim']['playerLostPiece']) || !empty($state['lastTurnVictim']['playerWasChecked'])) {
        add_gp($next, 'player', 2);
        $turnGpBreakdown[] = '反撃補償+2';
    }

    // 2. プレイヤーの着手処理
    if ($playerMove['board'] === 'othello') {
        $pos = $playerMove['pos'] ?? null;
        if ($pos !== null) {
            $lockTurns = $next['pendingLockStone'] ? 2 : 0;
            $res = apply_othello_move($next['othelloBoard'], $pos, 'player', $lockTurns);
            if ($res === null) {
                return $state;
            }
            $next['othelloBoard'] = $res['board'];
            $next['lastOthelloMove'] = $res['placedAt'];
            $next['lastOthelloFlipped'] = $res['flipped'];
            $next['pendingLockStone'] = false;
            $next['maxOthelloFlipInOneMove']['player'] = max(
                $next['maxOthelloFlipInOneMove']['player'],
                $res['flippedCount']
            );

            if (!$isTimeout) {
                add_gp($next, 'player', $res['flippedCount']);
                $turnGpBreakdown[] = '反転+' . $res['flippedCount'];
                if ($res['flippedCount'] >= 4) {
                    add_gp($next, 'player', 3);
                    $turnGpBreakdown[] = 'コンボ+3';
                }
                if ($res['isCorner']) {
                    add_gp($next, 'player', 5);
                    $turnGpBreakdown[] = '角+5';
                }
            }
        } else {
            // パスは合法手が無いときのみ許可（時間切れ時はそのまま許可）
            if (!$isTimeout && !empty(get_valid_othello_moves($next['othelloBoard'], 'player'))) {
                return $state;
            }
            add_gp($next, 'player', 4);
            $turnGpBreakdown[] = 'パス補償+4';
        }
    } else {
        $action = $playerMove['action'] ?? null;
        if ($action !== null) {
            $res = apply_shogi_action($next['shogi'], $action, 'player');
            if ($res === null) {
                return $state;
            }
            $next['shogi'] = $res['state'];
            if (!$isTimeout) {
                if ($res['capturedPiece'] !== null) {
                    $val = min(6, SHOGI_PIECE_VALUES[$res['capturedPiece']]);
                    add_gp($next, 'player', $val);
                    $turnGpBreakdown[] = '捕獲+' . $val;
                }
                if ($res['promoted']) {
                    add_gp($next, 'player', 3);
                    $turnGpBreakdown[] = '成り+3';
                }
                if ($res['gaveCheck']) {
                    add_gp($next, 'player', 3);
                    $turnGpBreakdown[] = '王手+3';
                }
            }
        } else {
            if (!$isTimeout && !empty(get_all_valid_shogi_actions($next['shogi'], 'player'))) {
                return $state;
            }
        }
    }

    // クイックボーナス（残り時間50%以上）
    if (!$isTimeout && $remainingTimeRatio >= 0.5) {
        add_gp($next, 'player', 2);
        $turnGpBreakdown[] = 'クイック+2';
    }

    // 3. CPU の同時着手（プレイヤーとは逆の盤面を操作）
    $cpuBoard = $next['activePlayerBoard'] === 'othello' ? 'shogi' : 'othello';
    if ($cpuBoard === 'othello') {
        $cpuPos = choose_cpu_othello_move($next['othelloBoard'], 'cpu');
        if ($cpuPos !== null) {
            $res = apply_othello_move($next['othelloBoard'], $cpuPos, 'cpu');
            if ($res !== null) {
                $next['othelloBoard'] = $res['board'];
                $next['lastOthelloMove'] = $res['placedAt'];
                $next['lastOthelloFlipped'] = $res['flipped'];
                $next['maxOthelloFlipInOneMove']['cpu'] = max(
                    $next['maxOthelloFlipInOneMove']['cpu'],
                    $res['flippedCount']
                );
                add_gp($next, 'cpu', $res['flippedCount'] + ($res['isCorner'] ? 5 : 0));
            }
        }
    } else {
        $cpuAction = choose_cpu_shogi_action($next['shogi'], 'cpu');
        if ($cpuAction !== null) {
            $res = apply_shogi_action($next['shogi'], $cpuAction, 'cpu');
            if ($res !== null) {
                $next['shogi'] = $res['state'];
                if ($res['capturedPiece'] !== null) {
                    $next['lastTurnVictim']['playerLostPiece'] = true;
                    add_gp($next, 'cpu', min(6, SHOGI_PIECE_VALUES[$res['capturedPiece']]));
                }
                if ($res['gaveCheck']) {
                    $next['lastTurnVictim']['playerWasChecked'] = true;
                    add_gp($next, 'cpu', 3);
                }
            }
        }
    }

    // 4. ターン終了処理（ロック経過・勝利条件判定）
    $next['othelloBoard'] = tick_othello_locks($next['othelloBoard']);
    $isFinalTurn = $next['turn'] >= $next['maxTurns'];
    $evalResult = evaluate_victory_conditions($next, $isFinalTurn);
    $next['conditions'] = $evalResult['conditions'];

    if ($evalResult['newlyClaimedByPlayer'] > 0) {
        $bonus = $evalResult['newlyClaimedByPlayer'] * 10;
        add_gp($next, 'player', $bonus);
        $turnGpBreakdown[] = '条件達成+' . $bonus;
    }
    if ($evalResult['newlyClaimedByCpu'] > 0) {
        add_gp($next, 'cpu', $evalResult['newlyClaimedByCpu'] * 10);
    }

    $gpSummary = !empty($turnGpBreakdown) ? ' [' . implode(' / ', $turnGpBreakdown) . ']' : '';
    $timeoutTag = $isTimeout ? '(時間切れ自動)' : '';
    append_log($next, "Turn {$next['turn']}{$timeoutTag} 完了{$gpSummary}");

    if ($evalResult['winner'] !== null) {
        $next['winner'] = $evalResult['winner'];
        $next['status'] = 'finished';
        if ($evalResult['winner'] === 'player') {
            append_log($next, '🏆 あなたの勝利！');
        } elseif ($evalResult['winner'] === 'cpu') {
            append_log($next, '💀 CPUの勝利...');
        } else {
            append_log($next, '🤝 引き分け！');
        }
        return $next;
    }

    // 5. 次ターンへシフト
    $next['turn'] += 1;
    $next['shiftedThisTurn'] = false;
    $next['activePlayerBoard'] = ($next['turn'] % 2 === 1) ? 'othello' : 'shogi';
    $next['turnStartedAt'] = microtime(true);

    return $next;
}

function perform_timeout_auto_move(array $state): array
{
    if ($state['status'] !== 'playing') {
        return $state;
    }
    if ($state['activePlayerBoard'] === 'othello') {
        $moves = get_valid_othello_moves($state['othelloBoard'], 'player');
        $randomPos = !empty($moves) ? $moves[array_rand($moves)] : null;
        return resolve_turn($state, ['board' => 'othello', 'pos' => $randomPos], 0.0, true);
    } else {
        $actions = get_all_valid_shogi_actions($state['shogi'], 'player');
        $randomAction = !empty($actions) ? $actions[array_rand($actions)] : null;
        return resolve_turn($state, ['board' => 'shogi', 'action' => $randomAction], 0.0, true);
    }
}

/**
 * サーバー時刻に基づく残り秒数と時間切れ判定
 */
function get_remaining_seconds(array $state, ?float $now = null): float
{
    if ($state['status'] !== 'playing') {
        return 0.0;
    }
    $now = $now ?? microtime(true);
    $elapsed = $now - (float)($state['turnStartedAt'] ?? $now);
    return max(0.0, (float)$state['turnDuration'] - $elapsed);
}
