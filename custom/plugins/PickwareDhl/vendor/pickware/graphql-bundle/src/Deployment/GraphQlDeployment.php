<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Deployment;

use ReflectionClass;
use ReflectionMethod;

/**
 * Where a schema is served: the Pickware Cloud (Shopify merchants) or a merchant's own Shopware 6 installation. Each
 * deployment has its own schema, which differs from the other only by what {@see HideInCloud} and
 * {@see HideOnPremises} take out of it.
 */
enum GraphQlDeployment: string
{
    case Cloud = 'cloud';
    case OnPremises = 'on-premises';

    /**
     * @param ReflectionClass<*>|ReflectionMethod $reflector
     */
    public function hides(ReflectionClass|ReflectionMethod $reflector): bool
    {
        $attributeClass = match ($this) {
            self::Cloud => HideInCloud::class,
            self::OnPremises => HideOnPremises::class,
        };

        return $reflector->getAttributes($attributeClass) !== [];
    }
}
