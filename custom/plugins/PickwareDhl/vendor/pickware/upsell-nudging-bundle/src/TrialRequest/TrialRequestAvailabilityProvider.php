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

/**
 * Separate from {@see TrialRequestSubmitter} so that a submitter released before this interface existed keeps
 * satisfying its own interface.
 */
interface TrialRequestAvailabilityProvider
{
    /**
     * Whether the request reaches the Business Platform, not whether it is granted: that decision is the Business
     * Platform's alone.
     */
    public function getTrialRequestAvailability(): TrialRequestAvailability;
}
