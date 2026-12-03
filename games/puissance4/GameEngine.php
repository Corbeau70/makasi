<?php
declare(strict_types=1);

namespace Games\Puissance4;

/**
 * Moteur de règles du Puissance 4.
 * Respecte le contrat technique du cahier des charges :
 * initialize / validateAction / applyAction / getState / checkResult / getResult.
 * Toute la logique est serveur : le client ne fait qu'afficher l'état.
 */
class GameEngine
{
    private array $cfg;

    public function __construct()
    {
        $this->cfg = require __DIR__.'/config.php';
    }

    public function initialize(array $playerIds): array
    {
        return [
            'board'           => array_fill(0, $this->cfg['columns'], array_fill(0, $this->cfg['rows'], 0)),
            'turn'            => 1,
            'turn_started_at' => time(),
            'timeouts'        => ['1' => 0, '2' => 0],
            'winner'          => null,
            'result'          => null,
            'win_cells'       => [],
            'last_move'       => null,
            'moves'           => 0,
        ];
    }

    public function validateAction(array $state, int $seat, array $action): bool
    {
        if (($state['winner'] ?? null) !== null) return false;
        if ((int)($state['turn'] ?? 0) !== $seat) return false;
        $col = (int)($action['column'] ?? -1);
        if ($col < 0 || $col >= $this->cfg['columns']) return false;
        return $state['board'][$col][0] === 0;
    }

    public function applyAction(array $state, int $seat, array $action): array
    {
        $col = (int)$action['column'];
        $board = $state['board'];
        for ($row = $this->cfg['rows'] - 1; $row >= 0; $row--) {
            if ($board[$col][$row] === 0) {
                $board[$col][$row] = $seat;
                break;
            }
        }
        $state['board'] = $board;
        $state['last_move'] = ['col' => $col, 'row' => $row, 'seat' => $seat];
        $state['moves']++;
        $state['turn'] = $seat === 1 ? 2 : 1;
        $state['turn_started_at'] = time();
        $state['timeouts'] = ['1' => 0, '2' => 0];

        $win = $this->findWin($board, $seat);
        if ($win) {
            $state['winner'] = $seat;
            $state['result'] = 'win';
            $state['win_cells'] = $win;
        } elseif ($state['moves'] >= $this->cfg['columns'] * $this->cfg['rows']) {
            $state['winner'] = 0;
            $state['result'] = 'draw';
        }
        return $state;
    }

    public function getState(array $state): array
    {
        return $state;
    }

    public function checkResult(array $state): bool
    {
        return ($state['winner'] ?? null) !== null;
    }

    public function getResult(array $state): array
    {
        if ($state['winner'] === null) return ['finished' => false];
        if ($state['winner'] === 0) return ['finished' => true, 'result' => 'draw', 'winner_seat' => null];
        return ['finished' => true, 'result' => 'win', 'winner_seat' => (int)$state['winner']];
    }

    /** Chronomètre de tour géré côté serveur : passe de tour ou déclare forfait. */
    public function enforceTimeout(array $state): array
    {
        if ($state['winner'] !== null) return $state;
        $limit = (int)config('gameplay.turn_seconds', $this->cfg['turn_seconds']);
        $max = (int)config('gameplay.turn_timeouts_forfeit', $this->cfg['timeouts_forfeit']);
        if (time() - (int)$state['turn_started_at'] <= $limit) return $state;

        $seat = (string)(int)$state['turn'];
        $state['timeouts'][$seat]++;
        if ((int)$state['timeouts'][$seat] >= $max) {
            $state['winner'] = $seat === '1' ? 2 : 1;
            $state['result'] = 'forfeit';
        } else {
            $state['turn'] = $state['turn'] === 1 ? 2 : 1;
            $state['turn_started_at'] = time();
        }
        return $state;
    }

    public function isTurnExpired(array $state): bool
    {
        return time() - (int)($state['turn_started_at'] ?? time())
            > (int)config('gameplay.turn_seconds', $this->cfg['turn_seconds']);
    }

    /**
     * Coup du bot (adversaire simulé) : gagne si possible, bloque une menace,
     * évite de offrir la victoire, sinon colonne aléatoire pondérée vers le centre.
     */
    public function botMove(array $state, int $botSeat): ?array
    {
        if ($state['winner'] !== null || (int)$state['turn'] !== $botSeat) return null;
        $cols = range(0, $this->cfg['columns'] - 1);
        $opp = $botSeat === 1 ? 2 : 1;
        $valid = array_values(array_filter($cols, fn($c) => $state['board'][$c][0] === 0));

        foreach ([$botSeat, $opp] as $s) {
            foreach ($valid as $c) {
                $sim = $state;
                $sim['board'] = $state['board'];
                [$r] = $this->simulateDrop($sim['board'], $c, $s);
                if ($r !== null && $this->findWin($sim['board'], $s)) {
                    return ['column' => $c];
                }
            }
        }

        $safe = array_values(array_filter($valid, function ($c) use ($state, $opp, $botSeat) {
            $sim = $state;
            $sim['board'] = $state['board'];
            $this->simulateDrop($sim['board'], $c, $botSeat);
            foreach (range(0, $this->cfg['columns'] - 1) as $c2) {
                if ($sim['board'][$c2][0] !== 0) continue;
                $sim2 = $sim;
                $this->simulateDrop($sim2['board'], $c2, $opp);
                if ($this->findWin($sim2['board'], $opp)) return false;
            }
            return true;
        }));

        $pool = $safe ?: $valid;
        $center = 3;
        usort($pool, fn($a, $b) => abs($a - $center) <=> abs($b - $center));
        $top = array_slice($pool, 0, 3);
        return ['column' => $top[array_rand($top)]];
    }

    private function simulateDrop(array &$board, int $col, int $seat): array
    {
        for ($row = $this->cfg['rows'] - 1; $row >= 0; $row--) {
            if ($board[$col][$row] === 0) {
                $board[$col][$row] = $seat;
                return [$row, $col];
            }
        }
        return [null, $col];
    }

    private function findWin(array $board, int $seat): array
    {
        $C = $this->cfg['columns']; $R = $this->cfg['rows']; $A = $this->cfg['align'];
        $dirs = [[1,0],[0,1],[1,1],[1,-1]];
        foreach ($dirs as [$dx, $dy]) {
            foreach (range(0, $C - 1) as $x) {
                foreach (range(0, $R - 1) as $y) {
                    $cells = [];
                    $ok = true;
                    for ($i = 0; $i < $A; $i++) {
                        $cx = $x + $dx * $i; $cy = $y + $dy * $i;
                        if ($cx < 0 || $cx >= $C || $cy < 0 || $cy >= $R || $board[$cx][$cy] !== $seat) {
                            $ok = false;
                            break;
                        }
                        $cells[] = ['col' => $cx, 'row' => $cy];
                    }
                    if ($ok) return $cells;
                }
            }
        }
        return [];
    }
}
