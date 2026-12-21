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

use Pickware\GraphqlBundle\Pagination\ConnectionResult;
use Pickware\GraphqlBundle\Pagination\KeysetConnectionExecutor;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

/**
 * Resolver behind an {@see AddedConnectionField} — a brand-new to-many
 * Relay Connection field contributed onto an exposed type that is NOT
 * backed by a DAL association.
 *
 * Unlike {@see ConnectionResolver} (which replaces the *root* list of an
 * exposure and receives a pre-built `Criteria`), this resolver is bound
 * to a single parent entity and receives that parent plus the field's
 * pagination arguments. Implementations build their own query — typically
 * a keyset query through {@see KeysetConnectionExecutor}
 * — and return a {@see ConnectionResult} whose nodes are DAL entities of
 * the field's target type.
 *
 * Implementations are plain Symfony services; inject them into the owning
 * {@see EntityExposure} / {@see EntityExposureExtension} through its
 * constructor and hand the instance to {@see AddedConnectionField}.
 */
interface AddedConnectionFieldResolver
{
    /**
     * @param array{first?: int|null, after?: string|null} $arguments Pagination
     *        arguments declared on the connection field.
     *
     * @return ConnectionResult<Entity>
     */
    public function resolve(Entity $parent, array $arguments, Context $context): ConnectionResult;
}
