<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client\Model;

use JsonException;
use Pickware\DalBundle\EntityPreWriteValidationEvent;
use Pickware\DalBundle\EntityPreWriteValidationEventDispatcher;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\OAuthBundle\Client\ClientMetadataValidationException;
use Pickware\OAuthBundle\Client\ClientMetadataValidator;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\WriteCommand;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class PickwareOAuthClientWriteValidator implements EventSubscriberInterface
{
    public function __construct(
        private readonly ClientMetadataValidator $clientMetadataValidator,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            EntityPreWriteValidationEventDispatcher::getEventName(PickwareOAuthClientDefinition::ENTITY_NAME) => 'onPreWriteValidation',
        ];
    }

    public function onPreWriteValidation(EntityPreWriteValidationEvent $event): void
    {
        $errors = new JsonApiErrors();

        foreach ($event->getCommands() as $command) {
            if ($command instanceof DeleteCommand) {
                continue;
            }

            $payload = $command->getPayload();
            if ($command instanceof UpdateCommand) {
                $this->addImmutableFieldError($command, $payload, 'client_id', 'clientId', $errors);
            }

            $this->addMetadataValidationError(
                $command,
                $payload,
                'redirect_uris',
                'redirectUris',
                function(mixed $redirectUris): void {
                    $this->clientMetadataValidator->validateRedirectUris($redirectUris);
                },
                $errors,
            );
            $this->addMetadataValidationError(
                $command,
                $payload,
                'allowed_scopes',
                'allowedScopes',
                function(mixed $allowedScopes): void {
                    $this->clientMetadataValidator->validateAllowedScopes($allowedScopes);
                },
                $errors,
            );
            $this->addMetadataValidationError(
                $command,
                $payload,
                'token_endpoint_auth_method',
                'tokenEndpointAuthMethod',
                function(mixed $tokenEndpointAuthMethod): void {
                    $this->clientMetadataValidator->validateTokenEndpointAuthMethod($tokenEndpointAuthMethod);
                },
                $errors,
            );
        }

        if (count($errors) === 0) {
            return;
        }

        throw new PickwareOAuthClientValidationException($errors);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function addImmutableFieldError(
        WriteCommand $command,
        array $payload,
        string $storageFieldName,
        string $propertyName,
        JsonApiErrors $errors,
    ): void {
        if (!$this->getPayloadValue($payload, $storageFieldName, $propertyName)['hasValue']) {
            return;
        }

        $errors->addError(PickwareOAuthClientError::fieldCannotBeChanged($propertyName, $command->getPath()));
    }

    /**
     * @param array<string, mixed> $payload
     * @param callable(mixed): void $validator
     */
    private function addMetadataValidationError(
        WriteCommand $command,
        array $payload,
        string $storageFieldName,
        string $propertyName,
        callable $validator,
        JsonApiErrors $errors,
    ): void {
        $payloadValue = $this->getPayloadValue($payload, $storageFieldName, $propertyName);
        if (!$payloadValue['hasValue']) {
            return;
        }

        $payloadValue = $this->decodeJsonArrayPayload($payloadValue['value']);

        try {
            $validator($payloadValue);
        } catch (ClientMetadataValidationException $exception) {
            $errors->addError(PickwareOAuthClientError::invalidClientMetadata(
                $exception->getMessage(),
                $propertyName,
                $command->getPath(),
            ));
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{hasValue: bool, value: mixed}
     */
    private function getPayloadValue(
        array $payload,
        string $storageFieldName,
        string $propertyName,
    ): array {
        if (array_key_exists($propertyName, $payload) && $payload[$propertyName] !== null) {
            return [
                'hasValue' => true,
                'value' => $payload[$propertyName],
            ];
        }

        if (array_key_exists($storageFieldName, $payload)) {
            return [
                'hasValue' => true,
                'value' => $payload[$storageFieldName],
            ];
        }

        if (array_key_exists($propertyName, $payload)) {
            return [
                'hasValue' => true,
                'value' => $payload[$propertyName],
            ];
        }

        return [
            'hasValue' => false,
            'value' => null,
        ];
    }

    private function decodeJsonArrayPayload(mixed $payloadValue): mixed
    {
        if (!is_string($payloadValue)) {
            return $payloadValue;
        }

        try {
            $decodedValue = Json::decodeToArray($payloadValue);
        } catch (JsonException) {
            return $payloadValue;
        }

        return is_array($decodedValue) ? $decodedValue : $payloadValue;
    }
}
