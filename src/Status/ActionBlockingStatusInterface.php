<?php

namespace WildDeck\Status;

interface ActionBlockingStatusInterface extends StatusInterface
{
    public function consume(): void;
}
