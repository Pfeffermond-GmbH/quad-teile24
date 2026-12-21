<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\UpsellNudgingBundle\TrialRequest;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Submits a merchant's free-trial request to the Business Platform.
 *
 * Implemented by the bundle that owns the Pickware Account connection (the license bundle), so this bundle stays
 * free of a hard dependency on it.
 */
#[AutoconfigureTag(name: TrialRequestSubmitterRegistry::DI_CONTAINER_TAG)]
interface TrialRequestSubmitter
{
    /**
     * Submits the given trial-request payload to the Business Platform.
     *
     * The payload is forwarded opaquely (the tenant/authentication context is added by the implementation), so new
     * payload fields do not require changes in implementations that only relay it.
     *
     * @param array<string, mixed> $payload
     * @throws TrialRequestException when the request cannot be submitted
     */
    public function submitTrialRequest(array $payload): void;
}
