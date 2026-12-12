<?php
declare(strict_types=1);

namespace Games\Shifumi;

/**
 * Moteur de règles du Shi-Fu-Mi (Pierre, Papier, Ciseaux).
 * Respecte le contrat technique des modules de jeu :
 * initialize / validateAction / applyAction / getState / checkResult / getResult,
 * enrichi des hooks génériques enforceTimeout / isTurnExpired / botMove /
 * getVisibleState / isPlayersTurn / currentTurnSeat.
 *
 * Confrontation simultanée : les deux sièges choisissent pendant la même phase
 * (« choosing »). Le choix est verrouillé dès validation et reste masqué tant
 * que la révélation n'a pas eu lieu. Toute la logique est côté serveur.
 */
class GameEngine
{
    private const BEATS = ['rock' => 'scissors', 'paper' => 'rock', 'scissors' => 'paper'];

    private array $cfg;

    public function __construct()
    {
        $this->cfg = require __DIR__.'/config.php';
    }

    public function initialize(array $playerIds): array
    {
        return [
            'phase'            => 'choosing',
            'choices'          => ['1' => null, '2' => null],
            'round_started_at' => time(),
            'turn'             => 0,
            'timeouts'         => ['1' => 0, '2' => 0],
            'winner'           => null,
            'result'           => null,
            'moves'            => 0,
        ];
    }

    public function validateAction(array $state, int $seat, array $action): bool
    {
        if (($state['winner'] ?? null) !== null) return false;
        if (($state['phase'] ?? '') !== 'choosing') return false;
        $choice = (string)($action['choice'] ?? '');
        if (!in_array($choice, $this->cfg['choices'], true)) return false;
        return array_key_exists((string)$seat, $state['choices']) && $state['choices'][(string)$seat] === null;
    }

    public function applyAction(array $state, int $seat, array $action): array
    {
        $state['choices'][(string)$seat] = (string)$action['choice'];
        $state['moves']++;

        $mine = $state['choices']['1'] ?? null;
        $theirs = $state['choices']['2'] ?? null;
        if ($mine !== null && $theirs !== null) {
            $state['phase'] = 'revealed';
            $winner = $mine === $theirs ? 0 : (self::BEATS[$mine] === $theirs ? 1 : 2);
            if ($winner === 0) {
                $state['winner'] = 0;
                $state['result'] = 'draw';
            } else {
                $state['winner'] = $winner;
                $state['result'] = 'win';
            }
        }
        return $state;
    }

    public function getState(array $state): array
    {
        return $state;
    }

    /**
     * Confidentialité : le choix de l'adversaire reste masqué tant que la
     * phase de révélation n'a pas commencé.
     */
    public function getVisibleState(array $state, int $seat): array
    {
        if (($state['phase'] ?? '') === 'choosing') {
            $state['choices'] = [
                '1' => $seat === 1 ? ($state['choices']['1'] ?? null) : null,
                '2' => $seat === 2 ? ($state['choices']['2'] ?? null) : null,
            ];
        }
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

    /** Les deux joueurs agissent en même temps pendant la phase de choix. */
    public function isPlayersTurn(array $state, int $seat): bool
    {
        return ($state['winner'] ?? null) === null
            && ($state['phase'] ?? '') === 'choosing'
            && array_key_exists((string)$seat, $state['choices']) && $state['choices'][(string)$seat] === null;
    }

    /** Aucun siège unique pendant la phase simultanée. */
    public function currentTurnSeat(array $state): int
    {
        return 0;
    }

    /** Chronomètre serveur : le délai de choix couvre les deux joueurs. */
    public function isTurnExpired(array $state): bool
    {
        if (($state['winner'] ?? null) !== null || ($state['phase'] ?? '') !== 'choosing') return false;
        return time() - (int)($state['round_started_at'] ?? time()) > $this->chooseSeconds();
    }

    /**
     * Expiration du délai : le joueur qui a verrouillé son choix gagne par
     * forfait ; si aucun des deux n'a choisi, la partie est nulle.
     */
    public function enforceTimeout(array $state): array
    {
        if ($this->isTurnExpired($state) === false) return $state;

        $chose1 = ($state['choices']['1'] ?? null) !== null;
        $chose2 = ($state['choices']['2'] ?? null) !== null;
        $state['phase'] = 'revealed';
        if ($chose1 === $chose2) {
            $state['winner'] = 0;
            $state['result'] = 'draw';
        } else {
            $state['winner'] = $chose1 ? 1 : 2;
            $state['result'] = 'forfeit';
        }
        return $state;
    }

    /** Coup du bot : choix aléatoire immédiat pendant la phase de choix. */
    public function botMove(array $state, int $botSeat): ?array
    {
        if (($state['winner'] ?? null) !== null) return null;
        if (($state['phase'] ?? '') !== 'choosing') return null;
        if (array_key_exists((string)$botSeat, $state['choices']) && $state['choices'][(string)$botSeat] !== null) return null;
        return ['choice' => $this->cfg['choices'][array_rand($this->cfg['choices'])]];
    }

    private function chooseSeconds(): int
    {
        return (int)config('gameplay.shifumi_seconds', $this->cfg['choose_seconds']);
    }
}
