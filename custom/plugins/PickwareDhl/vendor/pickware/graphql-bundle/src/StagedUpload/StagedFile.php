<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\StagedUpload;

use Closure;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * A file the calling API client uploaded beforehand, handed to a mutation that declares a parameter of this type.
 */
#[Exclude]
final class StagedFile
{
    /**
     * @param Closure(): resource $openStream
     */
    public function __construct(
        private readonly string $fileName,
        private readonly string $mimeType,
        private readonly int $fileSizeInBytes,
        private readonly Closure $openStream,
    ) {}

    public function getFileName(): string
    {
        return $this->fileName;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getFileSizeInBytes(): int
    {
        return $this->fileSizeInBytes;
    }

    /**
     * @return resource the caller closes it
     */
    public function openStream()
    {
        return ($this->openStream)();
    }
}
