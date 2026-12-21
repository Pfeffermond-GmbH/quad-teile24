<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Resolver;

use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\GraphqlBundle\Exposure\InlinedAssociationExposureExtension;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Runtime resolver for a price field an
 * {@see InlinedAssociationExposureExtension} flattens onto another type.
 *
 * {@see InlinedAssociationFieldResolver} hands the raw property value to
 * the field, which is right for a scalar but not for a price map: the
 * field is typed `[Price!]` and has to be served the same flattened rows
 * a direct price field produces. So this walks to the associated entity
 * and then delegates to the very resolver that serves those.
 */
#[Exclude]
final readonly class InlinedPriceCollectionFieldResolver implements FieldResolver
{
    private PriceCollectionFieldResolver $priceCollectionFieldResolver;

    public function __construct(
        private string $associationPropertyName,
        string $propertyName,
        ?string $currencyTypeName,
    ) {
        $this->priceCollectionFieldResolver = new PriceCollectionFieldResolver($propertyName, $currencyTypeName);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function resolve(Entity $parent, array $arguments, Context $context): mixed
    {
        $associated = $parent->get($this->associationPropertyName);
        if (!$associated instanceof Entity) {
            return null;
        }

        return ($this->priceCollectionFieldResolver)($associated);
    }
}
