<?php

declare(strict_types=1);

namespace App\Settings\Application\UpdateSettings;

use App\Settings\Domain\Entity\Setting;
use App\Settings\Domain\Repository\SettingRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class UpdateSettingsHandler
{
    public function __construct(private readonly SettingRepositoryInterface $settings)
    {
    }

    public function __invoke(UpdateSettingsCommand $command): void
    {
        $values = [
            Setting::GA4_ID => $command->ga4Id,
            Setting::GTM_ID => $command->gtmId,
            Setting::META_PIXEL_ID => $command->metaPixelId,
            Setting::HOTJAR_ID => $command->hotjarId,
            Setting::CLARITY_ID => $command->clarityId,
            Setting::GOOGLE_SITE_VERIFICATION => $command->googleSiteVerification,
            Setting::PATRONITE_URL => $command->patroniteUrl,
        ];

        foreach ($values as $key => $value) {
            $setting = $this->settings->findByKey($key);
            if ('' === $value) {
                if (null !== $setting) {
                    $this->settings->remove($setting);
                }
                continue;
            }

            if (null === $setting) {
                $this->settings->save(new Setting($key, $value));
                continue;
            }

            $setting->setValue($value);
            $this->settings->save($setting);
        }
    }
}
