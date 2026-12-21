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
class DhlPostNumber
{
    private const LABEL = '(?:dhl\\s*-?\\s*)?(?:post\\s*-?\\s*(?:nummer|nr\\.?)|kunden\\s*-?\\s*(?:nummer|nr\\.?))|dhl|pn|nr\\.?';
    private const OTHER_NUMBER_LABEL = '\\b(?:tel|fon|fax|ruf|ref|order|mobil)|handy|phone|bestell|auftrag|rechnung|invoice|referenz|kommission|filiale|packstation|paketshop';

    /**
     * A line of the address addition holds the post number when it ends in the only number on that line. Behind a
     * known label such as "DHL:" or "Postnummer", the number may be grouped with whitespace or hyphens. Behind any
     * other text it must be written without separators, and text that names a phone, order or post office number
     * makes it ambiguous.
     */
    public static function fromAddressAddition(string $addressAddition): ?string
    {
        $postNumbers = [];
        foreach (explode(';', $addressAddition) as $line) {
            $digits = self::fromLine($line);
            if ($digits !== null && preg_match('/^[0-9]{6,10}$/', $digits) === 1) {
                $postNumbers[] = $digits;
            }
        }

        return count($postNumbers) === 1 ? $postNumbers[0] : null;
    }

    private static function fromLine(string $line): ?string
    {
        if (preg_match('/^\\s*(?:(?:' . self::LABEL . ')\\s*[:.-]?\\s*)?([0-9][0-9\\s-]*[0-9])\\s*$/iu', $line, $match) === 1) {
            return preg_replace('/[\\s-]/u', '', $match[1]);
        }
        if (
            preg_match('/^(\\D*)([0-9]+)\\s*$/u', $line, $match) === 1
            && preg_match('/' . self::OTHER_NUMBER_LABEL . '/iu', $match[1]) !== 1
        ) {
            return $match[2];
        }

        return null;
    }
}
