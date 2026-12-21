<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox\Model;

use JsonSerializable;
use Pickware\DalBundle\Translation;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class InboxMessageAgentSnapshot implements JsonSerializable
{
    public function __construct(
        private Translation $label,
    ) {}

    public function getLabel(): Translation
    {
        return $this->label;
    }

    /**
     * @return array{label: array<string, string>}
     */
    public function jsonSerialize(): array
    {
        return [
            'label' => $this->label->jsonSerialize(),
        ];
    }

    /**
     * @param array{label: array<string, string>} $array
     */
    public static function fromArray(array $array): self
    {
        return new self(
            Translation::fromArray($array['label']),
        );
    }
}
