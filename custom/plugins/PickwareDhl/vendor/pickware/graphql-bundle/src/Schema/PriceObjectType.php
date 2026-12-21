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

use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Schema\Resolver\PriceCollectionFieldResolver;
use Shopware\Core\Framework\DataAbstractionLayer\Field\PriceField;

/**
 * The shared `Price` output type every DAL {@see PriceField} is emitted
 * under ({@see ScalarKind::PriceCollection} → `[Price!]`); see "Read
 * prices" in the bundle README.
 *
 * Values arrive as plain arrays from {@see PriceCollectionFieldResolver},
 * so webonyx's default field resolver is all this type needs. It stays a
 * single DI service, like the custom scalars, because webonyx rejects a
 * schema holding two distinct types of the same name.
 */
final class PriceObjectType extends ObjectType
{
    public function __construct()
    {
        parent::__construct([
            'name' => 'Price',
            'description' => 'A gross/net amount denominated in a single currency.',
            'fields' => [
                'currencyId' => [
                    'type' => Type::nonNull(Type::id()),
                    'description' => 'ID of the currency this amount is denominated in.',
                ],
                'net' => [
                    'type' => Type::nonNull(Type::float()),
                    'description' => 'Amount excluding tax.',
                ],
                'gross' => [
                    'type' => Type::nonNull(Type::float()),
                    'description' => 'Amount including tax.',
                ],
                'linked' => [
                    'type' => Type::nonNull(Type::boolean()),
                    'description' => 'True when `gross` and `net` are kept in sync through the product\'s tax rate, so editing one recalculates the other. False when both sides were entered independently.',
                ],
            ],
        ]);
    }
}
