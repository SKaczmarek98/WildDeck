<?php

declare(strict_types=1);

namespace WildDeck\Tests\Status;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WildDeck\Status\BurnStatus;
use WildDeck\Status\PoisonStatus;
use WildDeck\Tests\Doubles\TestEnemy;

final class StatusArmorTest extends TestCase
{
    public function testPoisonDamageDecreasesAndExpiresWithoutConsumingArmor(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addArmor(8);
        $enemy->addStatus(new PoisonStatus(3));

        foreach ([17, 15, 14, 14] as $expectedHealth) {
            $enemy->processStatuses();

            self::assertSame($expectedHealth, $enemy->getLifePoints());
            self::assertSame(8, $enemy->getArmor());
        }
    }

    #[DataProvider('burnDamageCases')]
    public function testBurnUsesArmorPresenceToDetermineDamage(int $armor, int $expectedHealth): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addArmor($armor);
        $enemy->addStatus(new BurnStatus(3, 1));

        $enemy->processStatuses();

        self::assertSame($expectedHealth, $enemy->getLifePoints());
        self::assertSame($armor, $enemy->getArmor());
    }

    public static function burnDamageCases(): array
    {
        return [
            'no armor takes base damage' => [0, 17],
            'one armor triggers the truncated bonus' => [1, 16],
            'more armor gives the same bonus' => [8, 16],
        ];
    }

    public function testStackedBurnExtendsDurationWithFixedArmoredDamage(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addArmor(8);
        $enemy->addStatus(new BurnStatus(2, 2));

        $enemy->processStatuses();
        self::assertSame(17, $enemy->getLifePoints());
        self::assertSame(8, $enemy->getArmor());

        $enemy->addStatus(new BurnStatus(5, 2));

        foreach ([14, 11, 8, 8] as $expectedHealth) {
            $enemy->processStatuses();

            self::assertSame($expectedHealth, $enemy->getLifePoints());
            self::assertSame(8, $enemy->getArmor());
        }
    }
}
