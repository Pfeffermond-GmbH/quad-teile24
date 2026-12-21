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

use Exception;
use Throwable;

class DocumentContentsException extends Exception
{
    public static function invalidDocumentId(string $documentId): self
    {
        return new self(sprintf('\'%s\' is not a valid document ID.', $documentId));
    }

    /**
     * @param list<string> $availableDocumentTypes
     */
    public static function unknownDocumentType(string $documentType, array $availableDocumentTypes): self
    {
        return new self(sprintf(
            '\'%s\' is not a known document type. Available document types: %s.',
            $documentType,
            implode(', ', array_map(fn(string $availableDocumentType): string => sprintf('\'%s\'', $availableDocumentType), $availableDocumentTypes)),
        ));
    }

    public static function documentNotFound(string $documentType, string $documentId): self
    {
        return new self(sprintf('No document of type \'%s\' with the ID \'%s\' was found.', $documentType, $documentId));
    }

    public static function documentHasNoFile(string $documentId): self
    {
        return new self(sprintf('The document \'%s\' has no file that can be loaded.', $documentId));
    }

    public static function documentTooLarge(string $documentId, int $sizeInBytes, int $maximumSizeInBytes): self
    {
        return new self(sprintf(
            'The document \'%s\' is %d bytes large, which exceeds the maximum of %d bytes that can be loaded.',
            $documentId,
            $sizeInBytes,
            $maximumSizeInBytes,
        ));
    }

    public static function documentExceedsMaximumSize(string $documentId, int $maximumSizeInBytes): self
    {
        return new self(sprintf(
            'The document \'%s\' exceeds the maximum of %d bytes that can be loaded.',
            $documentId,
            $maximumSizeInBytes,
        ));
    }

    public static function documentNotReadable(string $documentId, Throwable $previous): self
    {
        return new self(sprintf('The document \'%s\' could not be read.', $documentId), 0, $previous);
    }
}
