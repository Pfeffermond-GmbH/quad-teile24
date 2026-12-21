<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Exposure;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

/**
 * Per-field override returned by
 * {@see EntityExposure::fieldOverrides()} or
 * {@see EntityExposureExtension::fieldOverrides()}.
 *
 * Implementations are free to query DBAL directly but MUST return a value
 * that fits the GraphQL type declared on the target field.
 */
interface FieldResolver
{
    /**
     * @param array<string, mixed> $arguments Field arguments declared by the
     *                                        exposure (empty for standard
     *                                        scalar fields).
     */
    public function resolve(Entity $parent, array $arguments, Context $context): mixed;
}
