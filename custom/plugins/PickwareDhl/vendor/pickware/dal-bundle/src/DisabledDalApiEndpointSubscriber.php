<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle;

use Pickware\HttpUtils\JsonApi\JsonApiError;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\DefinitionNotFoundException;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class DisabledDalApiEndpointSubscriber implements EventSubscriberInterface
{
    // Shopware's MCP server (6.7+) serves every tool behind this one route, so only the JSON-RPC body names the written entity.
    private const MCP_ENDPOINT_ROUTE = 'api.mcp.endpoint';
    private const MCP_TOOL_CALL_METHOD = 'tools/call';
    private const MCP_TOOL_CALL_REJECTED_ERROR_CODE = -32001;

    // These tools write through a repository resolved from their `entity` argument, so no DAL route is involved at all.
    private const DAL_API_ENDPOINT_METHODS_PER_MCP_TOOL = [
        'shopware-entity-upsert' => [
            DalApiEndpointMethod::Create->value,
            DalApiEndpointMethod::Update->value,
        ],
        'shopware-entity-delete' => [DalApiEndpointMethod::Delete->value],
    ];

    /**
     * @param array<string, list<string>> $disabledEndpointsPerEntity
     * @param array<string, list<string>> $disabledCrudApiWritesPerEntity
     */
    public function __construct(
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
        private readonly array $disabledEndpointsPerEntity = [],
        private readonly array $disabledCrudApiWritesPerEntity = [],
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [
                'onKernelRequest',
                0, // RouterListener resolves _route at priority 32; run after it
            ],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');
        if ($route === null) {
            return;
        }

        if ($route === self::MCP_ENDPOINT_ROUTE) {
            $this->blockDisabledMcpEntityWrite($event, $request);

            return;
        }

        foreach ($this->disabledEndpointsPerEntity as $entityName => $disabledMethods) {
            foreach ($disabledMethods as $method) {
                if (!$this->routeMatchesEntityMethod($route, $request, $entityName, $method)) {
                    continue;
                }

                $this->rejectRequest($event, $entityName);

                return;
            }
        }

        $parentEntityName = $this->getDisabledParentOfAssociationWrite($route, $request);
        if ($parentEntityName !== null) {
            $this->rejectRequest($event, $parentEntityName);

            return;
        }

        $clonedEntityName = $this->getDisabledEntityInCloneOverwrites($route, $request);
        if ($clonedEntityName !== null) {
            $this->rejectRequest($event, $clonedEntityName);
        }
    }

    private function rejectRequest(RequestEvent $event, string $entityName): void
    {
        $message = sprintf(
            'Writing to entity "%s" via the auto-generated DAL endpoint is not allowed. '
            . 'Please use the dedicated action endpoint instead.',
            $entityName,
        );

        $event->setResponse(
            (new JsonApiError([
                'status' => Response::HTTP_FORBIDDEN,
                'title' => 'Forbidden',
                'detail' => $message,
            ]))->toJsonApiErrorResponse(Response::HTTP_FORBIDDEN),
        );
    }

    /**
     * Shopware 6.7.9.1 updates the parent of such a write outside the CRUD API scope, unseen by {@see CrudApiWriteGuard}: https://github.com/shopware/shopware/blob/v6.7.9.1/src/Core/Framework/Api/Controller/ApiController.php#L742
     */
    private function getDisabledParentOfAssociationWrite(string $route, Request $request): ?string
    {
        if ($this->disabledCrudApiWritesPerEntity === []) {
            return null;
        }
        if (preg_match('/^api\\.([a-z0-9_]+)\\.(create|update)$/', $route, $matches) !== 1) {
            return null;
        }
        $path = $request->attributes->get('path');
        if (!is_string($path) || $this->isRootEntityWrite($request)) {
            return null;
        }

        // Mirrors https://github.com/shopware/shopware/blob/v6.7.9.1/src/Core/Framework/Api/Controller/ApiController.php#L859-L933
        $pathParts = explode('/', $matches[1] . '/' . ltrim(str_replace('/extensions/', '/', $path), '/'));
        $associationNames = [];
        for ($index = 2; $index < count($pathParts); $index += 2) {
            if ($pathParts[$index] !== '') {
                $associationNames[] = lcfirst(str_replace('-', '', ucwords($pathParts[$index], '-')));
            }
        }
        if ($associationNames === []) {
            return null;
        }

        $rootDefinition = $this->findDefinition($pathParts[0]);
        if ($rootDefinition === null) {
            return null;
        }
        $parentDefinition = $rootDefinition;
        $lookupDefinition = $rootDefinition;
        $association = null;
        foreach ($associationNames as $associationName) {
            if ($association !== null) {
                $parentDefinition = $association->getReferenceDefinition();
                $lookupDefinition = self::getWrittenDefinition($association);
            }
            $association = $lookupDefinition->getFields()->get($associationName);
            if (!$association instanceof AssociationField) {
                return null;
            }
        }

        $updatesParent = $association instanceof ManyToOneAssociationField
            || $association instanceof OneToOneAssociationField
            || $association instanceof ManyToManyAssociationField;
        $parentEntityName = $parentDefinition->getEntityName();
        if (!$updatesParent || !$this->isCrudApiWriteDisabled($parentEntityName, DalApiEndpointMethod::Update)) {
            return null;
        }

        return $parentEntityName;
    }

    /**
     * Shopware 6.7.9.1 inserts a clone with its overwrites in the system scope, unseen by {@see CrudApiWriteGuard}: https://github.com/shopware/shopware/blob/v6.7.9.1/src/Core/Framework/DataAbstractionLayer/VersionManager.php#L272-L278
     */
    private function getDisabledEntityInCloneOverwrites(string $route, Request $request): ?string
    {
        if ($this->disabledCrudApiWritesPerEntity === [] || $route !== 'api.clone') {
            return null;
        }
        $entityName = $request->attributes->get('entity');
        if (!is_string($entityName)) {
            return null;
        }

        try {
            $overwrites = $request->toArray()['overwrites'] ?? null;
        } catch (JsonException) {
            return null;
        }
        $definition = $this->findDefinition(str_replace('-', '_', $entityName));
        if (!is_array($overwrites) || $definition === null) {
            return null;
        }

        return $this->findDisabledEntityInWritePayload($definition, $overwrites);
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<mixed> $payload
     */
    private function findDisabledEntityInWritePayload(EntityDefinition $definition, array $payload): ?string
    {
        foreach ($payload as $propertyName => $value) {
            $association = is_string($propertyName) ? $definition->getFields()->get($propertyName) : null;
            if (!$association instanceof AssociationField || !is_array($value)) {
                continue;
            }

            $referencedDefinition = self::getWrittenDefinition($association);
            $referencedEntityName = $referencedDefinition->getEntityName();
            if (
                $this->isCrudApiWriteDisabled($referencedEntityName, DalApiEndpointMethod::Create)
                || $this->isCrudApiWriteDisabled($referencedEntityName, DalApiEndpointMethod::Update)
            ) {
                return $referencedEntityName;
            }

            $referencedPayloads = array_is_list($value) ? $value : [$value];
            foreach ($referencedPayloads as $referencedPayload) {
                if (!is_array($referencedPayload)) {
                    continue;
                }
                $disabledEntityName = $this->findDisabledEntityInWritePayload($referencedDefinition, $referencedPayload);
                if ($disabledEntityName !== null) {
                    return $disabledEntityName;
                }
            }
        }

        return null;
    }

    /**
     * @return EntityDefinition<Entity>
     */
    private static function getWrittenDefinition(AssociationField $association): EntityDefinition
    {
        if ($association instanceof ManyToManyAssociationField) {
            return $association->getToManyReferenceDefinition();
        }

        return $association->getReferenceDefinition();
    }

    private function isCrudApiWriteDisabled(string $entityName, DalApiEndpointMethod $method): bool
    {
        return in_array($method->value, $this->disabledCrudApiWritesPerEntity[$entityName] ?? [], true);
    }

    /**
     * @return EntityDefinition<Entity>|null
     */
    private function findDefinition(string $entityName): ?EntityDefinition
    {
        try {
            return $this->definitionInstanceRegistry->getByEntityName($entityName);
        } catch (DefinitionNotFoundException) {
            return null;
        }
    }

    private function blockDisabledMcpEntityWrite(RequestEvent $event, Request $request): void
    {
        if ($request->getMethod() !== Request::METHOD_POST) {
            return;
        }

        try {
            $body = $request->toArray();
        } catch (JsonException) {
            return;
        }

        if (($body['method'] ?? null) !== self::MCP_TOOL_CALL_METHOD) {
            return;
        }

        $toolName = $body['params']['name'] ?? null;
        if (!is_string($toolName)) {
            return;
        }

        $writtenMethods = self::DAL_API_ENDPOINT_METHODS_PER_MCP_TOOL[$toolName] ?? [];
        if ($writtenMethods === []) {
            return;
        }

        $entityName = $body['params']['arguments']['entity'] ?? null;
        if (!is_string($entityName)) {
            return;
        }

        $disabledMethods = $this->disabledEndpointsPerEntity[$entityName] ?? [];
        if (array_intersect($writtenMethods, $disabledMethods) === []) {
            return;
        }

        $message = sprintf(
            'Writing to entity "%s" via the generic MCP tool "%s" is not allowed. '
            . 'Please use the dedicated action endpoint instead.',
            $entityName,
            $toolName,
        );

        // A JSON-RPC id is an int or a string; a request whose id we cannot read is answered with a null id.
        $requestId = $body['id'] ?? null;

        // Mirrors Shopware's own MCP allowlist rejection: a denied tool call is a JSON-RPC error, not a transport error.
        $event->setResponse(new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => is_int($requestId) || is_string($requestId) ? $requestId : null,
            'error' => [
                'code' => self::MCP_TOOL_CALL_REJECTED_ERROR_CODE,
                'message' => $message,
            ],
        ]));
    }

    private function routeMatchesEntityMethod(string $route, Request $request, string $entityName, string $method): bool
    {
        // The clone endpoint uses a generic route (`api.clone`) shared across all entities; the
        // entity is provided as a URL parameter and must be normalized to snake_case (matching
        // how Shopware's ApiController resolves it) to compare against the configured entity name.
        if ($method === 'clone') {
            if ($route !== 'api.clone') {
                return false;
            }

            $routeEntity = $request->attributes->get('entity');

            return is_string($routeEntity) && str_replace('-', '_', $routeEntity) === $entityName;
        }

        if ($route !== sprintf('api.%s.%s', $entityName, $method)) {
            return false;
        }

        // Shopware reuses the same create/update/delete route name for both root-entity writes
        // (e.g. POST /api/pickware-erp-return-order) and association writes that traverse the path
        // (e.g. POST /api/pickware-erp-return-order/{id}/tags). Only the former is the auto-generated
        // DAL endpoint we want to disable; association writes target a different entity and must
        // stay allowed. The dynamic `path` placeholder distinguishes the two.
        return $this->isRootEntityWrite($request);
    }

    private function isRootEntityWrite(Request $request): bool
    {
        $path = $request->attributes->get('path');
        if (!is_string($path) || $path === '') {
            return true;
        }

        // create: path is empty (root listing path). update/delete: path is a single entity id.
        // Any further `/{association}` segment means the write traverses into an association.
        return preg_match('#^/?([0-9a-f]{32})?/?$#', $path) === 1;
    }
}
