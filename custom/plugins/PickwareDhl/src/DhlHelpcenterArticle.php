<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl;

use Pickware\ShippingBundle\ErrorLinks\HelpcenterArticle;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class DhlHelpcenterArticle
{
    private const KNOWN_ERROR_MESSAGES_GERMAN_URL = 'https://help.pickware.com/de/articles/659787-bekannte-fehlermeldungen-bei-dhl';
    private const KNOWN_ERROR_MESSAGES_ENGLISH_URL = 'https://help.pickware.com/en/articles/659787-known-dhl-error-messages';
    private const SETUP_GERMAN_URL = 'https://help.pickware.com/de/articles/659846-wie-kann-ich-dhl-fur-pickware-einrichten';
    private const SETUP_ENGLISH_URL = 'https://help.pickware.com/en/articles/659846-how-do-i-set-up-dhl-for-pickware';
    private const SHIPPING_METHODS_GERMAN_URL = 'https://help.pickware.com/de/articles/659838-wie-konfiguriere-ich-die-versandarten-damit-automatisch-die-korrekten-produkte-der-versanddienstleister-ausgewahlt-werden';
    private const SHIPPING_METHODS_ENGLISH_URL = 'https://help.pickware.com/en/articles/659838-how-do-i-configure-shipping-methods-so-that-the-correct-carrier-products-are-selected-automatically';

    /**
     * Sections of the article on known DHL error messages, by a part of the message that DHL rejects with.
     */
    private const KNOWN_ERROR_MESSAGE_SECTIONS = [
        'Die ausgewählte Abrechnungsnummer steht nicht zur Verfügung' => 'h_01HA6ZPBFXG6SG457HMXPHV4R8',
        'Das angegebene Produkt ist für das Land nicht verfügbar' => '01J57X225A72MV8X1ATMEQCTVK',
        'Der Parameter name muss zwischen 1 und 50 Zeichen lang sein' => 'h_01JMKSWE60HEBFV83XSTQZK5T5',
        'Sorry, this recipient is not available' => 'h_01KB03F2FE6G0BFYR6ZQ9GJ69W',
        'Großkundenempfänger konnte nicht gefunden werden' => 'h_01K9EV0404DX27JHTNET3PNW91',
        'security profile enhanced not allowed' => 'h_01K83N3J4V6E25MTM9SH7ZMBEA',
        'User not found or password invalid' => 'h_01HJQZ8PK88FYNZX324P7J3JWK',
        'Invalid user credentials' => 'h_01KVERSAND_DHL_INVALID_GRANT',
        'Unknown group profile' => 'h_01HA6X7W807ADNT6GEY4X85HFC',
        'invalid printer settings' => 'h_01HA6X8Q50891J4D83BCESV9TZ',
        'Ungültige Druckeinstellungen' => 'h_01HA6X8Q50891J4D83BCESV9TZ',
    ];

    public static function forDhlErrorMessage(string $dhlErrorMessage): ?HelpcenterArticle
    {
        foreach (self::KNOWN_ERROR_MESSAGE_SECTIONS as $messagePart => $section) {
            if (mb_stripos($dhlErrorMessage, $messagePart) !== false) {
                return self::knownErrorMessagesSection($section);
            }
        }

        return null;
    }

    public static function errorMessageParsingFailed(): HelpcenterArticle
    {
        return self::knownErrorMessagesSection('h_252_dhl_error_message_parsing_failed');
    }

    public static function missingBillingNumber(): HelpcenterArticle
    {
        return self::knownErrorMessagesSection('h_01KVERSAND_DHL_NO_BILLING');
    }

    public static function billingNumberNotAvailable(): HelpcenterArticle
    {
        return self::knownErrorMessagesSection('h_01HA6ZPBFXG6SG457HMXPHV4R8');
    }

    public static function credentialsInvalidOrWithoutPermission(): HelpcenterArticle
    {
        return self::knownErrorMessagesSection('h_01KVERSAND_DHL_RECHTE');
    }

    public static function credentialsNoLongerAccepted(): HelpcenterArticle
    {
        return self::knownErrorMessagesSection('h_01KVERSAND_DHL_INVALID_GRANT');
    }

    public static function connectionBlocked(): HelpcenterArticle
    {
        return self::knownErrorMessagesSection('h_01KVERSAND_DHL_OAUTH');
    }

    public static function outage(): HelpcenterArticle
    {
        return self::knownErrorMessagesSection('h_01KVERSAND_DHL_GONE');
    }

    public static function senderAddressMissingName(): HelpcenterArticle
    {
        return self::knownErrorMessagesSection('h_01HA6ZF8ZYSYE5MYPQ8TNDQ44B');
    }

    public static function returnReceivers(): HelpcenterArticle
    {
        return new HelpcenterArticle(
            germanUrl: self::SETUP_GERMAN_URL . '#h_01J1PY10T0PVG7B3N2GDC6TKEQ',
            englishUrl: self::SETUP_ENGLISH_URL . '#h_01J1PY10T0PVG7B3N2GDC6TKEQ',
        );
    }

    public static function paperlessCustoms(): HelpcenterArticle
    {
        // The article has no English translation.
        $url = 'https://help.pickware.com/de/articles/909150-wie-ubertrage-ich-die-handelsrechnung-papierlos-an-dhl#h_86378bb537';

        return new HelpcenterArticle(germanUrl: $url, englishUrl: $url);
    }

    public static function cancellationAfterEndOfDayReport(): HelpcenterArticle
    {
        return new HelpcenterArticle(
            germanUrl: 'https://help.pickware.com/de/articles/659791-wie-storniere-ich-versandetiketten#h_01KVERSAND_STORNO_DHL_SW6',
            englishUrl: 'https://help.pickware.com/en/articles/659791-how-do-i-cancel-shipping-labels#h_01KVERSAND_STORNO_DHL_SW6',
        );
    }

    public static function shippingMethodProducts(): HelpcenterArticle
    {
        return new HelpcenterArticle(
            germanUrl: self::SHIPPING_METHODS_GERMAN_URL,
            englishUrl: self::SHIPPING_METHODS_ENGLISH_URL,
        );
    }

    public static function fallbackParcelWeight(): HelpcenterArticle
    {
        return new HelpcenterArticle(
            germanUrl: self::SHIPPING_METHODS_GERMAN_URL . '#h_01K94X8WGKR6Z9ED41CK9YRRJJ',
            englishUrl: self::SHIPPING_METHODS_ENGLISH_URL . '#h_01K94X8WGKR6Z9ED41CK9YRRJJ',
        );
    }

    public static function senderAddress(): HelpcenterArticle
    {
        return new HelpcenterArticle(
            germanUrl: 'https://help.pickware.com/de/articles/659293-welche-allgemeinen-einstellungen-fur-versandlabel-gibt-es#h_01J1PW8JS1TRMGCK5FNG1XHBRC',
            englishUrl: 'https://help.pickware.com/en/articles/659293-what-general-settings-are-available-for-shipping-labels#h_01J1PW8JS1TRMGCK5FNG1XHBRC',
        );
    }

    private static function knownErrorMessagesSection(string $section): HelpcenterArticle
    {
        return new HelpcenterArticle(
            germanUrl: self::KNOWN_ERROR_MESSAGES_GERMAN_URL . '#' . $section,
            englishUrl: self::KNOWN_ERROR_MESSAGES_ENGLISH_URL . '#' . $section,
        );
    }
}
