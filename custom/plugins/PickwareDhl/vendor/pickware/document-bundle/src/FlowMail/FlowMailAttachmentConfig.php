<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\FlowMail;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class FlowMailAttachmentConfig
{
    public const DOCUMENT_TYPE_TECHNICAL_NAMES_KEY = 'pickwareDocumentTypeTechnicalNames';
    public const SKIP_MAIL_WITHOUT_DOCUMENTS_KEY = 'pickwareSkipMailWithoutDocuments';

    /**
     * @param list<string> $documentTypeTechnicalNames
     */
    public function __construct(
        private readonly array $documentTypeTechnicalNames,
        private readonly bool $skipMailWithoutDocuments,
    ) {}

    /**
     * @param array<string, mixed> $flowActionConfig
     */
    public static function fromFlowActionConfig(array $flowActionConfig): self
    {
        return new self(
            documentTypeTechnicalNames: $flowActionConfig[self::DOCUMENT_TYPE_TECHNICAL_NAMES_KEY] ?? [],
            skipMailWithoutDocuments: $flowActionConfig[self::SKIP_MAIL_WITHOUT_DOCUMENTS_KEY] ?? false,
        );
    }

    /**
     * @return list<string>
     */
    public function getDocumentTypeTechnicalNames(): array
    {
        return $this->documentTypeTechnicalNames;
    }

    public function shouldSkipMailWithoutDocuments(): bool
    {
        return $this->skipMailWithoutDocuments && $this->documentTypeTechnicalNames !== [];
    }
}
