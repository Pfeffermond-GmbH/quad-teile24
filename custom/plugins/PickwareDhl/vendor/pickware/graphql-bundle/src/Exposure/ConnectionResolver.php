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
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * Hand-tuned whole-list resolver returned from
 * {@see EntityExposure::listResolver()}.
 *
 * Implementations MUST return a {@see ConnectionResult} whose nodes are DAL
 * {@see Entity} instances of the same entity declared by the owning
 * exposure. The framework still validates GraphQL arguments, applies
 * filter / sort onto a {@see Criteria} and forwards both to the resolver so
 * implementations can either honour the prepared Criteria via DAL or bypass
 * it entirely with hand-tuned DBAL while the framework keeps providing
 * Connection wrapping, association traversal and ACL on top.
 *
 * @see EntityCollection
 */
interface ConnectionResolver
{
    /**
     * @param Criteria $criteria Pre-built Criteria with filter/sort applied; resolvers
     *                           may extend or ignore it.
     * @param array{first?: int|null, after?: string|null, filter?: array<string, mixed>|null, sort?: array<int, mixed>|null} $arguments
     *
     * @return ConnectionResult<Entity>
     */
    public function resolve(Criteria $criteria, Context $context, array $arguments): ConnectionResult;
}
