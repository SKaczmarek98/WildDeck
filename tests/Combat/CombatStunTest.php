<?php

declare(strict_types=1);

namespace WildDeck\Tests\Combat;

use PHPUnit\Framework\TestCase;
use WildDeck\Cards\Card;
use WildDeck\Cards\CardEffect;
use WildDeck\Cards\Deck;
use WildDeck\Combat\CombatOutcome;
use WildDeck\Combatant\Player;
use WildDeck\Effect\ApplyStatusEffect;
use WildDeck\Effect\DamageEffect;
use WildDeck\Effect\HealEffect;
use WildDeck\Status\BurnStatus;
use WildDeck\Status\PoisonStatus;
use WildDeck\Status\RegenerationStatus;
use WildDeck\Status\StunStatus;
use WildDeck\Target\SelectedOpponentTarget;
use WildDeck\Target\SelfTargetResolver;
use WildDeck\Tests\Doubles\PlayerObservingEnemy;
use WildDeck\Tests\Doubles\TestEnemy;
use WildDeck\Tests\TestHelper;

final class CombatStunTest extends TestCase
{
    public function testStunnedEnemyProcessesPoisonAndSkipsExactlyOneAction(): void
    {
        $player = new Player('Hero');
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addStatus(new PoisonStatus(2));
        $card = new Card('Stun', [
            new CardEffect(new ApplyStatusEffect(new StunStatus()), new SelectedOpponentTarget()),
        ]);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck($card));

        $combat->playCard($player, $card, $enemy);
        $combat->endTurn($player);

        self::assertSame(18, $enemy->getLifePoints());
        self::assertSame(0, $enemy->turnsTaken);

        $combat->endTurn($player);

