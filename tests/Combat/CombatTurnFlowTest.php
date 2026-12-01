<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combat;

use PHPUnit\Framework\TestCase;
use WildDeck\Cards\Card;
use WildDeck\Cards\Deck;
use WildDeck\Combat\CombatOutcome;
use WildDeck\Combatant\Enemy\Goblin;
use WildDeck\Combatant\Player;
use WildDeck\Status\BurnStatus;
use WildDeck\Tests\Doubles\TestEnemy;
use WildDeck\Tests\TestHelper;

final class CombatTurnFlowTest extends TestCase
{
    public function testEachEnemyActsOnceBeforeThePlayerCanPlayAgain(): void
    {
        $player = new Player('Hero');
        $first = new TestEnemy('First', 20);
        $second = new TestEnemy('Second', 20);
        $card = TestHelper::createFireballCard();
        $combat = TestHelper::createPlayerFirstCombat($player, [$first, $second], TestHelper::createDeck($card));

        self::assertSame(0, $first->turnsTaken);
        self::assertSame(0, $second->turnsTaken);

        $combat->endTurn($player);

        self::assertSame(1, $first->turnsTaken);
        self::assertSame(1, $second->turnsTaken);

        $combat->playCard($player, $card, $first);

        self::assertSame(15, $first->getLifePoints());
    }

    public function testDeadEnemyIsSkipped(): void
    {
        $player = new Player('Hero');
        $dead = new TestEnemy('Dead', 5);
        $living = new TestEnemy('Living', 20);
        $card = TestHelper::createFireballCard();
        $combat = TestHelper::createPlayerFirstCombat($player, [$dead, $living], TestHelper::createDeck($card));
        $combat->playCard($player, $card, $dead);

        $combat->endTurn($player);

        self::assertSame(0, $dead->turnsTaken);
        self::assertSame(1, $living->turnsTaken);
        self::assertFalse($combat->isEnded());
    }

    public function testEnemyKilledByStatusAtTurnStartDoesNotAct(): void
    {
        $player = new Player('Hero');
        $first = new TestEnemy('First', 2);
        $second = new TestEnemy('Second', 20);
        $card = TestHelper::createFireballCard();
        $combat = TestHelper::createPlayerFirstCombat($player, [$first, $second], TestHelper::createDeck($card));
        $first->addStatus(new BurnStatus(2, 1));

        $combat->endTurn($player);

        self::assertFalse($first->isAlive());
        self::assertSame(0, $first->turnsTaken);
        self::assertSame(1, $second->turnsTaken);
        self::assertFalse($combat->isEnded());

        $combat->playCard($player, $card, $second);

        self::assertSame(15, $second->getLifePoints());
    }

    public function testKillingTheFinalLivingEnemyEndsCombatInVictory(): void
    {
        $player = new Player('Hero');
        $first = new TestEnemy('First', 3);
        $last = new TestEnemy('Last', 3);
        $firstStrike = TestHelper::createFireballCard(3);
        $lastStrike = TestHelper::createFireballCard(3);
        $combat = TestHelper::createPlayerFirstCombat($player, [$first, $last], new Deck([$firstStrike, $lastStrike]));

        $combat->playCard($player, $firstStrike, $first);

        self::assertFalse($combat->isEnded());
        self::assertNull($combat->getOutcome());

        $combat->playCard($player, $lastStrike, $last);

        self::assertFalse($last->isAlive());
        self::assertTrue($combat->isEnded());
        self::assertSame(CombatOutcome::VICTORY, $combat->getOutcome());
    }

    public function testLethalStatusOnTheFinalEnemyEndsCombatBeforeItActs(): void
    {
        $player = new Player('Hero');
        $enemy = new TestEnemy('Enemy', 2);
        $enemy->addStatus(new BurnStatus(2, 1));
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck());

        $combat->endTurn($player);

        self::assertFalse($enemy->isAlive());
        self::assertSame(0, $enemy->turnsTaken);
        self::assertTrue($combat->isEnded());
        self::assertSame(CombatOutcome::VICTORY, $combat->getOutcome());
    }

    public function testLethalStatusOnThePlayerEndsCombatBeforeDrawingOrRestoringMana(): void
    {
        $player = new Player('Hero');
        $player->takeDamage(18);
        $enemy = new TestEnemy('Enemy', 20);
        $deck = new Deck([
            new Card('Filler 1', []),
            new Card('Filler 2', []),
            new Card('Filler 3', []),
            new Card('Filler 4', []),
        ]);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], $deck);
        $player->takeMana(2);
        $player->addStatus(new BurnStatus(2, 1));
        $handBefore = $player->getHand()->getAll();

        $combat->endTurn($player);

        self::assertFalse($player->isAlive());
        self::assertTrue($combat->isEnded());
        self::assertSame(CombatOutcome::DEFEAT, $combat->getOutcome());
        self::assertSame(1, $enemy->turnsTaken);
        self::assertSame($handBefore, $player->getHand()->getAll());
        self::assertSame(1, $player->getManaPoints());
    }

    public function testLethalEnemyAttackEndsCombatBeforeTheNextEnemyTurn(): void
    {
        $player = new Player('Hero');
        $player->takeDamage(18);
        $first = new Goblin('First', 20, 2);
        $second = new TestEnemy('Second', 20);
        $second->addStatus(new BurnStatus(1, 1));
        $combat = TestHelper::createPlayerFirstCombat($player, [$first, $second], TestHelper::createDeck());

        $combat->endTurn($player);

        self::assertSame(0, $player->getLifePoints());
        // The Player's health is capped at zero, so check for a second turn via Burn.
        self::assertSame(20, $second->getLifePoints());
        self::assertSame(0, $second->turnsTaken);
        self::assertTrue($combat->isEnded());
        self::assertSame(CombatOutcome::DEFEAT, $combat->getOutcome());
    }
}
