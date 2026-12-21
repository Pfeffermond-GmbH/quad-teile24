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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

// A to-one field not backed by a DAL association; skipped like an association when its target is not exposed.
#[Exclude]
final class AddedToOneAssociationField
{
    /**
     * @param list<string> $eagerLoad DAL association paths the resolver reads off the parent entity.
     */
    public function __construct(
        private readonly string $graphqlName,
        private readonly string $targetEntityName,
        private readonly AddedToOneAssociationFieldResolver $resolver,
        private readonly array $eagerLoad = [],
    ) {}

    public function getGraphqlName(): string
    {
        return $this->graphqlName;
    }

    public function getTargetEntityName(): string
    {
        return $this->targetEntityName;
    }

    public function getResolver(): AddedToOneAssociationFieldResolver
    {
        return $this->resolver;
    }

    /**
     * @return list<string>
     */
    public function getEagerLoad(): array
    {
        return $this->eagerLoad;
    }
}
