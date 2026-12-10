<?php
declare(strict_types=1);

namespace Games\Puissance4;

use App\Core\GameEngineInterface;

/**
 * Moteur de règles du Puissance 4 (grille 7 colonnes × 6 lignes).
 * Joueur 1 = jetons dorés, joueur 2 = jetons rubis.
 * Seul le serveur exécute ce moteur : le navigateur n'envoie que le numéro de colonne.
 */
final class GameEngine implements GameEngineInterface
{
    public const ROWS = 6;
    public const COLS = 7;

    public function initialize(array $playerIds, array $options = []): array
    {
        return [
            'players'  => array_map('intval', array_values($playerIds)),
            'board'    => array_fill(0, self::ROWS, array_fill(0, self::COLS, 0)),
            'turn'     => 1,
            'moves'    => 0,
            'last'     => null,
            'line'     => [],
            'winner'   => null,
            'draw'     => false,
            'finished' => false,
        ];
    }

    public function validateAction(array $state, int $userId, array $action): array
    {
        if ($state['finished']) {
            return ['ok' => false, 'error' => 'La partie est terminée.'];
        }
        $idx = array_search($userId, $state['players'], true);
        if ($idx === false) {
            return ['ok' => false, 'error' => 'Vous ne participez pas à cette partie.'];
        }
        if ($idx + 1 !== $state['turn']) {
            return ['ok' => false, 'error' => "Ce n'est pas votre tour."];
        }
        $c = $action['column'] ?? null;
        if (is_string($c) && ctype_digit($c)) {
            $c = (int) $c;
        }
        if (!is_int($c) || $c < 0 || $c >= self::COLS) {
            return ['ok' => false, 'error' => 'Colonne invalide.'];
        }
        if ($state['board'][0][$c] !== 0) {
            return ['ok' => false, 'error' => 'Cette colonne est pleine.'];
        }
        return ['ok' => true, 'error' => null];
    }

    public function applyAction(array $state, int $userId, array $action): array
    {
        $c = (int) $action['column'];
        $p = $state['turn'];
        for ($r = self::ROWS - 1; $r >= 0; $r--) {
            if ($state['board'][$r][$c] === 0) {
                break;
            }
        }
        $state['board'][$r][$c] = $p;
        $state['moves']++;
        $state['last'] = [$r, $c];

        $line = $this->findLine($state['board'], $r, $c, $p);
        if ($line) {
            $state['finished'] = true;
            $state['winner'] = $p;
            $state['line'] = $line;
        } elseif ($state['moves'] >= self::ROWS * self::COLS) {
            $state['finished'] = true;
            $state['draw'] = true;
        } else {
            $state['turn'] = 3 - $p;
        }
        return $state;
    }

    /** Retourne les cases alignées (4 ou plus) passant par (r, c), sinon []. */
    private function findLine(array $b, int $r, int $c, int $p): array
    {
        foreach ([[0, 1], [1, 0], [1, 1], [1, -1]] as [$dr, $dc]) {
            $cells = [[$r, $c]];
            foreach ([1, -1] as $sign) {
                $rr = $r + $dr * $sign;
                $cc = $c + $dc * $sign;
                while ($rr >= 0 && $rr < self::ROWS && $cc >= 0 && $cc < self::COLS && $b[$rr][$cc] === $p) {
                    $cells[] = [$rr, $cc];
                    $rr += $dr * $sign;
                    $cc += $dc * $sign;
                }
            }
            if (count($cells) >= 4) {
                return $cells;
            }
        }
        return [];
    }

    public function getState(array $state, ?int $viewerId = null): array
    {
        return [
            'rows'     => self::ROWS,
            'cols'     => self::COLS,
            'board'    => $state['board'],
            'turn'     => $state['turn'],
            'moves'    => $state['moves'],
            'last'     => $state['last'],
            'line'     => $state['line'],
            'winner'   => $state['winner'],
            'draw'     => $state['draw'],
            'finished' => $state['finished'],
        ];
    }

    public function checkResult(array $state): bool
    {
        return (bool) $state['finished'];
    }

    public function getResult(array $state): array
    {
        if ($state['winner'] !== null) {
            return ['result' => 'win', 'winner_id' => (int) $state['players'][$state['winner'] - 1]];
        }
        return ['result' => 'draw', 'winner_id' => null];
    }
}
