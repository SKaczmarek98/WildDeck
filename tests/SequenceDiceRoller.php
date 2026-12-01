<?php

declare(strict_types=1);

namespace WildDeck\Tests;

use LogicException;
use WildDeck\Dice\Dice;
use WildDeck\Dice\DiceRollerInterface;

final class SequenceDiceRoller implements DiceRollerInterface
{
    /** @var list<Dice> */
    public array $requests = [];

    /** @var list<int> */
    private readonly array $results;

    public function __construct(int ...$results)
    {
        $this->results = $results;
    }

    public function roll(Dice $dice): int
    {
        $index = count($this->requests);
        $this->requests[] = $dice;

        return $this->results[$index] ?? throw new LogicException('Unexpected initiative roll.');
    }
}
