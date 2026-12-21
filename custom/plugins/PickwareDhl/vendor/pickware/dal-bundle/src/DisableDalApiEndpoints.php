<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle;

use Attribute;

/**
 * @deprecated next-major will be removed in v6.0.0. Use {@see DisableCrudApiWrites} instead, which also blocks _action/sync, nested payloads and association routes.
 */
#[Attribute(Attribute::TARGET_CLASS)]
class DisableDalApiEndpoints
{
    /** @var list<DalApiEndpointMethod> */
    public readonly array $methods;

    /**
     * @param DalApiEndpointMethod|string ...$methods Passing strings is deprecated and will be removed. Use
     *     {@see DalApiEndpointMethod} cases instead.
     */
    public function __construct(DalApiEndpointMethod|string ...$methods)
    {
        $enumMethods = array_map(
            static function(DalApiEndpointMethod|string $method): DalApiEndpointMethod {
                if ($method instanceof DalApiEndpointMethod) {
                    return $method;
                }

                trigger_error(
                    sprintf(
                        'Passing strings to %s is deprecated. Use %s cases instead.',
                        DisableDalApiEndpoints::class,
                        DalApiEndpointMethod::class,
                    ),
                    E_USER_DEPRECATED,
                );

                return DalApiEndpointMethod::from($method);
            },
            $methods,
        );

        $this->methods = array_values(array_unique($enumMethods, SORT_REGULAR));
    }
}
