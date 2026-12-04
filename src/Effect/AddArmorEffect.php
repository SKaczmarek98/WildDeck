<?php

declare(strict_types=1);

namespace WildDeck\Effect;

use WildDeck\Combat\CombatInterface;
use WildDeck\Combatant\CombatantInterface;

final class AddArmorEffect extends AbstractEffect
{
    public function __construct(
        private int $amount,
    ) {
    }

    protected function applyToTarget(
        CombatInterface    $combat,
        CombatantInterface $target
    ): void {
        $target->addArmor($this->amount);
    }
}
