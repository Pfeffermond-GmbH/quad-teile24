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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Base class for guidance providers whose name, description, and instructions live in a markdown file
 * structured like a SKILL.md file. Subclasses only point at the file; this class parses it lazily.
 */
#[Exclude]
abstract class AbstractMarkdownGuidanceProvider implements McpGuidanceProviderInterface
{
    /** @var array<string, MarkdownGuidance> */
    private array $guidanceByFilePath = [];

    abstract protected function getGuidanceFilePath(): string;

    public function getName(): string
    {
        return $this->getGuidance()->name;
    }

    public function getDescription(): string
    {
        return $this->getGuidance()->description;
    }

    public function getInstructions(): string
    {
        return $this->getGuidance()->instructions;
    }

    public function getRelevantTools(): array
    {
        return $this->getGuidance()->relevantTools;
    }

    private function getGuidance(): MarkdownGuidance
    {
        $guidanceFilePath = $this->getGuidanceFilePath();

        return $this->guidanceByFilePath[$guidanceFilePath] ??= MarkdownGuidance::fromFile($guidanceFilePath);
    }
}
