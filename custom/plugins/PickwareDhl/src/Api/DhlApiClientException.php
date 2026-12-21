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

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use JsonException;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\PhpStandardLibrary\Json\Json;
use function Pickware\PhpStandardLibrary\Language\makeSentence;
use Pickware\PickwareDhl\Adapter\DhlAdapterException;
use Pickware\PickwareDhl\DhlHelpcenterArticle;
use Pickware\PickwareDhl\Installation\DhlCarrier;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Pickware\ShippingBundle\ErrorLinks\AdministrationPage;
use Pickware\ShippingBundle\ErrorLinks\ShippingErrorLinks;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(Response::HTTP_BAD_REQUEST)]
class DhlApiClientException extends DhlAdapterException
{
    private const OAUTH_INVALID_GRANT_ERROR = 'invalid_grant';
    private const OAUTH_INVALID_CLIENT_ERROR = 'invalid_client';
    private const ERROR_MESSAGE_PARSING_FAILED = 'Error message parsing failed. Please contact support.';
    private const ERROR_MESSAGE_UNSUPPORTED_FORMAT = 'The API returned an unsupported response format. Please try again later.';

    public static function noBillingNumberConfiguredForProduct(DhlProduct $product): self
    {
        $configurationPage = self::getConfigurationPage()->showingField('billingNumber' . $product->getCode());
        $fieldLabel = self::getBillingNumberFieldLabel($product);

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Billing number missing',
                'de' => 'Abrechnungsnummer fehlt',
            ],
            'detail' => [
                'en' => sprintf(
                    'There is no billing number for the product "%s". Enter it in the field "%s" in %s, or import it '
                        . 'with "Retrieve contract data".',
                    $product->getName(),
                    $fieldLabel->getEnglish(),
                    $configurationPage->getLocation()->getEnglish(),
                ),
                'de' => sprintf(
                    'Für das Produkt „%s“ ist keine Abrechnungsnummer hinterlegt. Trage sie im Feld „%s“ unter %s ein '
                        . 'oder übernimm sie mit „Vertragsdaten abrufen“.',
                    $product->getName(),
                    $fieldLabel->getGerman(),
                    $configurationPage->getLocation()->getGerman(),
                ),
            ],
            'links' => ShippingErrorLinks::create(
                administrationPage: $configurationPage,
                helpcenterArticle: DhlHelpcenterArticle::missingBillingNumber(),
            ),
            'meta' => [
                'productName' => $product->getName(),
            ],
        ]));
    }

    public static function billingNumberHasInvalidLength(DhlProduct $product): self
    {
        $configurationPage = self::getConfigurationPage()->showingField('billingNumber' . $product->getCode());
        $fieldLabel = self::getBillingNumberFieldLabel($product);

        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Billing number invalid',
                'de' => 'Abrechnungsnummer ungültig',
            ],
            'detail' => [
                'en' => sprintf(
                    'The billing number for the product "%s" must consist of %d characters. Correct it in the field "%s" '
                        . 'in %s, or import it with "Retrieve contract data".',
                    $product->getName(),
                    DhlBillingInformation::BILLING_NUMBER_LENGTH,
                    $fieldLabel->getEnglish(),
                    $configurationPage->getLocation()->getEnglish(),
                ),
                'de' => sprintf(
                    'Die Abrechnungsnummer für das Produkt „%s“ muss aus %d Zeichen bestehen. Korrigiere sie im Feld '
                        . '„%s“ unter %s oder übernimm sie mit „Vertragsdaten abrufen“.',
                    $product->getName(),
                    DhlBillingInformation::BILLING_NUMBER_LENGTH,
                    $fieldLabel->getGerman(),
                    $configurationPage->getLocation()->getGerman(),
                ),
            ],
            'links' => ShippingErrorLinks::create(
                administrationPage: $configurationPage,
                helpcenterArticle: DhlHelpcenterArticle::billingNumberNotAvailable(),
            ),
            'meta' => [
                'productName' => $product->getName(),
            ],
        ]));
    }

    public static function emailAddressMissingForParcelOutletRouting(): self
    {
        $shippingMethodsPage = AdministrationPage::shippingMethods();

        return new self(
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Email address for retail outlet routing missing',
                    'de' => 'E-Mail-Adresse für Filial-Routing fehlt',
                ],
                'detail' => [
                    'en' => sprintf(
                        '"Retail outlet routing" requires the email address of the recipient. Enable "Transfer '
                            . 'customer email address to the shipping service provider" in the shipping method in '
                            . '%s.',
                        $shippingMethodsPage->getLocation()->getEnglish(),
                    ),
                    'de' => sprintf(
                        '„Filial-Routing“ verlangt die E-Mail-Adresse des Empfängers. Aktiviere „E-Mail-Adresse des '
                            . 'Kunden an den Versanddienstleister übermitteln“ in der Versandart unter %s.',
                        $shippingMethodsPage->getLocation()->getGerman(),
                    ),
                ],
                'links' => ShippingErrorLinks::create(administrationPage: $shippingMethodsPage),
            ]),
        );
    }

    public static function authenticationError(ClientException $previous): self
    {
        $errorMessage = self::getErrorMessageFromJsonResponse((string)$previous->getResponse()->getBody());
        $configurationPage = self::getConfigurationPage();
        $helpcenterArticle = DhlHelpcenterArticle::forDhlErrorMessage($errorMessage);

        return new DhlAuthenticationException(
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'DHL rejected the credentials',
                    'de' => 'DHL hat die Zugangsdaten abgelehnt',
                ],
                'detail' => [
                    'en' => sprintf(
                        'The stored credentials are invalid, or the user is not allowed to create shipping labels. '
                            . 'Check the card "DHL Business Customer Portal credentials" in %s.',
                        $configurationPage->getLocation()->getEnglish(),
                    ),
                    'de' => sprintf(
                        'Die hinterlegten Zugangsdaten sind ungültig oder der Benutzer darf keine Versandetiketten '
                            . 'erstellen. Prüfe die Karte „Zugangsdaten DHL Geschäftskundenportal“ unter %s.',
                        $configurationPage->getLocation()->getGerman(),
                    ),
                ],
                'links' => ShippingErrorLinks::create(
                    administrationPage: $configurationPage,
                    helpcenterArticle: $helpcenterArticle ?? DhlHelpcenterArticle::credentialsInvalidOrWithoutPermission(),
                ),
                'meta' => [
                    'error' => $errorMessage,
                ],
            ]),
            $previous,
        );
    }

    // Unlike creating labels, retrieving the contract data uses the credentials entered in the configuration form.
    public static function contractDataCredentialsRejected(DhlAuthenticationException $previous): self
    {
        $configurationPage = self::getConfigurationPage()->showingField('username');

        return new DhlAuthenticationException(
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'DHL rejected the credentials',
                    'de' => 'DHL hat die Zugangsdaten abgelehnt',
                ],
                'detail' => [
                    'en' => sprintf(
                        'DHL rejected the entered credentials. Check the "Username" and the "Password" in the card '
                            . '"DHL Business Customer Portal credentials" in %s.',
                        $configurationPage->getLocation()->getEnglish(),
                    ),
                    'de' => sprintf(
                        'DHL hat die eingegebenen Zugangsdaten abgelehnt. Prüfe „Benutzername“ und „Passwort“ in der '
                            . 'Karte „Zugangsdaten DHL Geschäftskundenportal“ unter %s.',
                        $configurationPage->getLocation()->getGerman(),
                    ),
                ],
                'links' => ShippingErrorLinks::create(
                    administrationPage: $configurationPage,
                    helpcenterArticle: DhlHelpcenterArticle::credentialsNoLongerAccepted(),
                ),
            ]),
            $previous,
        );
    }

    // The returns API of DHL rejects the credentials that the account API accepts, e.g. when DHL Retoure Online is
    // not booked for the account.
    public static function returnReceiversRejected(DhlAuthenticationException $previous): self
    {
        $configurationPage = self::getConfigurationPage();

        return new DhlAuthenticationException(
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Return recipients not retrieved',
                    'de' => 'Retourenempfänger nicht abgerufen',
                ],
                'detail' => [
                    'en' => sprintf(
                        'DHL rejected retrieving the return recipients. Check whether DHL Retoure Online is enabled '
                            . 'for the account, or enter the IDs manually under "Return recipients" in %s.',
                        $configurationPage->getLocation()->getEnglish(),
                    ),
                    'de' => sprintf(
                        'DHL hat das Abrufen der Retourenempfänger abgelehnt. Prüfe, ob DHL Retoure Online für den '
                            . 'Zugang freigeschaltet ist, oder trage die IDs unter %s im Bereich „Retourenempfänger“ '
                            . 'ein.',
                        $configurationPage->getLocation()->getGerman(),
                    ),
                ],
                'links' => ShippingErrorLinks::create(
                    administrationPage: $configurationPage,
                    helpcenterArticle: DhlHelpcenterArticle::returnReceivers(),
                ),
            ]),
            $previous,
        );
    }

    public static function clientCredentialsError(ClientException $previous): self
    {
        $errorMessage = self::getErrorMessageFromJsonResponse((string)$previous->getResponse()->getBody());

        return new DhlApiClientCredentialsException(
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'DHL rejected the Pickware integration',
                    'de' => 'DHL hat die Pickware-Integration abgelehnt',
                ],
                'detail' => [
                    'en' => 'DHL rejected the Pickware integration. The stored DHL credentials are not the cause.',
                    'de' => 'DHL hat die Pickware-Integration abgelehnt. Die hinterlegten DHL-Zugangsdaten sind nicht die Ursache.',
                ],
                'meta' => [
                    'error' => $errorMessage,
                ],
            ]),
            $previous,
        );
    }

    public static function fromConnectException(ConnectException $e): self
    {
        return new DhlApiUnavailableException(
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'DHL not reachable',
                    'de' => 'DHL nicht erreichbar',
                ],
                'detail' => [
                    'en' => 'DHL is not reachable. Try again later, or ask the hosting provider whether connections '
                        . 'to DHL are blocked.',
                    'de' => 'DHL ist nicht erreichbar. Versuche es später erneut oder lass den Hoster prüfen, ob '
                        . 'Verbindungen zu DHL blockiert werden.',
                ],
                'links' => ShippingErrorLinks::create(helpcenterArticle: DhlHelpcenterArticle::connectionBlocked()),
            ]),
            $e,
        );
    }

    public static function fromClientException(ClientException $e): self
    {
        $responseBody = (string)$e->getResponse()->getBody();
        if (self::isOAuthError($responseBody, self::OAUTH_INVALID_CLIENT_ERROR)) {
            return self::clientCredentialsError($e);
        }
        if (
            $e->getResponse()->getStatusCode() === Response::HTTP_UNAUTHORIZED
            || self::isOAuthError($responseBody, self::OAUTH_INVALID_GRANT_ERROR)
        ) {
            return self::authenticationError($e);
        }

        $errorMessage = self::getErrorMessageFromJsonResponse($responseBody);

        return new self(
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Rejected by DHL',
                    'de' => 'Von DHL abgelehnt',
                ],
                'detail' => match ($errorMessage) {
                    self::ERROR_MESSAGE_PARSING_FAILED, self::ERROR_MESSAGE_UNSUPPORTED_FORMAT => [
                        'en' => 'DHL rejected the operation. The reason is unclear.',
                        'de' => 'DHL hat den Vorgang abgelehnt. Der Grund ist unklar.',
                    ],
                    default => [
                        'en' => sprintf('DHL rejected the operation: \'%s\'', $errorMessage),
                        'de' => sprintf('DHL hat den Vorgang abgelehnt: \'%s\'', $errorMessage),
                    ],
                },
                'links' => ShippingErrorLinks::create(
                    helpcenterArticle: match ($errorMessage) {
                        self::ERROR_MESSAGE_PARSING_FAILED => DhlHelpcenterArticle::errorMessageParsingFailed(),
                        self::ERROR_MESSAGE_UNSUPPORTED_FORMAT => null,
                        default => DhlHelpcenterArticle::forDhlErrorMessage($errorMessage),
                    },
                ),
                'meta' => [
                    'error' => $errorMessage,
                ],
            ]),
            $e,
        );
    }

    public static function fromServerException(ServerException $e): self
    {
        $errorMessage = self::getErrorMessageFromJsonResponse((string)$e->getResponse()->getBody());
        $hasDhlMessage = !in_array(
            $errorMessage,
            [
                self::ERROR_MESSAGE_PARSING_FAILED,
                self::ERROR_MESSAGE_UNSUPPORTED_FORMAT,
            ],
            true,
        );
        $nextStep = [
            'en' => 'Try again later.',
            'de' => 'Versuche es später erneut.',
        ];

        return new DhlApiUnavailableException(
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'DHL currently not available',
                    'de' => 'DHL gerade nicht verfügbar',
                ],
                'detail' => $hasDhlMessage ? [
                    'en' => sprintf('DHL is currently not available and reports: \'%s\' %s', makeSentence($errorMessage), $nextStep['en']),
                    'de' => sprintf('DHL ist gerade nicht verfügbar und meldet: \'%s\' %s', makeSentence($errorMessage), $nextStep['de']),
                ] : [
                    'en' => 'DHL is currently not available. ' . $nextStep['en'],
                    'de' => 'DHL ist gerade nicht verfügbar. ' . $nextStep['de'],
                ],
                'links' => ShippingErrorLinks::create(helpcenterArticle: DhlHelpcenterArticle::outage()),
                'meta' => [
                    'error' => $errorMessage,
                ],
            ]),
            $e,
        );
    }

    private static function getConfigurationPage(): AdministrationPage
    {
        return AdministrationPage::carrierConfiguration(DhlCarrier::TECHNICAL_NAME, 'DHL');
    }

    private static function getBillingNumberFieldLabel(DhlProduct $product): TranslatedText
    {
        return match ($product->getCode()) {
            DhlProduct::CODE_DHL_RETURNS => new TranslatedText(
                german: 'Abrechnungsnummer DHL Retoure (Beilegeretoure)',
                english: 'Billing number DHL Retoure (Enclosed return)',
            ),
            default => new TranslatedText(
                german: 'Abrechnungsnummer ' . $product->getName(),
                english: 'Billing number ' . $product->getName(),
            ),
        };
    }

    private static function isOAuthError(string $responseBody, string $oAuthErrorCode): bool
    {
        try {
            $data = Json::decodeToObject($responseBody);
        } catch (JsonException) {
            return false;
        }

        if (!property_exists($data, 'detail') || !is_string($data->detail)) {
            return false;
        }

        return str_contains($data->detail, $oAuthErrorCode);
    }

    private static function getErrorMessageFromJsonResponse(string $responseBody): string
    {
        try {
            $data = Json::decodeToObject($responseBody);
        } catch (JsonException) {
            $data = null;
        }

        $errorMessage = '';
        if ($data !== null) {
            if (property_exists($data, 'detail') && $data->detail !== '') {
                $errorMessage = $data->detail;
            } elseif (
                property_exists($data, 'status')
                && is_object($data->status)
                && property_exists($data->status, 'detail')
                && is_string($data->status->detail)
                && $data->status->detail !== ''
            ) {
                // Some DHL Parcel API endpoints (e.g. create/delete labels) do not respond with a flat
                // `detail` property, but nest the error detail in a `status` object instead.
                $errorMessage = $data->status->detail;
            }

            if (property_exists($data, 'items')) {
                foreach ($data->items as $item) {
                    foreach ($item->validationMessages as $validationMessage) {
                        $errorMessage .= sprintf('%s ', $validationMessage->validationMessage);
                    }
                }
            }

            if ($errorMessage === '') {
                $errorMessage = self::ERROR_MESSAGE_PARSING_FAILED;
            }
        } else {
            $errorMessage = self::ERROR_MESSAGE_UNSUPPORTED_FORMAT;
        }

        return trim($errorMessage);
    }
}
