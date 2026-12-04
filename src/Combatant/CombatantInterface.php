<?php

namespace WildDeck\Combatant;

use WildDeck\Status\StatusInterface;

interface CombatantInterface
{
    public function getName(): string;

    public function getLifePoints(): int;

    public function takeDamage(int $amount, bool $bypassArmor = false): void;

    public function heal(int $amount): void;

    public function isAlive(): bool;

    public function addStatus(StatusInterface $status): void;

    public function processStatuses(): void;

    public function getInitiativeModifier(): int;

    public function consumeActionBlock(): bool;

    public function resetArmor(): void;

    public function addArmor(int $amount): void;

    public function getArmor(): int;

}
