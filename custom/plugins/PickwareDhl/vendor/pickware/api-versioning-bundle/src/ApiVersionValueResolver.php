<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ApiVersioningBundle;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class ApiVersionValueResolver implements ValueResolverInterface
{
    /**
     * @return iterable<?ApiVersion>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if ($argument->getType() !== ApiVersion::class) {
            return [];
        }

        $apiVersion = ApiVersion::getVersionFromRequest($request);

        return match (true) {
            $apiVersion !== null => [$apiVersion],
            $argument->hasDefaultValue() => [$argument->getDefaultValue()],
            $argument->isNullable() => [null],
            default => throw InvalidApiVersionHeaderException::missing(),
        };
    }
}
