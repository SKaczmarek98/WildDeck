<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combatant\Enemy;

use PHPUnit\Framework\TestCase;
use WildDeck\Combat\CombatOutcome;
use WildDeck\Combat\Exception\CombatAlreadyEndedException;
use WildDeck\Combatant\Enemy\Goblin;
use WildDeck\Combatant\Player;
use WildDeck\Tests\Doubles\TestEnemy;
use WildDeck\Tests\TestHelper;

final class GoblinTest extends TestCase
{
    public function testScheduledTurnDealsConfiguredDamageToThePlayer(): void
    {
        $player = new Player('Hero');
        $goblin = new Goblin('Goblin', 20, 4);
        $combat = TestHelper::createPlayerFirstCombat($player, [$goblin], TestHelper::createDeck());

        self::assertSame(20, $player->getLifePoints());
        $combat->endTurn($player);
        self::assertSame(16, $player->getLifePoints());
    }

    public function testGoblinKilledBeforeItsTurnDoesNotAttack(): void
    {
        $player = new Player('Hero');
        $goblin = new Goblin('Goblin', 5, 4);
        $survivor = new TestEnemy('Survivor', 20);
        $card = TestHelper::createFireballCard();
        $combat = TestHelper::createPlayerFirstCombat($player, [$goblin, $survivor], TestHelper::createDeck($card));

        $combat->playCard($player, $card, $goblin);
        $combat->endTurn($player);

        self::assertFalse($goblin->isAlive());
        self::assertFalse($combat->isEnded());
        self::assertSame(20, $player->getLifePoints());
    }

    public function testGoblinDoesNotAttackAfterCombatEnds(): void
    {
        $player = new Player('Hero');
        $goblin = new Goblin('Goblin', 5, 4);
        $card = TestHelper::createFireballCard();
        $combat = TestHelper::createPlayerFirstCombat($player, [$goblin], TestHelper::createDeck($card));

        $combat->endTurn($player);
        $combat->playCard($player, $card, $goblin);
        self::assertSame(CombatOutcome::VICTORY, $combat->getOutcome());

        $this->expectException(CombatAlreadyEndedException::class);
        try {
            $combat->endTurn($player);
        } finally {
            self::assertSame(16, $player->getLifePoints());
        }
    }
}
