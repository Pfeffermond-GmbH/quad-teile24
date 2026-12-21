<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Cache;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class AddedToOneAssociationFieldSpec
{
    public function __construct(
        private readonly string $graphqlName,
        private readonly string $targetEntityName,
    ) {}

    public function getGraphqlName(): string
    {
        return $this->graphqlName;
    }

    public function getTargetEntityName(): string
    {
        return $this->targetEntityName;
    }

    /**
     * @param array{graphqlName: string, targetEntityName: string} $state
     */
    public static function __set_state(array $state): self
    {
        return new self(
            graphqlName: $state['graphqlName'],
            targetEntityName: $state['targetEntityName'],
        );
    }
}
