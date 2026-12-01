<?php

declare(strict_types=1);

namespace WildDeck\Combatant;

use WildDeck\Combat\CombatInterface;

abstract class Enemy extends AbstractCombatant
{
    abstract public function takeTurn(CombatInterface $combat): void;

}
