<?php

declare(strict_types=1);

namespace WildDeck\Combatant\Enemy;

use WildDeck\Combat\CombatInterface;
use WildDeck\Combatant\Enemy;

class Goblin extends Enemy
{
    public function __construct(
        string      $name,
        int         $maxLifePoints,
        private int $attackDamage,
    ) {
        parent::__construct($name, $maxLifePoints);
    }

    public function takeTurn(CombatInterface $combat): void
    {
        foreach ($combat->getOpponentsOf($this) as $opponent) {
            $opponent->takeDamage($this->attackDamage);
        }
    }
}
