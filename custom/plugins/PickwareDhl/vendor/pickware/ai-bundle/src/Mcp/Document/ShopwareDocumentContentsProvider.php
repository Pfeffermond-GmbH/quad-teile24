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

use Pickware\DalBundle\EntityManager;
use Psr\Http\Message\StreamInterface;
use Shopware\Core\Checkout\Document\DocumentDefinition;
use Shopware\Core\Checkout\Document\DocumentEntity;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Media\MediaService;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Throwable;

class ShopwareDocumentContentsProvider implements DocumentContentsProvider
{
    public const DOCUMENT_TYPE = 'native';

    // Shopware 6.7.14 moved the stored files of a document from `documentMediaFile` to `documentFiles`.
    private const DOCUMENT_FILES_ASSOCIATION = 'documentFiles';
    private const LEGACY_DOCUMENT_MEDIA_FILE_ASSOCIATION = 'documentMediaFile';
    private const PREFERRED_MIME_TYPE = 'application/pdf';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly MediaService $mediaService,
    ) {}

    public function getDocumentType(): string
    {
        return self::DOCUMENT_TYPE;
    }

    public function getDocumentTypeDescription(): string
    {
        return 'an order `document`, for example an invoice, delivery note or credit note';
    }

    public function findDocumentContents(string $documentId, Context $context): ?DocumentContents
    {
        /** @var DocumentEntity|null $document */
        $document = $this->entityManager->findByPrimaryKey(
            DocumentDefinition::class,
            $documentId,
            $context,
            $this->getFileAssociations(),
        );
        if ($document === null) {
            return null;
        }

        // Only an already stored file is read: rendering a missing one would write to the shop from a read-only tool.
        $media = $this->selectStoredMedia($document);
        if ($media === null) {
            throw DocumentContentsException::documentHasNoFile($documentId);
        }
        // Read with a bound instead of trusting the stored file size, which a media file does not always carry.
        try {
            $stream = $context->scope(
                Context::SYSTEM_SCOPE,
                fn(Context $systemScopeContext): StreamInterface => $this->mediaService->loadFileStream($media->getId(), $systemScopeContext),
            );
            $contents = $this->readAtMostOneByteOverMaximumSize($stream);
        } catch (Throwable $e) {
            throw DocumentContentsException::documentNotReadable($documentId, $e);
        }
        if (mb_strlen($contents, '8bit') > DocumentContentsLoader::MAX_DOCUMENT_SIZE_IN_BYTES) {
            throw DocumentContentsException::documentExceedsMaximumSize($documentId, DocumentContentsLoader::MAX_DOCUMENT_SIZE_IN_BYTES);
        }

        return new DocumentContents(
            $media->getFileNameIncludingExtension(),
            $media->getMimeType() ?? 'application/octet-stream',
            $contents,
        );
    }

    public function getRequiredAclPrivileges(): array
    {
        return [
            'document:read',
            'document_type:read',
            'media:read',
        ];
    }

    private function readAtMostOneByteOverMaximumSize(StreamInterface $stream): string
    {
        $contents = '';
        try {
            while (!$stream->eof() && mb_strlen($contents, '8bit') <= DocumentContentsLoader::MAX_DOCUMENT_SIZE_IN_BYTES) {
                $contents .= $stream->read(DocumentContentsLoader::MAX_DOCUMENT_SIZE_IN_BYTES + 1 - mb_strlen($contents, '8bit'));
            }
        } finally {
            $stream->close();
        }

        return $contents;
    }

    /**
     * @return list<string>
     */
    private function getFileAssociations(): array
    {
        $associations = [self::LEGACY_DOCUMENT_MEDIA_FILE_ASSOCIATION];
        if (property_exists(DocumentEntity::class, self::DOCUMENT_FILES_ASSOCIATION)) {
            $associations[] = self::DOCUMENT_FILES_ASSOCIATION . '.media';
        }

        return $associations;
    }

    private function selectStoredMedia(DocumentEntity $document): ?MediaEntity
    {
        $storedMedia = [];
        $documentFiles = $document->has(self::DOCUMENT_FILES_ASSOCIATION) ? $document->get(self::DOCUMENT_FILES_ASSOCIATION) : null;
        if ($documentFiles instanceof EntityCollection) {
            foreach ($documentFiles as $documentFile) {
                $storedMedia[] = $documentFile->get('media');
            }
        }
        // Read generically, because the getter of the legacy association triggers a deprecation from Shopware 6.7.14 on.
        $storedMedia[] = $document->get(self::LEGACY_DOCUMENT_MEDIA_FILE_ASSOCIATION);
        $storedMedia = array_values(array_filter(
            $storedMedia,
            fn(mixed $media): bool => $media instanceof MediaEntity,
        ));

        foreach ($storedMedia as $media) {
            if ($media->getMimeType() === self::PREFERRED_MIME_TYPE) {
                return $media;
            }
        }

        return $storedMedia[0] ?? null;
    }
}
