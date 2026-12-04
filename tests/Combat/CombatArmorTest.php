<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combat;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WildDeck\Cards\Card;
use WildDeck\Cards\CardEffect;
use WildDeck\Cards\Deck;
use WildDeck\Combat\Combat;
use WildDeck\Combat\CombatInterface;
use WildDeck\Combat\CombatOutcome;
use WildDeck\Combat\InitiativeResolver;
use WildDeck\Combatant\Enemy\Goblin;
use WildDeck\Combatant\Player;
use WildDeck\Effect\AddArmorEffect;
use WildDeck\Effect\ApplyStatusEffect;
use WildDeck\Status\BurnStatus;
use WildDeck\Status\PoisonStatus;
use WildDeck\Status\StatusInterface;
use WildDeck\Status\StunStatus;
use WildDeck\Target\SelfTargetResolver;
use WildDeck\Tests\Doubles\PlayerObservingEnemy;
use WildDeck\Tests\Doubles\TestEnemy;
use WildDeck\Tests\SequenceDiceRoller;
use WildDeck\Tests\TestHelper;

final class CombatArmorTest extends TestCase
{
    public function testArmorCardGrantsCumulativeArmorAndCompletesItsPlayLifecycle(): void
    {
        $player = new Player('Hero');
        $player->takeDamage(5);
        $enemy = new TestEnemy('Enemy', 20);
        $card = new Card('Reinforce', [
            new CardEffect(new AddArmorEffect(3), new SelfTargetResolver()),
            new CardEffect(new AddArmorEffect(4), new SelfTargetResolver()),
        ], cost: 2);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck($card));

        $combat->playCard($player, $card);

        self::assertSame(7, $player->getArmor());
        self::assertSame(15, $player->getLifePoints());
        self::assertSame(0, $enemy->getArmor());
        self::assertSame(1, $player->getManaPoints());
        self::assertFalse($player->getHand()->contains($card));
    }

    public function testPlayerArmorLastsThroughEnemyAttacksAcrossTheInitiativeWrap(): void
    {
        $player = new Player('Hero');
        $early = new Goblin('Early Goblin', 20, 3);
        $observer = new PlayerObservingEnemy($player);
        $late = new Goblin('Late Goblin', 20, 4);
        $card = new Card('Guard', [
            new CardEffect(new AddArmorEffect(10), new SelfTargetResolver()),
        ]);
        // The Player acts between the observer and the late Goblin.
        $combat = new Combat(
            $player,
            [$early, $observer, $late],
            TestHelper::createDeck($card),
            new InitiativeResolver(new SequenceDiceRoller(5, 20, 18, 1)),
        );

        self::assertSame(17, $player->getLifePoints());
        self::assertSame([0], $observer->playerArmor);

        $combat->playCard($player, $card);
        self::assertSame(10, $player->getArmor());

        $combat->endTurn($player);

        self::assertSame([0, 3], $observer->playerArmor);
        self::assertSame(17, $observer->playerStates[1]['health']);
        self::assertSame(0, $player->getArmor());
        self::assertSame(17, $player->getLifePoints());

        $combat->endTurn($player);

        self::assertSame(10, $player->getLifePoints());
    }

    public function testEnemyArmorAbsorbsCardDamageAndExpiresBeforeItsNextAction(): void
    {
        $player = new Player('Hero');
        $enemy = new class ('Guard', 20) extends TestEnemy {
            /** @var list<int> */
            public array $armorAtActionStart = [];

            public function takeTurn(CombatInterface $combat): void
            {
                parent::takeTurn($combat);
                $this->armorAtActionStart[] = $this->getArmor();

                if ($this->turnsTaken === 1) {
                    $this->addArmor(7);
                }
            }
        };
        $card = TestHelper::createFireballCard();
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck($card));

        $combat->endTurn($player);
        self::assertSame(7, $enemy->getArmor());

        $combat->playCard($player, $card, $enemy);
        self::assertSame(2, $enemy->getArmor());
        self::assertSame(20, $enemy->getLifePoints());

        $combat->endTurn($player);

        self::assertSame([0, 0], $enemy->armorAtActionStart);
        self::assertSame(0, $enemy->getArmor());
    }

    public function testSelfStunLetsArmorResolveBeforeTheEnemyAttacks(): void
    {
        $player = new Player('Hero');
        $goblin = new Goblin('Goblin', 20, 4);
        $observer = new PlayerObservingEnemy($player);
        $card = new Card('Stunning Guard', [
            new CardEffect(new ApplyStatusEffect(new StunStatus()), new SelfTargetResolver()),
            new CardEffect(new AddArmorEffect(6), new SelfTargetResolver()),
        ], cost: 2);
        $nextCard = TestHelper::createFireballCard();
        $combat = new Combat(
            $player,
            [$goblin, $observer],
            new Deck([$card, $nextCard]),
            new InitiativeResolver(new SequenceDiceRoller(20, 10, 1)),
        );

        $combat->playCard($player, $card);

        self::assertSame([2], $observer->playerArmor);
        self::assertSame(20, $observer->playerStates[0]['health']);
        self::assertSame(1, $observer->playerStates[0]['mana']);
        self::assertSame([$nextCard], array_values($observer->playerStates[0]['hand']));
        self::assertSame(0, $player->getArmor());
        self::assertSame(20, $player->getLifePoints());

        $combat->playCard($player, $nextCard, $goblin);

        self::assertSame(15, $goblin->getLifePoints());
        self::assertSame(1, $observer->turnsTaken);
    }

    public function testPoisonAndBurnResolveBeforeArmorExpiresOnAStunnedTurn(): void
    {
        $player = new Player('Hero');
        $enemy = new PlayerObservingEnemy($player, stunOnFirstTurn: true);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck());
        $player->addArmor(8);
        $player->addStatus(new PoisonStatus(2));
        $player->addStatus(new BurnStatus(3, 2));

        $combat->endTurn($player);

        self::assertSame([8, 0], $enemy->playerArmor);
        self::assertSame(20, $enemy->playerStates[0]['health']);
        self::assertSame(14, $enemy->playerStates[1]['health']);
        self::assertSame(10, $player->getLifePoints());
        self::assertSame(0, $player->getArmor());
    }

    #[DataProvider('lethalStatuses')]
    public function testStatusCanKillAnArmoredEnemyBeforeItActs(StatusInterface $status): void
    {
        $player = new Player('Hero');
        $enemy = new TestEnemy('Enemy', 4);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck());
        $enemy->addArmor(8);
        $enemy->addStatus($status);

        $combat->endTurn($player);

        self::assertSame(0, $enemy->getLifePoints());
        self::assertSame(0, $enemy->turnsTaken);
        self::assertSame(CombatOutcome::VICTORY, $combat->getOutcome());
    }

    public static function lethalStatuses(): array
    {
        return [
            'poison deals lethal stack damage' => [new PoisonStatus(4)],
            'burn bonus makes the tick lethal' => [new BurnStatus(3, 1)],
        ];
    }
}
