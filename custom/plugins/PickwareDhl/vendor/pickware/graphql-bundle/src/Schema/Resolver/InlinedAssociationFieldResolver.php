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
use Pickware\GraphqlBundle\Schema\GlobalId;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Runtime resolver for fields contributed by an
 * {@see InlinedAssociationExposureExtension}.
 *
 * Walks from the parent entity A through the configured single-cardinality
 * association to the related entity B and returns the requested DAL
 * property's value. When the association is null on a given row the
 * resolver short-circuits to `null` — which is also why inlined fields
 * are always nullable in the SDL regardless of B's own required flags.
 *
 * Foreign-key properties on B that point at another exposed entity are
 * encoded as Relay {@see GlobalId}s using the target type name supplied
 * at compile time, mirroring {@see FkGlobalIdResolver} for direct FK
 * scalars.
 */
#[Exclude]
final readonly class InlinedAssociationFieldResolver implements FieldResolver
{
    public function __construct(
        private string $associationPropertyName,
        private string $propertyName,
        private ?string $fkTargetTypeName = null,
    ) {}

    /**
     * @param array<string, mixed> $arguments
     */
    public function resolve(Entity $parent, array $arguments, Context $context): mixed
    {
        $associated = $parent->get($this->associationPropertyName);
        if (!$associated instanceof Entity) {
            return null;
        }

        $value = $associated->get($this->propertyName);
        if ($value === null) {
            return null;
        }

        if ($this->fkTargetTypeName !== null) {
            return GlobalId::encode($this->fkTargetTypeName, (string) $value);
        }

        return $value;
    }
}
