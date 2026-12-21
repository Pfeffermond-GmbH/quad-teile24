<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Setting;

use Pickware\DalBundle\Translation;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * A part of the administration that groups settings, as the merchant knows it, such as the restock analysis within
 * ERP. An area without a parent is a settings page.
 */
#[Exclude]
readonly class McpSettingArea
{
    public function __construct(
        public Translation $label,
        public ?self $parent = null,
    ) {}

    public function getPage(): self
    {
        return $this->parent?->getPage() ?? $this;
    }

    /**
     * The labels from the page down to this area, separated by ` > `.
     */
    public function getPath(): Translation
    {
        return $this->getPathBelow(null);
    }

    /**
     * The labels below the given area down to this area, separated by ` > `.
     */
    public function getPathBelow(?self $ancestor): Translation
    {
        if ($this->parent === null || $this->parent === $ancestor) {
            return $this->label;
        }
        $parentPath = $this->parent->getPathBelow($ancestor);

        return new Translation(
            german: sprintf('%s > %s', $parentPath->getGerman(), $this->label->getGerman()),
            english: sprintf('%s > %s', $parentPath->getEnglish(), $this->label->getEnglish()),
        );
    }
}
