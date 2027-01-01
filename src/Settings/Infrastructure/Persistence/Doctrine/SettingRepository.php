<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Persistence\Doctrine;

use App\Settings\Domain\Entity\Setting;
use App\Settings\Domain\Repository\SettingRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Setting>
 */
class SettingRepository extends ServiceEntityRepository implements SettingRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Setting::class);
    }

    #[\Override]
    public function all(): array
    {
        $values = [];
        foreach ($this->findAll() as $setting) {
            $values[$setting->getKey()] = $setting->getValue();
        }

        return $values;
    }

    #[\Override]
    public function findByKey(string $key): ?Setting
    {
        return $this->findOneBy(['key' => $key]);
    }

    #[\Override]
    public function save(Setting $setting): void
    {
        $this->getEntityManager()->persist($setting);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function remove(Setting $setting): void
    {
        $this->getEntityManager()->remove($setting);
        $this->getEntityManager()->flush();
    }
}
