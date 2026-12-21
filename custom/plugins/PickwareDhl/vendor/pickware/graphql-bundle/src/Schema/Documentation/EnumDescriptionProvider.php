<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Documentation;

use BackedEnum;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;

/**
 * Foreign-enum documentation hook. The single extension point through
 * which a bundle can supply descriptions for backed-enum classes whose
 * source code it does not own (typically Shopware-core enums exposed
 * via {@see EntityExposure}). Owned
 * enums use {@see GraphQLDescription} attributes on the class and cases
 * instead.
 *
 * Implementations are tagged with
 * {@see PickwareGraphqlBundle::ENUM_DESCRIPTION_PROVIDER_TAG} and
 * discovered automatically via Symfony autoconfiguration. The schema
 * builder asks each provider for a description in registration order
 * and applies the first non-null result. A class returning non-null from
 * two different providers (or from both an attribute and a provider) is
 * a build error.
 *
 * Providers are free to organise their internal storage however they
 * like — one class per enum, a per-domain registrar, a config map.
 * The engine deliberately keeps the contract to a single method so
 * organisational choices stay local to the contributing bundle.
 */
interface EnumDescriptionProvider
{
    /**
     * Return a description for `$enumClass`, or `null` if this provider
     * does not document that enum (so another provider may still claim
     * it). The schema builder treats the absence of a description across
     * all providers AND the absence of any {@see GraphQLDescription}
     * attribute on the class as a build error.
     *
     * @param class-string<BackedEnum> $enumClass
     */
    public function describe(string $enumClass): ?EnumDescription;
}
