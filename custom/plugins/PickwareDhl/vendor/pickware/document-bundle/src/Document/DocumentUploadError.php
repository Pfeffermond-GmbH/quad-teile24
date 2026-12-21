<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Document;

use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;

class DocumentUploadError
{
    public static function invalidDocumentId(string $documentId): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'Invalid document ID',
                'de' => 'Ungültige Dokument-ID',
            ],
            'detail' => [
                'en' => sprintf('"%s" is not a valid document ID.', $documentId),
                'de' => sprintf('"%s" ist keine gültige Dokument-ID.', $documentId),
            ],
            'meta' => ['documentId' => $documentId],
        ]);
    }

    public static function noFileProvided(): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'No file provided',
                'de' => 'Keine Datei angegeben',
            ],
            'detail' => [
                'en' => 'The request does not contain a file to upload.',
                'de' => 'Die Anfrage enthält keine hochzuladende Datei.',
            ],
        ]);
    }

    /**
     * @param list<string> $allowedDocumentTypes
     */
    public static function invalidDocumentType(string $documentTypeTechnicalName, array $allowedDocumentTypes): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'Invalid document type',
                'de' => 'Ungültiger Dokumenttyp',
            ],
            'detail' => [
                'en' => sprintf(
                    '"%s" is not a valid document type. Valid document types are: %s.',
                    $documentTypeTechnicalName,
                    implode(', ', array_map(fn(string $type) => sprintf('"%s"', $type), $allowedDocumentTypes)),
                ),
                'de' => sprintf(
                    '"%s" ist kein gültiger Dokumenttyp. Gültige Dokumenttypen sind: %s.',
                    $documentTypeTechnicalName,
                    implode(', ', array_map(fn(string $type) => sprintf('"%s"', $type), $allowedDocumentTypes)),
                ),
            ],
            'meta' => [
                'documentTypeTechnicalName' => $documentTypeTechnicalName,
                'allowedDocumentTypes' => $allowedDocumentTypes,
            ],
        ]);
    }

    public static function fileTooLarge(int $fileSizeInBytes, int $maxFileSizeInBytes): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'File too large',
                'de' => 'Datei zu groß',
            ],
            'detail' => [
                'en' => sprintf(
                    'The uploaded file is %d bytes, which exceeds the maximum allowed size of %d bytes.',
                    $fileSizeInBytes,
                    $maxFileSizeInBytes,
                ),
                'de' => sprintf(
                    'Die hochgeladene Datei ist %d Bytes groß und überschreitet die maximale Dateigröße von %d Bytes.',
                    $fileSizeInBytes,
                    $maxFileSizeInBytes,
                ),
            ],
            'meta' => [
                'fileSizeInBytes' => $fileSizeInBytes,
                'maxFileSizeInBytes' => $maxFileSizeInBytes,
            ],
        ]);
    }

    public static function fileExceedsUploadLimit(): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'File too large',
                'de' => 'Datei zu groß',
            ],
            'detail' => [
                'en' => 'The uploaded file exceeds the maximum allowed upload size.',
                'de' => 'Die hochgeladene Datei überschreitet die maximal erlaubte Upload-Größe.',
            ],
        ]);
    }

    /**
     * @param list<string> $allowedMimeTypes
     */
    public static function unsupportedMimeType(string $mimeType, array $allowedMimeTypes): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'Unsupported file type',
                'de' => 'Nicht unterstützter Dateityp',
            ],
            'detail' => [
                'en' => sprintf(
                    'The file type "%s" is not supported. Supported file types are: %s.',
                    $mimeType,
                    implode(', ', array_map(fn(string $type) => sprintf('"%s"', $type), $allowedMimeTypes)),
                ),
                'de' => sprintf(
                    'Der Dateityp "%s" wird nicht unterstützt. Unterstützte Dateitypen sind: %s.',
                    $mimeType,
                    implode(', ', array_map(fn(string $type) => sprintf('"%s"', $type), $allowedMimeTypes)),
                ),
            ],
            'meta' => [
                'mimeType' => $mimeType,
                'allowedMimeTypes' => $allowedMimeTypes,
            ],
        ]);
    }

    public static function uploadFailed(): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'Upload failed',
                'de' => 'Upload fehlgeschlagen',
            ],
            'detail' => [
                'en' => 'The file could not be uploaded. Please try again.',
                'de' => 'Die Datei konnte nicht hochgeladen werden. Bitte versuche es erneut.',
            ],
        ]);
    }
}
