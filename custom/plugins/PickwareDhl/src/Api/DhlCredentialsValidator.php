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

use GuzzleHttp\Exception\BadResponseException;
use Pickware\PickwareDhl\Api\Requests\CreateLabelsRequest;
use Pickware\PickwareDhl\Config\DhlConfig;
use Pickware\ShippingBundle\Carrier\Capabilities\CredentialsValidationResult;
use Pickware\ShippingBundle\Config\Config;
use Shopware\Core\Framework\Context;

class DhlCredentialsValidator
{
    public function __construct(
        private readonly DhlParcelApiClientFactory $apiClientFactory,
    ) {}

    public function validateCredentials(Config $carrierConfig, Context $context): CredentialsValidationResult
    {
        $apiClient = $this->apiClientFactory->createParcelApiClient(
            (new DhlConfig($carrierConfig))->getDhlParcelApiClientConfig(DhlParcelDeSubSystem::Parcels),
            DhlParcelDeSubSystem::Parcels,
            $context,
        );

        try {
            $apiClient->send(new CreateLabelsRequest(
                shipments: [],
                options: new DhlLabelRequestOptions(mustEncode: false, printFormat: null),
            ));
        } catch (DhlAuthenticationException $exception) {
            return CredentialsValidationResult::invalid($exception->serializeToJsonApiError()->getDetail());
        } catch (DhlApiUnavailableException $exception) {
            return CredentialsValidationResult::carrierUnavailable($exception->serializeToJsonApiError()->getDetail());
        } catch (DhlApiClientCredentialsException $exception) {
            throw $exception;
        } catch (DhlApiClientException $exception) {
            $previous = $exception->getPrevious();
            // The check sends a deliberately empty label request, so a validation rejection proves that authentication succeeded.
            if (!$previous instanceof BadResponseException || $previous->getResponse()->getStatusCode() !== 400) {
                throw $exception;
            }
        }

        return CredentialsValidationResult::valid();
    }
}
