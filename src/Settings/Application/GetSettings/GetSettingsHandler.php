<?php

declare(strict_types=1);

namespace App\Settings\Application\GetSettings;

use App\Settings\Domain\Repository\SettingRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'query.bus')]
final class GetSettingsHandler
{
    public function __construct(private readonly SettingRepositoryInterface $settings)
    {
    }

    public function __invoke(GetSettingsQuery $query): SettingsDto
    {
        return SettingsDto::fromMap($this->settings->all());
    }
}
