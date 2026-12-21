<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\AddressCheck\Model;

use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class AddressCheckFinding implements JsonSerializable
{
    public const SOURCE_RULES = 'rules';

    /**
     * @param string $source `self::SOURCE_RULES` or the technical name of the carrier that reported the finding
     */
    public function __construct(
        private readonly AddressCheckFindingField $field,
        private readonly string $code,
        private readonly string $message,
        private readonly AddressCheckFindingSeverity $severity,
        private readonly string $source,
        private readonly ?string $suggestion,
    ) {}

    public function getField(): AddressCheckFindingField
    {
        return $this->field;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getSeverity(): AddressCheckFindingSeverity
    {
        return $this->severity;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getSuggestion(): ?string
    {
        return $this->suggestion;
    }

    /**
     * @return array{field: string, code: string, message: string, severity: string, source: string, suggestion: ?string}
     */
    public function jsonSerialize(): array
    {
        return [
            'field' => $this->field->value,
            'code' => $this->code,
            'message' => $this->message,
            'severity' => $this->severity->value,
            'source' => $this->source,
            'suggestion' => $this->suggestion,
        ];
    }

    /**
     * @param array{field: string, code: string, message: string, severity: string, source: string, suggestion?: ?string} $array
     */
    public static function fromArray(array $array): self
    {
        return new self(
            field: AddressCheckFindingField::from($array['field']),
            code: $array['code'],
            message: $array['message'],
            severity: AddressCheckFindingSeverity::from($array['severity']),
            source: $array['source'],
            suggestion: $array['suggestion'] ?? null,
        );
    }
}
