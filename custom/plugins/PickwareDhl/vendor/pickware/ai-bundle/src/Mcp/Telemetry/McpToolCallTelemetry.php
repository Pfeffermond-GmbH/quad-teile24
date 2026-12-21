<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Telemetry;

use Doctrine\DBAL\Exception\RetryableException;
use Pickware\DalBundle\EntityManager;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Pickware\OAuthBundle\OAuth\PickwareOAuthClientIdResolver;
use Pickware\UsageTelemetryContracts\TelemetryEvent;
use Shopware\Core\Framework\Context;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Throwable;

class McpToolCallTelemetry
{
    public const EVENT_NAME = 'shop_metrics_mcp_tool_call';
    public const SCHEMA_VERSION = 2;
    public const UNKNOWN_GUIDANCE_EVENT_NAME = 'shop_metrics_mcp_unknown_guidance';
    public const UNKNOWN_GUIDANCE_SCHEMA_VERSION = 1;
    public const UNREPORTABLE_GUIDANCE_NAME = 'invalid';
    private const REPORTABLE_GUIDANCE_NAME_PATTERN = '/^[a-z0-9][a-z0-9._-]{0,63}$/';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly PickwareOAuthClientIdResolver $pickwareOAuthClientIdResolver,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManager $entityManager,
    ) {}

    public function reportToolCall(string $toolName, McpToolCallOutcome $outcome): void
    {
        $mcpClient = $this->resolveMcpClient();
        if ($mcpClient === null) {
            return;
        }

        $this->eventDispatcher->dispatch(new TelemetryEvent(
            self::EVENT_NAME,
            self::SCHEMA_VERSION,
            dimensions: [
                'tool_name' => $toolName,
                'outcome' => $outcome->value,
                'client' => $mcpClient->value,
            ],
            measures: ['tool_calls_in_period' => 1],
        ));
    }

    public function reportUnknownGuidance(string $requestedGuidanceName): void
    {
        $mcpClient = $this->resolveMcpClient();
        if ($mcpClient === null) {
            return;
        }

        $normalizedGuidanceName = mb_strtolower(trim($requestedGuidanceName));
        $this->eventDispatcher->dispatch(new TelemetryEvent(
            self::UNKNOWN_GUIDANCE_EVENT_NAME,
            self::UNKNOWN_GUIDANCE_SCHEMA_VERSION,
            dimensions: [
                // A client may put any text into the name, so only names shaped like an identifier are reported, never content.
                'requested_guidance_name' => preg_match(self::REPORTABLE_GUIDANCE_NAME_PATTERN, $normalizedGuidanceName) === 1 ? $normalizedGuidanceName : self::UNREPORTABLE_GUIDANCE_NAME,
                'client' => $mcpClient->value,
            ],
            measures: ['unknown_guidance_calls_in_period' => 1],
        ));
    }

    private function resolveMcpClient(): ?McpClient
    {
        $request = $this->requestStack->getCurrentRequest();
        $clientId = $request === null ? null : $this->pickwareOAuthClientIdResolver->resolveClientId($request);
        if ($clientId === null) {
            return null;
        }

        try {
            /** @var PickwareOAuthClientEntity|null $client */
            $client = $this->entityManager->findOneBy(
                PickwareOAuthClientDefinition::class,
                ['clientId' => $clientId],
                Context::createDefaultContext(),
            );
        } catch (RetryableException $exception) {
            // The database may have rolled back the caller's transaction already, so the caller must not continue.
            throw $exception;
        } catch (Throwable) {
            // Telemetry must never replace the response of the tool call it reports.
            return null;
        }

        return $client === null ? McpClient::Other : McpClient::fromOAuthClient($clientId, $client->getName(), $client->getRegistrationType());
    }
}
