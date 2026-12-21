<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

use Pickware\GraphqlBundle\Mutation\MutationVersion;
use Pickware\GraphqlBundle\Query\QueryVersion;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\Query;

/**
 * The attribute that makes a controller method a root field. Its value names the attribute in errors.
 */
enum RootFieldKind: string
{
    case Query = 'Query';
    case Mutation = 'Mutation';
    case Field = 'Field';

    /**
     * @return class-string<Query|Mutation|Field>
     */
    public function attributeClass(): string
    {
        return match ($this) {
            self::Query => Query::class,
            self::Mutation => Mutation::class,
            self::Field => Field::class,
        };
    }

    /**
     * @return class-string<QueryVersion|MutationVersion>
     */
    public function versionAttributeClass(): string
    {
        return match ($this) {
            self::Query, self::Field => QueryVersion::class,
            self::Mutation => MutationVersion::class,
        };
    }
}
