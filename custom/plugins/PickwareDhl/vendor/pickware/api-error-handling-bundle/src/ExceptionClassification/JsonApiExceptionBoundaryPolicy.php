<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ApiErrorHandlingBundle\ExceptionClassification;

class JsonApiExceptionBoundaryPolicy
{
    public function __construct(
        private readonly bool $writeAuthoredByClient,
        private readonly int $statusWithoutHttpStatusAttribute,
    ) {}

    public function isWriteAuthoredByClient(): bool
    {
        return $this->writeAuthoredByClient;
    }

    public function getStatusWithoutHttpStatusAttribute(): int
    {
        return $this->statusWithoutHttpStatusAttribute;
    }
}
