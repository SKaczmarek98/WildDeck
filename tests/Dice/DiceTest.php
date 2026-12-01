<?php

declare(strict_types=1);

namespace WildDeck\Tests\Dice;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WildDeck\Dice\Dice;

final class DiceTest extends TestCase
{
    public function testParsesCountAndSidesFromNotation(): void
    {
        $dice = Dice::fromNotation('2k12');

        self::assertSame(2, $dice->count);
        self::assertSame(12, $dice->sides);
    }

    public function testRejectsTrailingTextInNotation(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Dice::fromNotation('1k20 extra');
    }

    #[DataProvider('invalidDiceParameters')]
    public function testRejectsInvalidDiceParameters(int $count, int $sides): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Dice($count, $sides);
    }

    public static function invalidDiceParameters(): array
    {
        return [
            'zero dice' => [0, 20],
            'one-sided die' => [1, 1],
        ];
    }
}
