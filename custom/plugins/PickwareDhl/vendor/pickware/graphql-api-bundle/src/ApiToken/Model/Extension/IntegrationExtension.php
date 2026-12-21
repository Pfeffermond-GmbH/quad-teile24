<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\ApiToken\Model\Extension;

use Pickware\DalBundle\AbstractCompatibilityEntityExtension;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\Integration\IntegrationDefinition;

/**
 * Lets the Administration tell a merchant-managed integration apart from one that only backs a GraphQL API token, so
 * the integration list can hide the latter.
 */
class IntegrationExtension extends AbstractCompatibilityEntityExtension
{
    public function extendFields(FieldCollection $collection): void
    {
        $collection->add(
            new OneToOneAssociationField(
                'pickwareGraphqlApiToken',
                'id',
                'integration_id',
                PickwareGraphqlApiTokenDefinition::class,
                false, /* $autoload */
            ),
        );
    }

    protected function getEntityDefinitionClassName(): string
    {
        return IntegrationDefinition::class;
    }
}
