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
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class DocumentContentsLoader
{
    // Matches the largest image or PDF the Pickware AI chat accepts as an upload.
    public const MAX_DOCUMENT_SIZE_IN_BYTES = 10 * 1024 * 1024;

    /**
     * @param iterable<DocumentContentsProvider> $documentContentsProviders
     */
    public function __construct(
        #[AutowireIterator(DocumentContentsProvider::DI_CONTAINER_TAG)]
        private readonly iterable $documentContentsProviders,
    ) {}

    /**
     * @return array<string, string> the description of every available document type, keyed by the type
     */
    public function getDocumentTypeDescriptions(): array
    {
        $descriptions = [];
        foreach ($this->documentContentsProviders as $documentContentsProvider) {
            $descriptions[$documentContentsProvider->getDocumentType()] = $documentContentsProvider->getDocumentTypeDescription();
        }

        return $descriptions;
    }

    /**
     * @throws DocumentContentsException
     */
    public function loadDocumentContents(string $documentType, string $documentId, Context $context): DocumentContents
    {
        if (!Uuid::isValid($documentId)) {
            throw DocumentContentsException::invalidDocumentId($documentId);
        }

        $documentContents = $this->getDocumentContentsProvider($documentType)->findDocumentContents($documentId, $context);
        if ($documentContents === null) {
            throw DocumentContentsException::documentNotFound($documentType, $documentId);
        }
        if ($documentContents->getSizeInBytes() > self::MAX_DOCUMENT_SIZE_IN_BYTES) {
            throw DocumentContentsException::documentTooLarge(
                $documentId,
                $documentContents->getSizeInBytes(),
                self::MAX_DOCUMENT_SIZE_IN_BYTES,
            );
        }

        return $documentContents;
    }

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        $privileges = [];
        foreach ($this->documentContentsProviders as $documentContentsProvider) {
            $privileges = array_merge($privileges, $documentContentsProvider->getRequiredAclPrivileges());
        }

        return array_values(array_unique($privileges));
    }

    /**
     * @throws DocumentContentsException
     */
    private function getDocumentContentsProvider(string $documentType): DocumentContentsProvider
    {
        foreach ($this->documentContentsProviders as $documentContentsProvider) {
            if ($documentContentsProvider->getDocumentType() === $documentType) {
                return $documentContentsProvider;
            }
        }

        throw DocumentContentsException::unknownDocumentType(
            $documentType,
            array_keys($this->getDocumentTypeDescriptions()),
        );
    }
}
