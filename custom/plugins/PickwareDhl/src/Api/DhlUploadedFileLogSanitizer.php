<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Api;

use Pickware\HttpUtils\Sanitizer\HttpSanitizer;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

// Keeps the files uploaded to DHL (order documents with end-customer data) out of the HTTP log.
#[Exclude]
class DhlUploadedFileLogSanitizer implements HttpSanitizer
{
    public function filterHeader(string $headerName, string $headerValue): string
    {
        return $headerValue;
    }

    public function filterBody(string $body): string
    {
        if (preg_match('/\\A--([^\\r\\n]+)\\r\\n/', $body, $matches) !== 1) {
            return $body;
        }
        $parts = explode(sprintf('--%s', $matches[1]), $body);
        foreach ($parts as $index => $part) {
            $headerEnd = mb_strpos($part, "\r\n\r\n", 0, '8bit');
            if ($headerEnd === false || mb_stripos(mb_substr($part, 0, $headerEnd, '8bit'), 'filename=', 0, '8bit') === false) {
                continue;
            }
            $headers = mb_substr($part, 0, $headerEnd, '8bit');
            $contentLength = mb_strlen($part, '8bit') - $headerEnd - mb_strlen("\r\n\r\n\r\n", '8bit');
            $parts[$index] = sprintf("%s\r\n\r\n[%d bytes omitted]\r\n", $headers, $contentLength);
        }

        return implode(sprintf('--%s', $matches[1]), $parts);
    }
}
