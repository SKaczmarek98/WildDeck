<?php

declare(strict_types=1);

namespace WildDeck\Status;

use WildDeck\Combatant\CombatantInterface;

class StunStatus implements ActionBlockingStatusInterface
{
    private bool $consumed;

    public function __construct()
    {
        $this->consumed = false;
    }


    public function tryStack(StatusInterface $status): bool
    {
        return $status instanceof self;
    }

    public function consume(): void
    {
        $this->consumed = true;
    }

    public function onTurnStart(CombatantInterface $combatant): void
    {
    }

    public function isExpired(): bool
    {
        return $this->consumed;
    }
}
