<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use Shopware\Core\Framework\Context;

#[McpInstructionsProvider]
class GuidanceInstructionsProvider implements McpInstructionsProviderInterface
{
    public function __construct(
        private readonly GuidanceRegistry $guidanceRegistry,
    ) {}

    public function getInstructions(Context $context): string
    {
        $catalogLines = [];
        foreach ($this->guidanceRegistry->getCatalog() as $name => $guidance) {
            $catalogLines[] = sprintf('- %s — %s', $name, $guidance['description']);
        }

        if ($catalogLines === []) {
            return '';
        }

        $catalogList = implode("\n", $catalogLines);

        return <<<INSTRUCTIONS
            The following guidance entries provide specialized instructions for specific tasks.
            When a task matches a guidance entry's description, call `activate_guidance` with the entry's name to load its full instructions before proceeding.
            Available guidance:

            {$catalogList}
            INSTRUCTIONS;
    }
}
