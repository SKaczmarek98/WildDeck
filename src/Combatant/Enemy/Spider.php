<?php

declare(strict_types=1);

namespace WildDeck\Combatant\Enemy;

use WildDeck\Combat\CombatInterface;
use WildDeck\Combatant\Enemy;
use WildDeck\Effect\ApplyStatusEffect;
use WildDeck\Status\PoisonStatus;

class Spider extends Enemy
{
    public function takeTurn(CombatInterface $combat): void
    {
        (new ApplyStatusEffect(new PoisonStatus(1)))->apply(
            $combat,
            $combat->getOpponentsOf($this)
        );
    }
}
