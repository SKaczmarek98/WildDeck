<?php

declare(strict_types=1);

namespace WildDeck\Dice;

final class RandomDiceRoller implements DiceRollerInterface
{
    public function roll(Dice $dice): int
    {
        $result = 0;

        for ($i = 0; $i < $dice->count; $i++) {
            $result += random_int(1, $dice->sides);
        }

        return $result;
    }
}
