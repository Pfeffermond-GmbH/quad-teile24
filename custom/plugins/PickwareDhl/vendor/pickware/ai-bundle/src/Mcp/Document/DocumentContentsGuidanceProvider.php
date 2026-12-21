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

use Pickware\AiBundle\Mcp\AbstractMarkdownGuidanceProvider;
use Pickware\AiBundle\Mcp\McpGuidanceProvider;

#[McpGuidanceProvider]
class DocumentContentsGuidanceProvider extends AbstractMarkdownGuidanceProvider
{
    protected function getGuidanceFilePath(): string
    {
        return __DIR__ . '/Resources/document-contents-guidance.md';
    }
}
