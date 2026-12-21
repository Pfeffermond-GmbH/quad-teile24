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

use LogicException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\Filter;

/**
 * Fills itself during the schema build rather than injecting {@see EntityExposureRegistry}, which would close a DI
 * cycle back through the executors — and is never reset, see the bundle's README, "Row-level authorization (read
 * criteria filters)".
 */
final class ReadCriteriaFilterRegistry
{
    /**
     * @var array<class-string<EntityDefinition<Entity>>, EntityExposure>
     */
    private array $exposuresByDefinitionClass = [];

    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     */
    public function register(string $definitionClass, EntityExposure $exposure): void
    {
        $this->exposuresByDefinitionClass[$definitionClass] = $exposure;
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     * @return list<Filter>
     */
    public function filtersFor(string $definitionClass, Context $context): array
    {
        $exposure = $this->exposuresByDefinitionClass[$definitionClass] ?? null;
        if ($exposure === null) {
            // An exposure that declares no restriction returns an empty list. Answering the same way for a definition
            // whose exposure never reached this registry would make a broken wiring indistinguishable from a
            // deliberately unrestricted entity, on the one control that must never guess.
            throw new LogicException(sprintf(
                'No entity exposure is registered for "%s", so its read criteria filters cannot be applied.',
                $definitionClass,
            ));
        }

        return $exposure->readCriteriaFilters($context);
    }
}
