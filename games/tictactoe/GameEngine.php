<?php
declare(strict_types=1);

namespace Games\TicTacToe;

/**
 * Moteur de règles du Tik Tak Toe (morpion).
 * Respecte le contrat technique des modules de jeu :
 * initialize / validateAction / applyAction / getState / checkResult / getResult,
 * enrichi des hooks génériques enforceTimeout / isTurnExpired / botMove /
 * isPlayersTurn / currentTurnSeat.
 *
 * Alternance stricte des tours : seul le siège dont c'est le tour peut poser
 * son symbole (X pour le siège 1, O pour le siège 2) sur une case libre.
 * Toute la logique est côté serveur.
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
            'board'           => array_fill(0, $this->cfg['rows'], array_fill(0, $this->cfg['columns'], 0)),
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
        [$row, $col] = $this->cell($action);
        if ($row === null || $col === null) return false;
        return (int)$state['board'][$row][$col] === 0;
    }

    public function applyAction(array $state, int $seat, array $action): array
    {
        [$row, $col] = $this->cell($action);
        $state['board'][$row][$col] = $seat;
        $state['last_move'] = ['row' => $row, 'col' => $col, 'seat' => $seat];
        $state['moves']++;
        $state['turn'] = $seat === 1 ? 2 : 1;
        $state['turn_started_at'] = time();
        $state['timeouts'] = ['1' => 0, '2' => 0];

        $win = $this->findWin($state['board'], $seat);
        if ($win) {
            $state['winner'] = $seat;
            $state['result'] = 'win';
            $state['win_cells'] = $win;
        } elseif ($state['moves'] >= $this->cfg['rows'] * $this->cfg['columns']) {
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

    public function isPlayersTurn(array $state, int $seat): bool
    {
        return ($state['winner'] ?? null) === null && (int)($state['turn'] ?? 0) === $seat;
    }

    public function currentTurnSeat(array $state): int
    {
        return (int)($state['turn'] ?? 0);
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

    /** Coup du bot : gagne si possible, bloque une menace, sinon centre/côté/aléatoire. */
    public function botMove(array $state, int $botSeat): ?array
    {
        if ($state['winner'] !== null || (int)$state['turn'] !== $botSeat) return null;
        $opp = $botSeat === 1 ? 2 : 1;
        $free = $this->freeCells($state['board']);
        if (!$free) return null;

        foreach ([$botSeat, $opp] as $s) {
            foreach ($free as [$r, $c]) {
                $board = $state['board'];
                $board[$r][$c] = $s;
                if ($this->findWin($board, $s)) return ['row' => $r, 'col' => $c];
            }
        }

        $center = intdiv($this->cfg['rows'], 2).'-'.intdiv($this->cfg['columns'], 2);
        $corners = [[0, 0], [0, $this->cfg['columns'] - 1],
                    [$this->cfg['rows'] - 1, 0], [$this->cfg['rows'] - 1, $this->cfg['columns'] - 1]];
        foreach ($free as [$r, $c]) {
            if ($r.'-'.$c === $center) return ['row' => $r, 'col' => $c];
        }
        foreach ($corners as [$r, $c]) {
            foreach ($free as [$fr, $fc]) {
                if ($fr === $r && $fc === $c) return ['row' => $r, 'col' => $c];
            }
        }
        [$r, $c] = $free[array_rand($free)];
        return ['row' => $r, 'col' => $c];
    }

    private function freeCells(array $board): array
    {
        $cells = [];
        foreach ($board as $r => $line) {
            foreach ($line as $c => $v) {
                if ((int)$v === 0) $cells[] = [$r, $c];
            }
        }
        return $cells;
    }

    private function cell(array $action): array
    {
        $row = (int)($action['row'] ?? -1);
        $col = (int)($action['col'] ?? ($action['column'] ?? -1));
        if ($row < 0 || $row >= $this->cfg['rows'] || $col < 0 || $col >= $this->cfg['columns']) {
            return [null, null];
        }
        return [$row, $col];
    }

    private function findWin(array $board, int $seat): array
    {
        $R = $this->cfg['rows'];
        $C = $this->cfg['columns'];
        $A = $this->cfg['align'];
        $dirs = [[0, 1], [1, 0], [1, 1], [1, -1]];
        foreach ($dirs as [$dr, $dc]) {
            foreach (range(0, $R - 1) as $r) {
                foreach (range(0, $C - 1) as $c) {
                    $cells = [];
                    $ok = true;
                    for ($i = 0; $i < $A; $i++) {
                        $x = $r + $dr * $i;
                        $y = $c + $dc * $i;
                        if ($x < 0 || $x >= $R || $y < 0 || $y >= $C || (int)$board[$x][$y] !== $seat) {
                            $ok = false;
                            break;
                        }
                        $cells[] = ['row' => $x, 'col' => $y];
                    }
                    if ($ok) return $cells;
                }
            }
        }
        return [];
    }
}
