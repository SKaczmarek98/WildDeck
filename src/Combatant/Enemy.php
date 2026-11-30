<?php

declare(strict_types=1);

namespace WildDeck\Combatant;

class Enemy extends AbstractCombatant
{
    private const int INITIATIVE = 0;

    public function __construct(
        string      $name,
        int         $maxLifePoints,
        private int $attackDamage,
    ) {
        parent::__construct($name, $maxLifePoints);
    }

    public function attack(CombatantInterface $target): void
    {
        $target->takeDamage($this->attackDamage);
    }

    public function getInitiativeModifier(): int
    {
        return self::INITIATIVE;
    }


}
