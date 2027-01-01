<?php

declare(strict_types=1);

namespace App\Settings\Domain\Repository;

use App\Settings\Domain\Entity\Setting;

interface SettingRepositoryInterface
{
    /**
     * @return array<string, string>
     */
    public function all(): array;

    public function findByKey(string $key): ?Setting;

    public function save(Setting $setting): void;

    public function remove(Setting $setting): void;
}
