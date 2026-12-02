<?php

declare(strict_types=1);

namespace WildDeck\Status;

interface ActionBlockingStatusInterface extends StatusInterface
{
    public function consume(): void;
}
