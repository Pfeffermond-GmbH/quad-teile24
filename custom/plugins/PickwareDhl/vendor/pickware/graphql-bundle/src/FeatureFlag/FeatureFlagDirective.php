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

use GraphQL\Language\DirectiveLocation;
use GraphQL\Type\Definition\Directive;
use GraphQL\Type\Definition\Type;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class FeatureFlagDirective
{
    public const NAME = 'featureFlag';
    public const ARG_NAME = 'name';

    // The key a type or field config carries its GatingFeatureFlag in, for the schema printer.
    public const CONFIG_KEY = 'featureFlag';

    private static ?Directive $instance = null;

    /**
     * @param array<string, mixed> $config
     */
    public static function findFeatureFlagInTypeConfig(array $config): ?GatingFeatureFlag
    {
        $featureFlag = $config[self::CONFIG_KEY] ?? null;

        return $featureFlag instanceof GatingFeatureFlag ? $featureFlag : null;
    }

    public static function instance(): Directive
    {
        return self::$instance ??= new Directive([
            'name' => self::NAME,
            'description' => 'Marks a type or field that only exists while the named development feature flag is active. It is never part of a dated API version.',
            'locations' => [
                DirectiveLocation::OBJECT,
                DirectiveLocation::INPUT_OBJECT,
                DirectiveLocation::FIELD_DEFINITION,
            ],
            'args' => [
                self::ARG_NAME => [
                    'type' => Type::nonNull(Type::string()),
                    'description' => 'Name of the development feature flag.',
                ],
            ],
        ]);
    }
}
