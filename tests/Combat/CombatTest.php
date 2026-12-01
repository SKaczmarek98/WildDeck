<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combat;

use PHPUnit\Framework\TestCase;
use WildDeck\Cards\Card;
use WildDeck\Cards\Deck;
use WildDeck\Combat\Exception\CombatantNotInCombatException;
use WildDeck\Combat\Exception\NotEnoughCardsToStartCombatException;
use WildDeck\Combatant\Player;
use WildDeck\Tests\Doubles\TestEnemy;
use WildDeck\Tests\TestHelper;

final class CombatTest extends TestCase
{
    public function testCombatCannotStartWithFewerThanTwoCards(): void
    {
        $this->expectException(NotEnoughCardsToStartCombatException::class);

        TestHelper::createPlayerFirstCombat(new Player('Hero'), [new TestEnemy('Enemy', 20)], new Deck([
            new Card('Only card', []),
        ]));
    }

    public function testTwoCardsAreEnoughForTheStartingHand(): void
    {
        $player = new Player('Hero');
        $deck = TestHelper::createDeck();

        TestHelper::createPlayerFirstCombat($player, [new TestEnemy('Enemy', 20)], $deck);

        self::assertSame(2, $player->getHand()->count());
        foreach ($deck->getAll() as $card) {
            self::assertTrue($player->getHand()->contains($card));
        }
    }

    public function testFirstAndSubsequentPlayerTurnsDrawOneCardAndRestoreMana(): void
    {
        $player = new Player('Hero');
        $player->takeMana(2);
        $enemy = new TestEnemy('Enemy', 20);
        $deck = new Deck([
            new Card('Filler 1', []),
            new Card('Filler 2', []),
            new Card('Filler 3', []),
            new Card('Filler 4', []),
        ]);

        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], $deck);

        self::assertSame(3, $player->getHand()->count());
        self::assertSame(3, $player->getManaPoints());

        $player->takeMana(3);
        $combat->endTurn($player);

        self::assertSame(4, $player->getHand()->count());
        self::assertSame(3, $player->getManaPoints());
    }

    public function testOpponentsAreLivingEnemiesForThePlayerAndThePlayerForAnEnemy(): void
    {
        $player = new Player('Hero');
        $first = new TestEnemy('First', 20);
        $dead = new TestEnemy('Dead', 20);
        $dead->takeDamage(20);
        $last = new TestEnemy('Last', 20);
        $combat = TestHelper::createPlayerFirstCombat($player, [$first, $dead, $last], TestHelper::createDeck());

        self::assertSame([$first, $last], $combat->getOpponentsOf($player));
        self::assertSame([$player], $combat->getOpponentsOf($last));
    }

    public function testGettingOpponentsOfAnOutsiderThrows(): void
    {
        $player = new Player('Hero');
        $enemy = new TestEnemy('Enemy', 20);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck());

        $this->expectException(CombatantNotInCombatException::class);
        $combat->getOpponentsOf(new TestEnemy('Enemy', 20));
    }
}
