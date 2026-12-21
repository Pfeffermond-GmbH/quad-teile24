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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DhlLabelRequestOptions
{
    public function __construct(
        private readonly bool $mustEncode,
        private readonly ?DhlPrintFormat $printFormat,
        private readonly bool $validate = false,
    ) {}

    /**
     * @return array<string, string>
     */
    public function toQueryParameters(): array
    {
        $queryParameters = [
            'combine' => 'false',
            'mustEncode' => $this->mustEncode ? 'true' : 'false',
        ];
        if ($this->validate) {
            $queryParameters['validate'] = 'true';
        }
        if ($this->printFormat !== null) {
            $queryParameters['printFormat'] = $this->printFormat->value;
            $queryParameters['retourePrintFormat'] = $this->printFormat->value;
        }

        return $queryParameters;
    }

    public function isMustEncode(): bool
    {
        return $this->mustEncode;
    }

    public function getPrintFormat(): ?DhlPrintFormat
    {
        return $this->printFormat;
    }
}
