<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Installation\Steps;

use Pickware\ShippingBundle\CustomsInformation\Backfill\CountrySpecificTariffNumberBackfillMessage;
use Pickware\ShippingBundle\CustomsInformation\Backfill\CountrySpecificTariffNumberBackfillService;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

/**
 * Restarts the completed country-specific tariff number backfill once. Shopware 6.7.14 made the legacy tariff number
 * custom field visible again, so tariff numbers maintained there after the first run never reached the new entity.
 *
 * Must run before {@see TriggerCountrySpecificTariffNumberBackfillInstallationStep}: a backfill that the trigger step
 * starts on a fresh installation already covers everything and must not be restarted.
 */
class RestartCountrySpecificTariffNumberBackfillInstallationStep
{
    public const RESTARTED_CONFIG_KEY = 'PickwareShippingBundle.config.countrySpecificTariffNumberBackfillRestarted';

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly MessageBusInterface $messageBus,
    ) {}

    public function execute(): void
    {
        if ($this->systemConfigService->get(self::RESTARTED_CONFIG_KEY) === true) {
            return;
        }

        if ($this->systemConfigService->get(CountrySpecificTariffNumberBackfillService::COMPLETE_CONFIG_KEY) === true) {
            $this->systemConfigService->set(CountrySpecificTariffNumberBackfillService::COMPLETE_CONFIG_KEY, false);
            try {
                $this->messageBus->dispatch(new CountrySpecificTariffNumberBackfillMessage());
            } catch (Throwable $exception) {
                // Restores the completed state so that the next update retries the restart instead of stranding it.
                $this->systemConfigService->set(CountrySpecificTariffNumberBackfillService::COMPLETE_CONFIG_KEY, true);

                throw $exception;
            }
        }

        $this->systemConfigService->set(self::RESTARTED_CONFIG_KEY, true);
    }
}
