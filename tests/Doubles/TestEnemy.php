<?php

declare(strict_types=1);

namespace WildDeck\Tests\Doubles;

use WildDeck\Combat\CombatInterface;
use WildDeck\Combatant\Enemy;

class TestEnemy extends Enemy
{
    public int $turnsTaken = 0;

    public function takeTurn(CombatInterface $combat): void
    {
        $this->turnsTaken++;
    }
}
