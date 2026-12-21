<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration\Description;

use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class TranslatedText implements JsonSerializable
{
    public function __construct(
        private readonly string $german,
        private readonly string $english,
    ) {}

    public function getGerman(): string
    {
        return $this->german;
    }

    public function getEnglish(): string
    {
        return $this->english;
    }

    /**
     * @param array{'de-DE': string, 'en-GB': string} $array
     */
    public static function fromArray(array $array): self
    {
        return new self(german: $array['de-DE'], english: $array['en-GB']);
    }

    /**
     * @return array{'de-DE': string, 'en-GB': string}
     */
    public function jsonSerialize(): array
    {
        return [
            'de-DE' => $this->german,
            'en-GB' => $this->english,
        ];
    }
}
