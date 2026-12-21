<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration\Controller;

use Closure;
use GuzzleHttp\Exception\ConnectException;
use Pickware\ShippingBundle\Carrier\Capabilities\CredentialsValidationResult;
use Pickware\ShippingBundle\Carrier\CarrierAdapterRegistry;
use Pickware\ShippingBundle\CarrierConfiguration\CarrierConfigurationState;
use Pickware\ShippingBundle\CarrierConfiguration\CarrierConfigurationStatus;
use Pickware\ShippingBundle\CarrierConfiguration\CarrierConfigurationStatusService;
use Pickware\ShippingBundle\CarrierConfiguration\CarrierConfigurationStore;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationAction;
use Pickware\ShippingBundle\Config\Config;
use Pickware\ShippingBundle\Config\ConfigException;
use Pickware\ShippingBundle\ErrorLinks\AdministrationPage;
use Pickware\ShippingBundle\FeaturePermission\PickwareShippingFeaturePermissionsProvider;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Pickware\ValidationBundle\Annotation\JsonParameterAsUuid;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints\Count;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class CarrierConfigurationController
{
    private const MAX_VALUE_COUNT = 100;
    private const VALUES_REASON = 'The values of the fields that the carrier\'s configuration description declares. '
        . 'They differ per carrier, so CarrierConfigurationScope::validateDraft checks them against that description '
        . 'instead of a fixed constraint and answers an unknown field, a value of the wrong type, an option the field '
        . 'does not offer and a text longer than the field allows with a 400 before anything is stored or executed. '
        . 'The store saves the values as JSON through the DAL. carrier-configuration.test.js proves that an unknown '
        . 'field and an invalid value are rejected and that a text with markup and SQL is stored as it was sent.';

    public function __construct(
        private readonly CarrierConfigurationStore $carrierConfigurationStore,
        private readonly CarrierConfigurationStatusService $carrierConfigurationStatusService,
        private readonly CarrierAdapterRegistry $carrierAdapterRegistry,
    ) {}

    /**
     * Returns the values of a scope of a carrier, the values of the default scope that a sales channel scope inherits,
     * and the actions of the carrier's configuration description that the carrier can execute.
     */
    #[Route(
        path: '/api/_action/pickware-shipping/carrier-configuration/{carrierTechnicalName}/values',
        name: 'api.action.pickware-shipping.carrier-configuration.carrier-values',
        defaults: ['_acl' => [PickwareShippingFeaturePermissionsProvider::CONFIGURE_CARRIERS_PRIVILEGE]],
        methods: ['GET'],
    )]
    public function getCarrierValues(
        string $carrierTechnicalName,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^[0-9a-f]{32}$/D'])]
        ?string $salesChannelId = null,
    ): Response {
        $scope = $this->carrierConfigurationStore->findScope($carrierTechnicalName, $salesChannelId);
        $configurationDescription = $this->carrierConfigurationStore->findConfigurationDescription($carrierTechnicalName);
        if ($scope === null || $configurationDescription === null) {
            return ConfigException::notCentrallyConfigured($carrierTechnicalName)
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }

        $values = $scope->getOwnValues();
        // A carrier that is being added starts from the defaults of its form, like a plugin's configuration on installation.
        if ($salesChannelId === null && !$this->carrierConfigurationStore->hasConfiguration($carrierTechnicalName)) {
            $values += $configurationDescription->getDefaultValues();
        }

        return new JsonResponse([
            'values' => (object) $values,
            'inheritedValues' => $scope->getInheritedValues() === null ? null : (object) $scope->getInheritedValues(),
            'executableActionNames' => array_values(array_filter(
                $configurationDescription->getActionNames(),
                fn(string $actionName) => $this->isActionExecutable($carrierTechnicalName, $actionName),
            )),
        ]);
    }

    /**
     * Replaces the values of a scope of a carrier, a null value removes the field from the scope, so that a sales
     * channel inherits it.
     *
     * @param array<string, mixed> $values validated against the carrier's configuration description by the scope
     */
    #[Route(
        path: '/api/_action/pickware-shipping/carrier-configuration/{carrierTechnicalName}/values',
        name: 'api.action.pickware-shipping.carrier-configuration.save-carrier-values',
        defaults: ['_acl' => [PickwareShippingFeaturePermissionsProvider::CONFIGURE_CARRIERS_PRIVILEGE]],
        methods: ['POST'],
    )]
    public function saveCarrierValues(
        string $carrierTechnicalName,
        #[JsonParameterAsUuid] ?string $salesChannelId = null,
        #[JsonParameter(
            validations: [new Count(max: self::MAX_VALUE_COUNT)],
            unconstrainedBecause: self::VALUES_REASON,
        )]
        array $values = [],
    ): Response {
        $scope = $this->carrierConfigurationStore->findScope($carrierTechnicalName, $salesChannelId);
        if ($scope === null) {
            return ConfigException::notCentrallyConfigured($carrierTechnicalName)
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }

        try {
            $scope->validateDraft($values);
        } catch (ConfigException $exception) {
            return $exception->serializeToJsonApiError()->setStatus(Response::HTTP_BAD_REQUEST)->toJsonApiErrorResponse();
        }
        $this->carrierConfigurationStore->setValues($carrierTechnicalName, $salesChannelId, $values);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Executes an action of the carrier's configuration description, the credentials check included, with the posted,
     * possibly unsaved `values` of a scope. A field posted without a value inherits the default scope, even if the
     * sales channel saved its own value. The action runs only when the required fields of its group have a value.
     *
     * @param array<string, mixed> $values validated against the carrier's configuration description by the scope
     */
    #[Route(
        path: '/api/_action/pickware-shipping/carrier-configuration/{carrierTechnicalName}/actions/{actionName}',
        name: 'api.action.pickware-shipping.carrier-configuration.execute-action',
        defaults: ['_acl' => [PickwareShippingFeaturePermissionsProvider::CONFIGURE_CARRIERS_PRIVILEGE]],
        methods: ['POST'],
    )]
    public function executeAction(
        string $carrierTechnicalName,
        string $actionName,
        Context $context,
        #[JsonParameterAsUuid] ?string $salesChannelId = null,
        #[JsonParameter(
            validations: [new Count(max: self::MAX_VALUE_COUNT)],
            unconstrainedBecause: self::VALUES_REASON,
        )]
        array $values = [],
    ): Response {
        $scope = $this->carrierConfigurationStore->findScope($carrierTechnicalName, $salesChannelId);
        $configurationDescription = $this->carrierConfigurationStore->findConfigurationDescription($carrierTechnicalName);
        $group = $configurationDescription?->findGroupWithAction($actionName);
        $executeAction = $this->findActionExecutor($carrierTechnicalName, $actionName, $context);
        if ($scope === null || $group === null || $executeAction === null) {
            return ConfigException::configurationActionNotSupported($carrierTechnicalName, $actionName)
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }
        try {
            $scope->validateDraft($values);
        } catch (ConfigException $exception) {
            return $exception->serializeToJsonApiError()->setStatus(Response::HTTP_BAD_REQUEST)->toJsonApiErrorResponse();
        }
        $scope = $scope->withDraft($values);
        $missingFieldNames = $scope->getMissingFieldNames($group);
        if (count($missingFieldNames) > 0) {
            return ConfigException::missingConfigurationValues($carrierTechnicalName, $missingFieldNames)
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }

        try {
            return new JsonResponse($executeAction(
                new Config(
                    $this->carrierConfigurationStore->getConfigDomain($carrierTechnicalName),
                    $scope->getEffectiveValues(),
                    $configurationDescription,
                    AdministrationPage::carrierConfiguration(
                        $carrierTechnicalName,
                        $this->carrierConfigurationStore->getCarrierName($carrierTechnicalName),
                    ),
                ),
            ));
        } catch (ConfigException $exception) {
            return $exception->serializeToJsonApiError()->setStatus(Response::HTTP_BAD_REQUEST)->toJsonApiErrorResponse();
        }
    }

    #[Route(
        path: '/api/_action/pickware-shipping/carrier-configuration/overview',
        name: 'api.action.pickware-shipping.carrier-configuration.overview',
        defaults: ['_acl' => [PickwareShippingFeaturePermissionsProvider::CONFIGURE_CARRIERS_PRIVILEGE]],
        methods: ['GET'],
    )]
    public function getOverview(): Response
    {
        $statuses = $this->carrierConfigurationStatusService->getCarrierStatuses();
        $getTechnicalNamesInStates = fn(CarrierConfigurationState ...$states) => array_values(array_map(
            fn(CarrierConfigurationStatus $status) => $status->getCarrierTechnicalName(),
            array_filter($statuses, fn(CarrierConfigurationStatus $status) => in_array($status->getState(), $states, true)),
        ));

        return new JsonResponse([
            'configurableCarrierTechnicalNames' => $getTechnicalNamesInStates(
                CarrierConfigurationState::Unconfigured,
                CarrierConfigurationState::Incomplete,
                CarrierConfigurationState::Complete,
            ),
            'carrierTechnicalNamesAwaitingUpdate' => $getTechnicalNamesInStates(CarrierConfigurationState::AwaitingUpdate),
            'carriersNotIncludedInPlan' => array_values(array_filter(array_map(
                fn(string $carrierTechnicalName) => [
                    'carrierTechnicalName' => $carrierTechnicalName,
                    'planFeatureFlagName' => $this->carrierAdapterRegistry->findPlanFeatureFlagNameOfInactiveCarrier($carrierTechnicalName),
                ],
                array_filter(
                    $getTechnicalNamesInStates(CarrierConfigurationState::Inactive),
                    // Only a carrier that describes its configuration can be added here once the plan includes it.
                    fn(string $carrierTechnicalName) => $this->carrierConfigurationStore->findConfigurationDescription($carrierTechnicalName) !== null,
                ),
            ), fn(array $carrier) => $carrier['planFeatureFlagName'] !== null)),
            'configuredCarriers' => array_values(array_filter(
                $statuses,
                fn(CarrierConfigurationStatus $status) => in_array(
                    $status->getState(),
                    [
                        CarrierConfigurationState::Incomplete,
                        CarrierConfigurationState::Complete,
                    ],
                    true,
                ),
            )),
        ]);
    }

    #[Route(
        path: '/api/_action/pickware-shipping/carrier-configuration/completely-configured-carriers',
        name: 'api.action.pickware-shipping.carrier-configuration.completely-configured-carriers',
        defaults: ['_acl' => ['pickware_shipping_carrier:read']],
        methods: ['GET'],
    )]
    public function getCompletelyConfiguredCarriers(): Response
    {
        return new JsonResponse([
            'carrierTechnicalNames' => array_values(array_map(
                fn(CarrierConfigurationStatus $status) => $status->getCarrierTechnicalName(),
                array_filter(
                    $this->carrierConfigurationStatusService->getCarrierStatuses(),
                    fn(CarrierConfigurationStatus $status) => $status->getState()->isOfferedForShippingLabels(),
                ),
            )),
        ]);
    }

    #[Route(
        path: '/api/_action/pickware-shipping/carrier-configuration/{carrierTechnicalName}/delete',
        name: 'api.action.pickware-shipping.carrier-configuration.delete',
        defaults: ['_acl' => [PickwareShippingFeaturePermissionsProvider::CONFIGURE_CARRIERS_PRIVILEGE]],
        methods: ['POST'],
    )]
    public function deleteConfiguration(string $carrierTechnicalName): Response
    {
        $this->carrierConfigurationStore->deleteConfiguration($carrierTechnicalName);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    private function isActionExecutable(string $carrierTechnicalName, string $actionName): bool
    {
        if ($actionName === ConfigurationAction::CHECK_CREDENTIALS) {
            return $this->carrierAdapterRegistry->findCredentialsValidationCapability($carrierTechnicalName) !== null;
        }

        return $this->carrierAdapterRegistry->findCarrierConfigurationActionsCapability($carrierTechnicalName) !== null;
    }

    /**
     * The credentials check runs through the carrier's credentials validation, every other action through its
     * configuration actions.
     *
     * @return (Closure(Config): array{values: object, credentialsValidationResult: CredentialsValidationResult|null})|null
     */
    private function findActionExecutor(string $carrierTechnicalName, string $actionName, Context $context): ?Closure
    {
        if ($actionName === ConfigurationAction::CHECK_CREDENTIALS) {
            $credentialsValidationCapability = $this->carrierAdapterRegistry->findCredentialsValidationCapability($carrierTechnicalName);

            return $credentialsValidationCapability === null ? null : function(Config $config) use ($credentialsValidationCapability, $context): array {
                try {
                    $result = $credentialsValidationCapability->validateCredentials($config, $context);
                } catch (ConnectException $exception) {
                    // Most carriers' API clients do not convert a failed connection into their own exception.
                    $result = CredentialsValidationResult::carrierUnavailable($exception->getMessage());
                }

                return [
                    'values' => (object) [],
                    'credentialsValidationResult' => $result,
                ];
            };
        }
        $actionsCapability = $this->carrierAdapterRegistry->findCarrierConfigurationActionsCapability($carrierTechnicalName);

        return $actionsCapability === null ? null : fn(Config $config) => [
            'values' => (object) $actionsCapability->executeConfigurationAction($actionName, $config, $context),
            'credentialsValidationResult' => null,
        ];
    }
}
