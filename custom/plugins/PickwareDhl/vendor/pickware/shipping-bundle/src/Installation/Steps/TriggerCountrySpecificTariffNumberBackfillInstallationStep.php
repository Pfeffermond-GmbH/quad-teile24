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

/**
 * Starts the country-specific tariff number backfill on plugin install/update.
 *
 * The completion config is also the started marker: null means that the backfill has never been started, while both
 * false and true mean that Messenger already owns or has completed the backfill. This prevents later updates from
 * starting a second dispatch chain while the first one is still running.
 *
 * Runs from PickwareShippingBundleInstaller::onAfterActivate() because dispatching the message requires its handler to
 * be in the DI container.
 */
class TriggerCountrySpecificTariffNumberBackfillInstallationStep
{
    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly MessageBusInterface $messageBus,
    ) {}

    public function execute(): void
    {
        if ($this->systemConfigService->get(CountrySpecificTariffNumberBackfillService::COMPLETE_CONFIG_KEY) !== null) {
            return;
        }

        $this->systemConfigService->set(CountrySpecificTariffNumberBackfillService::COMPLETE_CONFIG_KEY, false);
        $this->messageBus->dispatch(new CountrySpecificTariffNumberBackfillMessage());
    }
}
