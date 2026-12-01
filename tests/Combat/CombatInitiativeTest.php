<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combat;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WildDeck\Cards\Card;
use WildDeck\Cards\Deck;
use WildDeck\Combat\Combat;
use WildDeck\Combat\CombatInterface;
use WildDeck\Combat\CombatOutcome;
use WildDeck\Combat\InitiativeResolver;
use WildDeck\Combatant\Enemy\Goblin;
use WildDeck\Combatant\Player;
use WildDeck\Status\BurnStatus;
use WildDeck\Tests\Doubles\TestEnemy;
use WildDeck\Tests\SequenceDiceRoller;
use WildDeck\Tests\TestHelper;

final class CombatInitiativeTest extends TestCase
{
    #[DataProvider('openingTurns')]
    public function testInitiativeDeterminesWhoActsBeforeTheFirstCardPlay(
        int $playerRoll,
        int $enemyRoll,
        int $expectedEnemyTurns,
    ): void {
        $player = new Player('Hero');
        $enemy = new TestEnemy('Enemy', 20);
        $card = TestHelper::createFireballCard();
        $resolver = new InitiativeResolver(new SequenceDiceRoller($playerRoll, $enemyRoll));

        $combat = new Combat($player, [$enemy], TestHelper::createDeck($card), $resolver);

        self::assertSame($expectedEnemyTurns, $enemy->turnsTaken);
        $combat->playCard($player, $card, $enemy);
        self::assertSame(15, $enemy->getLifePoints());
        self::assertSame($expectedEnemyTurns, $enemy->turnsTaken);
    }

    public static function openingTurns(): array
    {
        return [
            'Player wins initiative' => [20, 1, 0],
            'Enemy wins initiative' => [1, 20, 1],
        ];
    }

    public function testBothEnemiesActOnceBeforeTheFirstPlayerTurn(): void
    {
        $player = new Player('Hero');
        $first = new TestEnemy('First', 20);
        $second = new TestEnemy('Second', 20);
        $card = TestHelper::createFireballCard();
        $resolver = new InitiativeResolver(new SequenceDiceRoller(1, 19, 20));

        $combat = new Combat($player, [$first, $second], TestHelper::createDeck($card), $resolver);

        self::assertSame(1, $first->turnsTaken);
        self::assertSame(1, $second->turnsTaken);
        $combat->playCard($player, $card, $first);
        self::assertSame(15, $first->getLifePoints());
    }

    public function testTurnOrderStaysFixedWithoutRollingAgain(): void
    {
        $player = new Player('Hero');
        $early = new TestEnemy('Early', 20);
        $late = new class ($early) extends TestEnemy {
            /** @var list<int> */
            public array $earlyTurnsAtStart = [];

            public function __construct(private readonly TestEnemy $early)
            {
                parent::__construct('Late', 20);
            }

            public function takeTurn(CombatInterface $combat): void
            {
                parent::takeTurn($combat);
                $this->earlyTurnsAtStart[] = $this->early->turnsTaken;
            }
        };
        $roller = new SequenceDiceRoller(5, 1, 20);
        $combat = new Combat(
            $player,
            [$late, $early],
            TestHelper::createDeck(),
            new InitiativeResolver($roller),
        );

        self::assertSame(1, $early->turnsTaken);
        self::assertSame([], $late->earlyTurnsAtStart);
        self::assertCount(3, $roller->requests);

        $combat->endTurn($player);
        self::assertSame(2, $early->turnsTaken);
        self::assertSame([1], $late->earlyTurnsAtStart);

        $combat->endTurn($player);
        self::assertSame(3, $early->turnsTaken);
        self::assertSame([1, 2], $late->earlyTurnsAtStart);
        self::assertCount(3, $roller->requests);
    }

    public function testLethalOpeningAttackPreventsAnyLaterTurns(): void
    {
        $player = new Player('Hero');
        $player->takeMana(2);
        $lethal = new Goblin('Lethal', 20, 20);
        $later = new TestEnemy('Later', 20);
        $later->addStatus(new BurnStatus(1, 1));
        $deck = new Deck([
            new Card('Filler 1', []),
            new Card('Filler 2', []),
            new Card('Filler 3', []),
        ]);
        $resolver = new InitiativeResolver(new SequenceDiceRoller(1, 20, 19));

        $combat = new Combat($player, [$lethal, $later], $deck, $resolver);

        self::assertSame(CombatOutcome::DEFEAT, $combat->getOutcome());
        self::assertSame(0, $player->getLifePoints());
        self::assertSame(20, $later->getLifePoints());
        self::assertSame(0, $later->turnsTaken);
        self::assertSame(2, $player->getHand()->count());
        self::assertSame(1, $player->getManaPoints());
    }
}
