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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DocumentContents
{
    private const TEXT_MIME_TYPES = [
        'application/json',
        'application/xml',
    ];

    public function __construct(
        private readonly ?string $fileName,
        private readonly string $mimeType,
        private readonly string $contents,
    ) {}

    public function getFileName(): ?string
    {
        return $this->fileName;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getContents(): string
    {
        return $this->contents;
    }

    public function getSizeInBytes(): int
    {
        return mb_strlen($this->contents, '8bit');
    }

    public function isText(): bool
    {
        $isTextMimeType = str_starts_with($this->mimeType, 'text/') || in_array($this->mimeType, self::TEXT_MIME_TYPES, true);

        return $isTextMimeType && mb_check_encoding($this->contents, 'UTF-8');
    }
}
