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

use Pickware\GraphqlBundle\Cache\ScalarKind;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use TheCodingMachine\GraphQLite\Annotations\Cost;

/**
 * Reads the already-hydrated `customFields` DAL field off the parent
 * entity and surfaces it as a JSON scalar. The schema compiler hides
 * every `CustomFields` DAL field by default, so any exposure that wants
 * to read custom fields re-adds them via an {@see AddedScalarField} of
 * kind {@see ScalarKind::Json} backed by
 * this resolver.
 *
 * Generic on purpose: it works for any entity whose DAL definition
 * carries a `CustomFields` field (every such entity gets a
 * `getCustomFields()` accessor), so exposures across bundles can share
 * a single resolver instance. No extra DB hit — the value is loaded
 * with the parent row.
 */
final class CustomFieldsFieldResolver implements FieldResolver
{
    /**
     * @return array<string, mixed>|null
     */
    #[Cost(complexity: 1)]
    public function resolve(Entity $parent, array $arguments, Context $context): ?array
    {
        return method_exists($parent, 'getCustomFields') ? $parent->getCustomFields() : null;
    }
}
