<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combatant\Enemy;

use PHPUnit\Framework\TestCase;
use WildDeck\Combat\Combat;
use WildDeck\Combat\InitiativeResolver;
use WildDeck\Combatant\Enemy\Spider;
use WildDeck\Combatant\Player;
use WildDeck\Tests\Doubles\TestEnemy;
use WildDeck\Tests\SequenceDiceRoller;
use WildDeck\Tests\TestHelper;

final class SpiderTest extends TestCase
{
    public function testApplyingPoisonDoesNotDealImmediateDamage(): void
    {
        $player = new Player('Hero');
        $spider = new Spider('Spider', 20);
        $combat = TestHelper::createPlayerFirstCombat($player, [$spider], TestHelper::createDeck());

        $spider->takeTurn($combat);

        self::assertSame(20, $player->getLifePoints());
        $player->processStatuses();
        self::assertSame(19, $player->getLifePoints());
    }

    public function testOpeningTurnPoisonsThePlayerForExactlyOnePlayerTurn(): void
    {
        $player = new Player('Hero');
        $spider = new Spider('Spider', 5);
        $survivor = new TestEnemy('Survivor', 20);
        $card = TestHelper::createFireballCard();
        $resolver = new InitiativeResolver(new SequenceDiceRoller(1, 20, 1));
        $combat = new Combat($player, [$spider, $survivor], TestHelper::createDeck($card), $resolver);

        self::assertSame(19, $player->getLifePoints());

        $combat->playCard($player, $card, $spider);
        $combat->endTurn($player);

        self::assertFalse($spider->isAlive());
        self::assertFalse($combat->isEnded());
        self::assertSame(19, $player->getLifePoints());

        $combat->endTurn($player);
        self::assertSame(19, $player->getLifePoints());
    }

    public function testSpiderKilledBeforeItsTurnDoesNotPoisonThePlayer(): void
    {
        $player = new Player('Hero');
        $spider = new Spider('Spider', 5);
        $survivor = new TestEnemy('Survivor', 20);
        $card = TestHelper::createFireballCard();
        $combat = TestHelper::createPlayerFirstCombat($player, [$spider, $survivor], TestHelper::createDeck($card));

        $combat->playCard($player, $card, $spider);
        $combat->endTurn($player);

        self::assertFalse($spider->isAlive());
        self::assertFalse($combat->isEnded());
        self::assertSame(20, $player->getLifePoints());
    }
}
