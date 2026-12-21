<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ApiErrorHandlingBundle\Logging;

use ReflectionAttribute;
use ReflectionClass;
use Throwable;

/**
 * Unlike Symfony's ErrorListener::getInheritedAttribute(), which also considers attributes declared on implemented
 * interfaces, this reader only walks the throwable's class hierarchy.
 */
class ThrowableAttributeReader
{
    /**
     * Returns an instance of the given attribute class if it is present on the throwable's class or any of its parent
     * classes, or null otherwise.
     *
     * @template T of object
     * @param class-string<T> $attributeClass
     * @return T|null
     */
    public function getAttribute(Throwable $throwable, string $attributeClass): ?object
    {
        $reflection = new ReflectionClass($throwable);

        do {
            $attributes = $reflection->getAttributes($attributeClass, ReflectionAttribute::IS_INSTANCEOF);
            if ($attributes !== []) {
                return $attributes[0]->newInstance();
            }
            $reflection = $reflection->getParentClass();
        } while ($reflection !== false);

        return null;
    }
}
