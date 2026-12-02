<?php

declare(strict_types=1);

namespace WildDeck\Tests\Status;

use PHPUnit\Framework\TestCase;
use WildDeck\Status\StunStatus;
use WildDeck\Tests\Doubles\TestEnemy;

final class StunStatusTest extends TestCase
{
    public function testStunBlocksOneActionAndExpiresWhenConsumed(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $stun = new StunStatus();
        $enemy->addStatus($stun);

        self::assertFalse($stun->isExpired());
        self::assertTrue($enemy->consumeActionBlock());
        self::assertTrue($stun->isExpired());
        self::assertFalse($enemy->consumeActionBlock());
    }

    public function testReapplyingActiveStunStillBlocksOnlyOneAction(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addStatus(new StunStatus());
        $enemy->addStatus(new StunStatus());

        self::assertTrue($enemy->consumeActionBlock());
        self::assertFalse($enemy->consumeActionBlock());
    }

    public function testNewStunAfterConsumptionBlocksOneMoreAction(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addStatus(new StunStatus());
        self::assertTrue($enemy->consumeActionBlock());

        $enemy->addStatus(new StunStatus());

        self::assertTrue($enemy->consumeActionBlock());
        self::assertFalse($enemy->consumeActionBlock());
    }

    public function testProcessingStatusesDoesNotConsumeStun(): void
    {
        $enemy = new TestEnemy('Enemy', 20);
        $enemy->addStatus(new StunStatus());

        $enemy->processStatuses();
        $enemy->processStatuses();

        self::assertTrue($enemy->consumeActionBlock());
        self::assertFalse($enemy->consumeActionBlock());
    }
}
