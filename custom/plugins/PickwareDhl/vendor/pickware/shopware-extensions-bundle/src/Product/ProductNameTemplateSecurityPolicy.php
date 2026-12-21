<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Product;

use Twig\Markup;
use Twig\Sandbox\SecurityNotAllowedMethodError;
use Twig\Sandbox\SecurityNotAllowedPropertyError;
use Twig\Sandbox\SecurityPolicyInterface;

/**
 * Allows every Twig tag, filter and function, while restricting callables to closures and object access to stringifying
 * Twig markup.
 */
class ProductNameTemplateSecurityPolicy implements SecurityPolicyInterface
{
    public function checkSecurity($tags, $filters, $functions): void {}

    public function checkMethodAllowed($obj, $method): void
    {
        if ($obj instanceof Markup && mb_strtolower($method) === '__tostring') {
            return;
        }

        throw new SecurityNotAllowedMethodError(
            sprintf('Calling "%s" method on a "%s" object is not allowed.', $method, $obj::class),
            $obj::class,
            $method,
        );
    }

    public function checkPropertyAllowed($obj, $property): void
    {
        throw new SecurityNotAllowedPropertyError(
            sprintf('Calling "%s" property on a "%s" object is not allowed.', $property, $obj::class),
            $obj::class,
            $property,
        );
    }
}
