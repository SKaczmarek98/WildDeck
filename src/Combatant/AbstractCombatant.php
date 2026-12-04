<?php

declare(strict_types=1);

namespace WildDeck\Combatant;

use InvalidArgumentException;
use WildDeck\Status\ActionBlockingStatusInterface;
use WildDeck\Status\StatusInterface;

abstract class AbstractCombatant implements CombatantInterface
{
    protected const int MIN_LIFE_POINTS = 0;
    protected const int INITIATIVE = 0;
    protected const int MIN_ARMOR_POINTS = 0;

    protected string $name;
    protected int $lifePoints;
    protected int $maxLifePoints;
    protected int $armor;

    /** @var StatusInterface[] */
    protected array $statuses = [];


    public function __construct(
        string $name,
        int    $maxLifePoints
    ) {
        $this->name = $name;
        $this->lifePoints = $maxLifePoints;
        $this->maxLifePoints = $maxLifePoints;
        $this->armor = static::MIN_ARMOR_POINTS;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLifePoints(): int
    {
        return $this->lifePoints;
    }

    public function takeDamage(
        int  $amount,
        bool $bypassArmor = false
    ): void {
        if ($amount < 0) {
            throw new InvalidArgumentException();
        }

        if (!$bypassArmor) {
            $absorbed = min($this->armor, $amount);

            $this->armor -= $absorbed;
            $amount -= $absorbed;
        }


        $this->lifePoints = max(
            static::MIN_LIFE_POINTS,
            $this->lifePoints - $amount,
        );
    }

    public function heal(int $amount): void
    {
        if ($amount < 0) {
            throw new InvalidArgumentException();
        }

        $this->lifePoints = min(
            $this->maxLifePoints,
            $this->lifePoints + $amount,
        );
    }

    public function isAlive(): bool
    {
        return $this->lifePoints > 0;
    }

    public function addStatus(StatusInterface $status): void
    {
        foreach ($this->statuses as $existingStatus) {
            if ($existingStatus->tryStack($status)) {
                return;
            }
        }

        $this->statuses[] = $status;
    }

    public function processStatuses(): void
    {
        foreach ($this->statuses as $index => $status) {
            $status->onTurnStart($this);

            if ($status->isExpired()) {
                unset($this->statuses[$index]);
            }
        }
    }

    public function getInitiativeModifier(): int
    {
        return static::INITIATIVE;
    }

    public function consumeActionBlock(): bool
    {
        foreach ($this->statuses as $index => $status) {
            if (!$status instanceof ActionBlockingStatusInterface) {
                continue;
            }

            $status->consume();

            if ($status->isExpired()) {
                unset($this->statuses[$index]);
            }

            return true;
        }

        return false;
    }

    public function addArmor(int $amount): void
    {
        if ($amount < 0) {
            throw new InvalidArgumentException();
        }

        $this->armor += $amount;
    }

    public function resetArmor(): void
    {
        $this->armor = self::MIN_ARMOR_POINTS;
    }

    public function getArmor(): int
    {
        return $this->armor;
    }
}
