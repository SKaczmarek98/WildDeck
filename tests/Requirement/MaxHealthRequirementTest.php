<?php

declare(strict_types=1);

namespace WildDeck\Tests\Requirement;

use PHPUnit\Framework\TestCase;
use WildDeck\Combatant\Player;
use WildDeck\Requirement\MaxHealthRequirement;
use WildDeck\Tests\Doubles\TestEnemy;
use WildDeck\Tests\TestHelper;

class MaxHealthRequirementTest extends TestCase
{
    public function testMaxHealthRequirementIsSatisfiedAtTheHealthThreshold(): void
    {
        $player = new Player('Hero');
        $enemy = new TestEnemy('Enemy', 20);

        $player->takeDamage(10);

        $requirement = new MaxHealthRequirement(10);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck());

        $result = $requirement->check(
            $combat,
            $player,
        );

        self::assertTrue($result->satisfied);
        self::assertNull($result->reason);
    }

    public function testMaxHealthRequirementReturnsReasonWhenPlayerHasTooMuchHp(): void
    {
        $player = new Player('Hero');
        $enemy = new TestEnemy('Enemy', 20);

        $requirement = new MaxHealthRequirement(10);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck());

        $result = $requirement->check(
            $combat,
            $player,
        );

        self::assertFalse($result->satisfied);
        self::assertSame('MAX_HEALTH_EXCEEDED', $result->reason);
    }
}
