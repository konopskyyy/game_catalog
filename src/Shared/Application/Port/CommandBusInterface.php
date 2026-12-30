<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

interface CommandBusInterface
{
    public function dispatch(object $command): mixed;
}
