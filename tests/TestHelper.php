<?php

declare(strict_types=1);

namespace WildDeck\Tests;

use WildDeck\Cards\Card;
use WildDeck\Cards\CardEffect;
use WildDeck\Cards\Deck;
use WildDeck\Combat\Combat;
use WildDeck\Combat\InitiativeResolver;
use WildDeck\Combatant\Enemy;
use WildDeck\Combatant\Player;
use WildDeck\Effect\DamageEffect;
use WildDeck\Target\SelectedOpponentTarget;

final class TestHelper
{
    /** @param list<Enemy> $enemies */
    public static function createPlayerFirstCombat(Player $player, array $enemies, Deck $deck): Combat
    {
        $roller = new SequenceDiceRoller(20, ...array_fill(0, count($enemies), 1));

        return new Combat($player, $enemies, $deck, new InitiativeResolver($roller));
    }

    // Every card in this deck fits in the initial hand, regardless of shuffle.
    public static function createDeck(?Card $card = null): Deck
    {
        return new Deck([
            $card ?? new Card('Filler 1', []),
            new Card('Filler 2', []),
        ]);
    }

    public static function createFireballCard(int $amount = 5, int $cost = 0): Card
    {
        return new Card('Fireball', [
            new CardEffect(new DamageEffect($amount), new SelectedOpponentTarget()),
        ], $cost);
    }
}