        self::assertSame(17, $enemy->getLifePoints());
        self::assertSame(1, $enemy->turnsTaken);
        self::assertSame(20, $player->getLifePoints());
    }

    public function testPlayerProcessesStatusesWithoutDrawingOrRestoringManaDuringSkippedTurn(): void
    {
        $player = new Player('Hero');
        $enemy = new PlayerObservingEnemy($player, stunOnFirstTurn: true);
        $deck = new Deck([
            TestHelper::createFireballCard(5, 2),
            TestHelper::createFireballCard(5, 2),
            TestHelper::createFireballCard(5, 2),
            TestHelper::createFireballCard(5, 2),
        ]);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], $deck);
        $player->takeMana(2);
        $player->addStatus(new PoisonStatus(2));
        $player->addStatus(new BurnStatus(3, 1));
        $player->addStatus(new RegenerationStatus(1, 1));
        $handBefore = $player->getHand()->getAll();

        $combat->endTurn($player);

        self::assertSame(2, $enemy->turnsTaken);
        self::assertSame([
            ['mana' => 1, 'health' => 20, 'hand' => $handBefore],
            ['mana' => 1, 'health' => 16, 'hand' => $handBefore],
        ], $enemy->playerStates);
        self::assertSame(15, $player->getLifePoints());
        self::assertSame(3, $player->getManaPoints());
        self::assertSame(4, $player->getHand()->count());

        $combat->playCard($player, $handBefore[0], $enemy);

        self::assertSame(15, $enemy->getLifePoints());
        self::assertSame(1, $player->getManaPoints());
        self::assertSame(2, $enemy->turnsTaken);
    }

    public function testSelfStunEndsTheCurrentTurnAfterAllEffectsAndCardRemoval(): void
    {
        $player = new Player('Hero');
        $player->takeDamage(8);
        $enemy = new PlayerObservingEnemy($player);
        $card = new Card('Stunning Strike', [
            new CardEffect(new DamageEffect(5), new SelectedOpponentTarget()),
            new CardEffect(new ApplyStatusEffect(new StunStatus()), new SelfTargetResolver()),
            new CardEffect(new HealEffect(3), new SelfTargetResolver()),
        ], 2);
        $nextCard = TestHelper::createFireballCard(4, 2);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], new Deck([$card, $nextCard]));

        $combat->playCard($player, $card, $enemy);

        self::assertSame(15, $enemy->getLifePoints());
        self::assertSame(1, $enemy->turnsTaken);
        self::assertSame(1, $enemy->playerStates[0]['mana']);
        self::assertSame(15, $enemy->playerStates[0]['health']);
        self::assertSame([$nextCard], array_values($enemy->playerStates[0]['hand']));
        self::assertFalse($player->getHand()->contains($card));
        self::assertSame(3, $player->getManaPoints());

        $combat->playCard($player, $nextCard, $enemy);

        self::assertSame(11, $enemy->getLifePoints());
        self::assertSame(1, $player->getManaPoints());
        self::assertSame(1, $enemy->turnsTaken);
    }

    public function testRepeatedSelfStunOnOneCardEndsOnlyTheCurrentTurn(): void
    {
        $player = new Player('Hero');
        $enemy = new TestEnemy('Enemy', 20);
        $card = new Card('Double Stun', [
            new CardEffect(new ApplyStatusEffect(new StunStatus()), new SelfTargetResolver()),
            new CardEffect(new ApplyStatusEffect(new StunStatus()), new SelfTargetResolver()),
        ]);
        $nextCard = TestHelper::createFireballCard();
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], new Deck([$card, $nextCard]));

        $combat->playCard($player, $card);

        self::assertSame(1, $enemy->turnsTaken);

        $combat->playCard($player, $nextCard, $enemy);

        self::assertSame(15, $enemy->getLifePoints());
        self::assertSame(1, $enemy->turnsTaken);
    }

    public function testSelfStunDoesNotAdvanceTurnsAfterALethalCard(): void
    {
        $player = new Player('Hero');
        $player->takeDamage(8);
        $player->addStatus(new RegenerationStatus(1, 2));
        $enemy = new TestEnemy('Enemy', 5);
        $card = new Card('Final Strike', [
            new CardEffect(new ApplyStatusEffect(new StunStatus()), new SelfTargetResolver()),
            new CardEffect(new DamageEffect(5), new SelectedOpponentTarget()),
            new CardEffect(new HealEffect(3), new SelfTargetResolver()),
        ], 2);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck($card));

        $combat->playCard($player, $card, $enemy);

        self::assertSame(CombatOutcome::VICTORY, $combat->getOutcome());
        self::assertFalse($enemy->isAlive());
        self::assertSame(0, $enemy->turnsTaken);
        self::assertSame(16, $player->getLifePoints());
        self::assertSame(1, $player->getManaPoints());
        self::assertFalse($player->getHand()->contains($card));
    }

    public function testLethalBurnOnTheLastStunnedEnemyEndsCombatInVictory(): void
    {
        $player = new Player('Hero');
        $enemy = new TestEnemy('Enemy', 2);
        $enemy->addStatus(new StunStatus());
        $enemy->addStatus(new BurnStatus(2, 1));
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck());

        $combat->endTurn($player);

        self::assertFalse($enemy->isAlive());
        self::assertSame(0, $enemy->turnsTaken);
        self::assertSame(CombatOutcome::VICTORY, $combat->getOutcome());
    }

    public function testLethalPoisonOnTheStunnedPlayerEndsCombatInDefeat(): void
    {
        $player = new Player('Hero');
        $player->takeDamage(18);
        $enemy = new PlayerObservingEnemy($player, stunOnFirstTurn: true);
        $combat = TestHelper::createPlayerFirstCombat($player, [$enemy], TestHelper::createDeck());
        $player->addStatus(new PoisonStatus(2));

        $combat->endTurn($player);

        self::assertFalse($player->isAlive());
        self::assertSame(1, $enemy->turnsTaken);
        self::assertSame(CombatOutcome::DEFEAT, $combat->getOutcome());
    }
}
