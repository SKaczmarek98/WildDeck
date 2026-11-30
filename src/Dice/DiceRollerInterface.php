<?php

namespace WildDeck\Dice;

interface DiceRollerInterface
{
    public function roll(Dice $dice): int;
}
