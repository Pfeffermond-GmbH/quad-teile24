<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Query;

use GraphQL\Type\Definition\ResolveInfo;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The ids that the rows of one {@see EntityReferenceLoader} batch reference, and their entities once loaded.
 */
#[Exclude]
final class EntityReferenceBatch
{
    /** @var array<string, true> */
    public array $ids = [];

    /** @var array<string, Entity>|null */
    public ?array $entities = null;

    public function __construct(
        public readonly ResolveInfo $resolveInfo,
        public readonly Context $context,
    ) {}
}
