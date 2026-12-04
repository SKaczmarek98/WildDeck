<?php

declare(strict_types=1);

namespace WildDeck\Tests\Doubles;

use WildDeck\Cards\Card;
use WildDeck\Combat\CombatInterface;
use WildDeck\Combatant\Player;
use WildDeck\Status\StunStatus;

final class PlayerObservingEnemy extends TestEnemy
{
    /** @var list<array{mana: int, health: int, hand: array<int, Card>}> */
    public array $playerStates = [];

    /** @var list<int> */
    public array $playerArmor = [];

    public function __construct(private Player $player, private bool $stunOnFirstTurn = false)
    {
        parent::__construct('Enemy', 20);
    }

    public function takeTurn(CombatInterface $combat): void
    {
        parent::takeTurn($combat);
        $this->playerArmor[] = $this->player->getArmor();
        $this->playerStates[] = [
            'mana' => $this->player->getManaPoints(),
            'health' => $this->player->getLifePoints(),
            'hand' => $this->player->getHand()->getAll(),
        ];

        if ($this->stunOnFirstTurn && $this->turnsTaken === 1) {
            $this->player->addStatus(new StunStatus());
        }
    }
}
