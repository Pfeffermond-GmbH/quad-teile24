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

#[Exclude]
readonly class McpSettingOption
{
    /**
     * @param string|int $value the value the setting stores
     * @param ?Translation $label the name the merchant knows the option by from the administration, when the value does not
     *     already say it
     */
    public function __construct(
        public string|int $value,
        public ?Translation $label = null,
    ) {}

    /**
     * @return array{value: string|int, label?: array{de: string, en: string}}
     */
    public function describe(): array
    {
        return $this->label === null ? ['value' => $this->value] : [
            'value' => $this->value,
            'label' => $this->label->toArray(),
        ];
    }

    public function describeInline(): string
    {
        return $this->label === null ? sprintf('`%s`', $this->value) : sprintf('`%s` (%s)', $this->value, McpSetting::describeTranslation($this->label));
    }
}
