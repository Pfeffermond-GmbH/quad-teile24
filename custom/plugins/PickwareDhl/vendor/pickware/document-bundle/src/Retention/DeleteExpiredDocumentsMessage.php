<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Retention;

use Shopware\Core\Framework\MessageQueue\AsyncMessageInterface;

class DeleteExpiredDocumentsMessage implements AsyncMessageInterface
{
    public function __construct(private readonly string $documentTypeTechnicalName) {}

    public function getDocumentTypeTechnicalName(): string
    {
        return $this->documentTypeTechnicalName;
    }
}
