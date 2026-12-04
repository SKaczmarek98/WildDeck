<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combatant;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WildDeck\Combatant\Player;
use WildDeck\Tests\Doubles\TestEnemy;

final class ArmorTest extends TestCase
{
    public function testCombatantsStartWithoutArmor(): void
    {
        self::assertSame(0, new Player('Hero')->getArmor());
        self::assertSame(0, new TestEnemy('Enemy', 20)->getArmor());
    }

    public function testArmorGrantsAccumulateWithoutHealing(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->takeDamage(5);

        $enemy->addArmor(3);
        self::assertSame(3, $enemy->getArmor());

        $enemy->addArmor(4);
        self::assertSame(7, $enemy->getArmor());
        self::assertSame(15, $enemy->getLifePoints());
    }

    public function testNegativeArmorGrantIsRejected(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addArmor(3);

        $this->expectException(InvalidArgumentException::class);
        $enemy->addArmor(-1);
    }

    #[DataProvider('ordinaryDamageCases')]
    public function testOrdinaryDamageConsumesArmorBeforeHealth(
        int $armor,
        int $damage,
        int $expectedArmor,
        int $expectedHealth,
    ): void {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addArmor($armor);

        $enemy->takeDamage($damage);

        self::assertSame($expectedArmor, $enemy->getArmor());
        self::assertSame($expectedHealth, $enemy->getLifePoints());
    }

    public static function ordinaryDamageCases(): array
    {
        return [
            'partial absorption uses only the required armor' => [5, 3, 2, 20],
            'exact absorption consumes all armor' => [5, 5, 0, 20],
            'excess damage carries over to health' => [5, 8, 0, 17],
            'unarmored combatant takes full damage' => [0, 8, 0, 12],
            'overkill clamps both resources at zero' => [5, 30, 0, 0],
        ];
    }

    public function testBypassingArmorDamagesHealthWithoutConsumingArmor(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addArmor(5);

        $enemy->takeDamage(3, bypassArmor: true);

        self::assertSame(17, $enemy->getLifePoints());
        self::assertSame(5, $enemy->getArmor());
    }

    public function testResetRemovesRemainingArmor(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addArmor(5);
        $enemy->takeDamage(2);

        $enemy->resetArmor();

        self::assertSame(0, $enemy->getArmor());
        self::assertSame(20, $enemy->getLifePoints());
    }
}
