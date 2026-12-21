<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Api\Requests;

use GuzzleHttp\Psr7\MultipartStream;
use GuzzleHttp\Psr7\Request;

class UploadCustomsDocumentRequest extends Request
{
    private const MAX_FILE_NAME_LENGTH = 60;

    public function __construct(string $fileName, string $mimeType, string $content)
    {
        $body = new MultipartStream([
            [
                'name' => 'documents[0].documentType',
                'contents' => 'Invoice',
            ],
            [
                'name' => 'documents[0].data',
                'contents' => $content,
                'filename' => self::shortenFileName($fileName),
                'headers' => ['Content-Type' => $mimeType],
            ],
        ]);

        parent::__construct(
            'POST',
            'customs-documents',
            ['Content-Type' => sprintf('multipart/form-data; boundary=%s', $body->getBoundary())],
            $body,
        );
    }

    private static function shortenFileName(string $fileName): string
    {
        if (mb_strlen($fileName) <= self::MAX_FILE_NAME_LENGTH) {
            return $fileName;
        }
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        $suffix = $extension === '' ? '' : sprintf('.%s', $extension);

        return mb_substr(pathinfo($fileName, PATHINFO_FILENAME), 0, self::MAX_FILE_NAME_LENGTH - mb_strlen($suffix)) . $suffix;
    }
}
