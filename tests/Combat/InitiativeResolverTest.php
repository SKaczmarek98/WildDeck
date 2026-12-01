<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combat;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WildDeck\Combat\InitiativeResolver;
use WildDeck\Tests\Doubles\TestEnemy;
use WildDeck\Tests\SequenceDiceRoller;

final class InitiativeResolverTest extends TestCase
{
    public static function turnOrders(): array
    {
        return [
            'descending initiative'                            => [[4, 19, 16], [0, 0, 0], [1, 2, 0]],
            'positive and negative modifiers change the order' => [[3, 9, 6], [5, -4, 0], [0, 2, 1]],
            'equal totals preserve participant order'          => [[3, 16, 8], [5, 0, 0], [1, 0, 2]],
        ];
    }

    #[DataProvider('turnOrders')]
    public function testOrdersTheOriginalCombatantsByInitiative(array $rolls, array $modifiers, array $expectedOrder): void
    {
        $combatants = [];
        foreach (['Zebra', 'Mango', 'Apple'] as $index => $name) {
            $combatants[] = new class ($name, $modifiers[$index]) extends TestEnemy {
                public function __construct(string $name, private readonly int $modifier)
                {
                    parent::__construct($name, 20);
                }

                public function getInitiativeModifier(): int
                {
                    return $this->modifier;
                }
            };
        }

        $resolver = new InitiativeResolver(new SequenceDiceRoller(...$rolls));

        self::assertSame(
            array_map(static fn(int $index): TestEnemy => $combatants[$index], $expectedOrder),
            $resolver->determineTurnOrder($combatants),
        );
    }

    public function testRollsOneD20PerCombatant(): void
    {
        $roller = new SequenceDiceRoller(3, 7, 20);
        $resolver = new InitiativeResolver($roller);
        $combatants = [
            new TestEnemy('First', 20),
            new TestEnemy('Second', 20),
            new TestEnemy('Third', 20),
        ];

        $resolver->determineTurnOrder($combatants);

        self::assertCount(count($combatants), $roller->requests);
        foreach ($roller->requests as $dice) {
            self::assertSame(1, $dice->count);
            self::assertSame(20, $dice->sides);
        }
    }
}
