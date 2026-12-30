<?php

declare(strict_types=1);

namespace App\Catalog\Game\Presentation\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Runs a write operation and reports its errors.
 */
final class GameCommandSupport
{
    public static function run(SymfonyStyle $io, \Closure $operation): int
    {
        try {
            $io->success($operation());
        } catch (ValidationFailedException $e) {
            foreach ($e->getViolations() as $violation) {
                $io->error(\sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage()));
            }

            return Command::FAILURE;
        } catch (\DomainException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
