<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\TenantProvisioning;

use RuntimeException;
use Throwable;

/**
 * Thrown when the shop has no agent runtime it can use yet. Retrying is what resolves it, because
 * the controller reconciles a tenant asynchronously.
 */
class AgentRuntimeTenantNotProvisionedException extends RuntimeException
{
    private bool $tenantIsStillConverging = false;

    /**
     * The tenant is on its way and only ran out of the time this run was allowed to wait, so the
     * work is unfinished rather than decided: a caller that can continue it in the background must.
     */
    public static function tenantIsStillConverging(string $message, ?Throwable $previous = null): self
    {
        $exception = new self($message, 0, $previous);
        $exception->tenantIsStillConverging = true;

        return $exception;
    }

    public function isTenantStillConverging(): bool
    {
        return $this->tenantIsStillConverging;
    }
}
