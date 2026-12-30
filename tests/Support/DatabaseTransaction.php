<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\ORM\EntityManagerInterface;

/**
 * Rolls back what a test writes, so that the fixtures stay the same for every test.
 */
trait DatabaseTransaction
{
    private function beginTransaction(): void
    {
        static::getContainer()->get(EntityManagerInterface::class)->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (static::$booted) {
            $connection = static::getContainer()->get(EntityManagerInterface::class)->getConnection();
            while ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
        }

        parent::tearDown();
    }
}
