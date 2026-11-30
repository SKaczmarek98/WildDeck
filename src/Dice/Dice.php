<?php

declare(strict_types=1);

namespace WildDeck\Dice;

use InvalidArgumentException;

final readonly class Dice
{
    public function __construct(
        public int $count,
        public int $sides,
    ) {
        if ($count < 1 || $sides < 2) {
            throw new InvalidArgumentException('Invalid dice');
        }
    }

    public static function fromNotation(string $notation): self
    {
        if (!preg_match('/^([1-9]\d*)k([1-9]\d*)$/iD', $notation, $matches)) {
            throw new InvalidArgumentException('Invalid dice notation');
        }

        return new self(
            count: (int)$matches[1],
            sides: (int)$matches[2],
        );
    }
}
