<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Tag;

use Exception;

class TagException extends Exception
{
    public static function entityNotFound(string $entityName, string $id): self
    {
        return new self(sprintf("No %s found for the ID '%s'.", $entityName, $id));
    }

    /**
     * @param list<string> $tagIds
     */
    public static function tagsNotFound(array $tagIds): self
    {
        return new self(sprintf("No tag found for the IDs '%s'.", implode("', '", $tagIds)));
    }
}
