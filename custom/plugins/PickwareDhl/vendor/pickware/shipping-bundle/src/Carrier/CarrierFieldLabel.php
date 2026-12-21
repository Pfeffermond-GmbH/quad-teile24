<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier;

use Closure;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Names a field path from a carrier error (`consignee.address.postalCode`) as the Administration does („Postleitzahl der Lieferadresse“).
 */
#[Exclude]
final class CarrierFieldLabel
{
    private function __construct() {}

    /**
     * The address comes from any segment, the field from the last one; a path of one segment names the field alone.
     * The carrier maps each segment, lowercased and without "_", "-", spaces and list indices, to its meaning.
     *
     * @param Closure(string): ?CarrierAddressRole $getAddressRole
     * @param Closure(string): ?CarrierAddressField $getAddressField
     */
    public static function fromFieldPath(string $fieldPath, Closure $getAddressRole, Closure $getAddressField): ?TranslatedText
    {
        $segments = preg_split('/[.\\/#\\[\\]]+/', $fieldPath, flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $segments = array_map(fn(string $segment) => str_replace(['_', '-', ' '], '', mb_strtolower($segment)), $segments);
        $segments = array_values(array_filter($segments, fn(string $segment) => $segment !== '' && !ctype_digit($segment)));

        $field = $segments === [] ? null : $getAddressField($segments[count($segments) - 1]);
        if ($field === null) {
            return null;
        }
        if (count($segments) === 1) {
            return $field->getLabel();
        }

        $role = null;
        foreach ($segments as $segment) {
            $role = $getAddressRole($segment) ?? $role;
        }

        return $role === null ? null : $field->getLabelOfAddress($role);
    }

    /**
     * Formats "Postleitzahl der Lieferadresse: 'Ungültig.' 'Abholdatum in der Vergangenheit.'"; messages without field share a quote.
     *
     * @param list<array{fieldLabel: ?TranslatedText, message: string}> $messages
     */
    public static function formatMessages(array $messages): TranslatedText
    {
        $germanParts = [];
        $englishParts = [];
        $unlabeledMessages = [];
        foreach ($messages as $message) {
            if ($message['fieldLabel'] === null) {
                $unlabeledMessages[] = $message['message'];

                continue;
            }
            if ($unlabeledMessages !== []) {
                $germanParts[] = sprintf('\'%s\'', implode(' ', $unlabeledMessages));
                $englishParts[] = sprintf('\'%s\'', implode(' ', $unlabeledMessages));
                $unlabeledMessages = [];
            }
            $germanParts[] = sprintf('%s: \'%s\'', $message['fieldLabel']->getGerman(), $message['message']);
            $englishParts[] = sprintf('%s: \'%s\'', $message['fieldLabel']->getEnglish(), $message['message']);
        }
        if ($unlabeledMessages !== []) {
            $germanParts[] = sprintf('\'%s\'', implode(' ', $unlabeledMessages));
            $englishParts[] = sprintf('\'%s\'', implode(' ', $unlabeledMessages));
        }

        return new TranslatedText(german: implode(' ', $germanParts), english: implode(' ', $englishParts));
    }
}
