<?php

declare(strict_types=1);

namespace WildDeck\Status;

use WildDeck\Combatant\CombatantInterface;

final class BurnStatus extends AbstractStatus
{
    public function __construct(
        private int $damage,
        int         $duration,
    ) {
        parent::__construct($duration);
    }

    protected function applyEffect(CombatantInterface $combatant): void
    {
        $damage = $this->damage;

        if ($combatant->getArmor() > 0) {
            $damage += $damage/2;
        }

        $combatant->takeDamage(
                         (int) $damage,
            bypassArmor: true
        );
    }

}
