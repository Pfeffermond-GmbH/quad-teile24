<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\FeatureFlag;

use Attribute;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
#[Exclude]
final readonly class GatedByDevelopmentFeatureFlag
{
    public GatingFeatureFlag $featureFlag;

    public function __construct(string $name)
    {
        $this->featureFlag = new GatingFeatureFlag($name);
    }

    /**
     * @param ReflectionClass<*>|ReflectionMethod $reflector
     */
    public static function findFeatureFlagOn(ReflectionClass|ReflectionMethod $reflector): ?GatingFeatureFlag
    {
        $attributes = $reflector->getAttributes(self::class);
        if ($attributes === []) {
            return null;
        }

        return $attributes[0]->newInstance()->featureFlag;
    }
}
