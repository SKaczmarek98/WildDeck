<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combat;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WildDeck\Cards\Card;
use WildDeck\Cards\Deck;
use WildDeck\Combat\Combat;
use WildDeck\Combat\CombatOutcome;
use WildDeck\Combat\InitiativeResolver;
use WildDeck\Combatant\Enemy;
use WildDeck\Combatant\Player;
use WildDeck\Status\BurnStatus;
use WildDeck\Tests\SequenceDiceRoller;
use WildDeck\Tests\TestHelper;

final class CombatInitiativeTest extends TestCase
{
    #[DataProvider('openingTurns')]
    public function testInitiativeDeterminesWhoActsBeforeTheFirstCardPlay(
        int $playerRoll,
        int $enemyRoll,
        int $expectedPlayerHealth,
    ): void {
        $player = new Player('Hero');
        $enemy = new Enemy('Enemy', 20, 3);
        $card = TestHelper::createFireballCard();
        $resolver = new InitiativeResolver(new SequenceDiceRoller($playerRoll, $enemyRoll));

        $combat = new Combat($player, [$enemy], TestHelper::createDeck($card), $resolver);

        self::assertSame($expectedPlayerHealth, $player->getLifePoints());
        $combat->playCard($player, $card, $enemy);
        self::assertSame(15, $enemy->getLifePoints());
        self::assertSame($expectedPlayerHealth, $player->getLifePoints());
    }

    public static function openingTurns(): array
    {
        return [
            'Player wins initiative' => [20, 1, 20],
            'Enemy wins initiative' => [1, 20, 17],
        ];
    }

    public function testBothEnemiesAttackOnceBeforeTheFirstPlayerTurn(): void
    {
        $player = new Player('Hero');
        $first = new Enemy('First', 20, 2);
        $second = new Enemy('Second', 20, 3);
        $card = TestHelper::createFireballCard();
        $resolver = new InitiativeResolver(new SequenceDiceRoller(1, 19, 20));

        $combat = new Combat($player, [$first, $second], TestHelper::createDeck($card), $resolver);

        self::assertSame(15, $player->getLifePoints());
        $combat->playCard($player, $card, $first);
        self::assertSame(15, $first->getLifePoints());
    }

    public function testTurnOrderStaysFixedWithoutRollingAgain(): void
    {
        $player = new class ('Hero') extends Player {
            /** @var list<int> */
            public array $damageTaken = [];

            public function takeDamage(int $amount): void
            {
                parent::takeDamage($amount);
                $this->damageTaken[] = $amount;
            }
        };
        $early = new Enemy('Early', 20, 2);
        $late = new Enemy('Late', 20, 3);
        $roller = new SequenceDiceRoller(5, 1, 20);
        $combat = new Combat(
            $player,
            [$late, $early],
            TestHelper::createDeck(),
            new InitiativeResolver($roller),
        );

        self::assertSame([2], $player->damageTaken);
        self::assertCount(3, $roller->requests);

        $combat->endTurn($player);
        self::assertSame([2, 3, 2], $player->damageTaken);

        $combat->endTurn($player);
        self::assertSame([2, 3, 2, 3, 2], $player->damageTaken);
        self::assertCount(3, $roller->requests);
    }

    public function testLethalOpeningAttackPreventsAnyLaterTurns(): void
    {
        $player = new Player('Hero');
        $player->takeMana(2);
        $lethal = new Enemy('Lethal', 20, 20);
        $later = new Enemy('Later', 20, 3);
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
        self::assertSame(2, $player->getHand()->count());
        self::assertSame(1, $player->getManaPoints());
    }
}
