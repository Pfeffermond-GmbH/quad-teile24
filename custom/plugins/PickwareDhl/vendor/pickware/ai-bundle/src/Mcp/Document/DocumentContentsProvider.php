<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Document;

use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(self::DI_CONTAINER_TAG)]
interface DocumentContentsProvider
{
    public const DI_CONTAINER_TAG = 'pickware_ai.document_contents_provider';

    public function getDocumentType(): string;

    public function getDocumentTypeDescription(): string;

    /**
     * @throws DocumentContentsException
     */
    public function findDocumentContents(string $documentId, Context $context): ?DocumentContents;

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array;
}
