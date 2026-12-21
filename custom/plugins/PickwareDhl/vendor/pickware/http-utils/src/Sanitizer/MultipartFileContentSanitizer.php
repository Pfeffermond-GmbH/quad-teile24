<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\HttpUtils\Sanitizer;

// Keeps uploaded files (customer data, megabytes of binary) out of the HTTP log.
class MultipartFileContentSanitizer implements HttpSanitizer
{
    public function filterHeader(string $headerName, string $headerValue): string
    {
        return $headerValue;
    }

    public function filterBody(string $body): string
    {
        if (preg_match('/^--([^\\r\\n]+)\\r\\n/', $body, $matches) !== 1) {
            return $body;
        }

        $parts = explode("\r\n--" . $matches[1], $body);
        foreach ($parts as $index => $part) {
            $headerEnd = mb_strpos($part, "\r\n\r\n", 0, '8bit');
            if ($headerEnd === false || !str_contains(mb_substr($part, 0, $headerEnd, '8bit'), 'filename=')) {
                continue;
            }
            $content = mb_substr($part, $headerEnd + 4, null, '8bit');
            $parts[$index] = sprintf(
                '%s[%d bytes omitted]',
                mb_substr($part, 0, $headerEnd + 4, '8bit'),
                mb_strlen($content, '8bit'),
            );
        }

        return implode("\r\n--" . $matches[1], $parts);
    }
}
