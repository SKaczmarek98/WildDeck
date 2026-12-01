<?php

declare(strict_types=1);

namespace WildDeck\Combat;

use WildDeck\Combatant\CombatantInterface;
use WildDeck\Dice\Dice;
use WildDeck\Dice\DiceRollerInterface;

class InitiativeResolver
{
    private const string INITIATIVE_DICE = '1k20';

    private const string COMBATANT = 'combatant';
    private const string INITIATIVE = 'initiative';

    public function __construct(
        private readonly DiceRollerInterface $randomDiceRoller,
    ) {
    }

    /**
     * @param CombatantInterface[] $combatants
     * @return CombatantInterface[]
     */
    public function determineTurnOrder(array $combatants): array
    {
        $initiativeCombatants = [];
        $dice = Dice::fromNotation(self::INITIATIVE_DICE);

        foreach ($combatants as $combatant) {
            $initiativeCombatants[] = [
                self::COMBATANT => $combatant,
                self::INITIATIVE => $this->randomDiceRoller->roll($dice)
                                    + $combatant->getInitiativeModifier(),
            ];
        }

        usort(
            $initiativeCombatants,
            static fn(array $a, array $b): int => $b[self::INITIATIVE] <=> $a[self::INITIATIVE]
        );

        return array_map(
            static fn(array $entry): CombatantInterface => $entry[self::COMBATANT],
            $initiativeCombatants
        );
    }
}
