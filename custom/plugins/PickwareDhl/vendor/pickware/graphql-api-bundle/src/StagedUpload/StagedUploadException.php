<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\StagedUpload;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class StagedUploadException extends RuntimeException
{
    public static function invalidFileName(string $fileName): self
    {
        return new self(sprintf(
            'The file name \'%s\' is invalid. It must not be empty, be longer than 255 characters or contain path separators or control characters.',
            $fileName,
        ));
    }

    /**
     * @param list<string> $allowedMimeTypes
     */
    public static function unsupportedMimeType(string $mimeType, array $allowedMimeTypes): self
    {
        return new self(sprintf(
            'The MIME type \'%s\' is not supported. Supported MIME types are: %s.',
            $mimeType,
            implode(', ', $allowedMimeTypes),
        ));
    }

    public static function invalidFileSize(int $fileSizeInBytes, int $maxFileSizeInBytes): self
    {
        return new self(sprintf(
            'The file size of %d bytes is invalid. It must be between 1 and %d bytes.',
            $fileSizeInBytes,
            $maxFileSizeInBytes,
        ));
    }

    public static function notFound(string $stagedUploadId): self
    {
        return new self(sprintf('The staged upload \'%s\' does not exist or has expired.', $stagedUploadId));
    }

    public static function alreadyUploaded(string $stagedUploadId): self
    {
        return new self(sprintf('A file has already been uploaded to the staged upload \'%s\'.', $stagedUploadId));
    }

    public static function notUploadedYet(string $stagedUploadId): self
    {
        return new self(sprintf(
            'No file has been uploaded to the staged upload \'%s\' yet. Upload it to the staged upload\'s `uploadUrl` first.',
            $stagedUploadId,
        ));
    }

    public static function fileSizeMismatch(int $declaredFileSizeInBytes): self
    {
        return new self(sprintf(
            'The uploaded file does not have the declared size of %d bytes.',
            $declaredFileSizeInBytes,
        ));
    }

    public static function contentDoesNotMatchMimeType(string $declaredMimeType, string $detectedMimeType): self
    {
        return new self(sprintf(
            'The uploaded file is of type \'%s\', not of the declared type \'%s\'.',
            $detectedMimeType,
            $declaredMimeType,
        ));
    }
}
