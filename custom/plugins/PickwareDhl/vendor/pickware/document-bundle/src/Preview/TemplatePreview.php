<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Preview;

use Shopware\Core\Checkout\Document\Struct\DocumentGenerateOperation;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

// In the configuration, not an extension: the document generator's decorators replace the operation and copy only that.
#[Exclude]
final class TemplatePreview
{
    public const CONFIG_KEY = 'pickwareDocumentTemplatePreview';

    public static function isConfiguredOn(DocumentGenerateOperation $operation): bool
    {
        return ($operation->getConfig()[self::CONFIG_KEY] ?? false) === true;
    }
}
