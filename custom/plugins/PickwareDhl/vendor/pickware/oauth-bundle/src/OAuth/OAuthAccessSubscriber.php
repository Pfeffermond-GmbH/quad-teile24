<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth;

use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\OAuth\Controller\ConsentController;
use Pickware\OAuthBundle\OAuth\Controller\RevokeController;
use Pickware\OAuthBundle\PickwareOAuthAuthorizationCode\Model\PickwareOAuthAuthorizationCodeDefinition;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenDefinition;
use Pickware\OAuthBundle\UserAuthorization\Controller\UserAuthorizationsController;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Api\Acl\Role\AclUserRoleDefinition;
use Shopware\Core\Framework\Api\ApiException;
use Shopware\Core\Framework\Api\Controller\ApiController;
use Shopware\Core\Framework\Api\Controller\HealthCheckController;
use Shopware\Core\Framework\Api\Controller\InfoController;
use Shopware\Core\Framework\Api\Controller\UserController;
use Shopware\Core\Framework\Api\OAuth\Scope\UserVerifiedScope;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWriteEvent;
use Shopware\Core\Framework\Routing\KernelListenerPriorities;
use Shopware\Core\Framework\Rule\Api\RuleConfigController;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\CustomEntity\Api\CustomEntityApiController;
use Shopware\Core\System\Integration\Aggregate\IntegrationRole\IntegrationRoleDefinition;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Shopware\Core\System\StateMachine\Api\StateMachineActionController;
use Shopware\Core\System\User\Aggregate\UserAccessKey\UserAccessKeyDefinition;
use Shopware\Core\System\User\Aggregate\UserRecovery\UserRecoveryDefinition;
use Shopware\Core\System\User\UserDefinition;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

class OAuthAccessSubscriber implements EventSubscriberInterface
{
    public const MCP_ROUTE = '_pickware_oauth_mcp';
    public const READ_ONLY = '_pickware_oauth_read_only';
    public const CLIENT_ID = '_pickware_oauth_client_id';
    private const PROTECTED_ENTITIES = [
        IntegrationDefinition::ENTITY_NAME,
        IntegrationRoleDefinition::ENTITY_NAME,
        UserDefinition::ENTITY_NAME,
        UserAccessKeyDefinition::ENTITY_NAME,
        UserRecoveryDefinition::ENTITY_NAME,
        AclRoleDefinition::ENTITY_NAME,
        AclUserRoleDefinition::ENTITY_NAME,
        PickwareOAuthClientDefinition::ENTITY_NAME,
        PickwareOAuthAuthorizationCodeDefinition::ENTITY_NAME,
        PickwareOAuthRefreshTokenDefinition::ENTITY_NAME,
        // Match the public API names even when an older mobile app plugin is installed.
        'pickware_mobile_app_credential',
    ];
    private const MOBILE_TOKEN_ROUTES = [
        'api.action.pickware-mobile-app.oauth.token',
        'api.action.pickware.oauth.token',
    ];
    private const READ_ONLY_ROUTES = [
        'api.action.core.system-config',
        'api.action.core.system-config.check',
        'api.action.core.system-config.get-schema',
        'api.action.core.system-config.value',
        'api.config_me.get',
        'pickware_pickwareerpstarter_listcustomfield_listcustomfield_getlistcustomfields',
    ];

    public function __construct(
        private readonly PickwareOAuthClientIdResolver $clientIdResolver,
        private readonly PickwareOAuthClientRepository $clientRepository,
        private readonly RequestStack $requestStack,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => [
                [
                    'requireHealthCheckAuthentication',
                    KernelListenerPriorities::KERNEL_CONTROLLER_EVENT_PRIORITY_AUTH_VALIDATE_PRE,
                ],
                [
                    'checkAccess',
                    KernelListenerPriorities::KERNEL_CONTROLLER_EVENT_PRIORITY_AUTH_VALIDATE_POST,
                ],
            ],
            EntityWriteEvent::class => 'checkCredentialWrites',
        ];
    }

    public function requireHealthCheckAuthentication(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if ($request->attributes->get('_route') !== 'api.info.system-health.check') {
            return;
        }

        // Shopware 6.7 otherwise authenticates inside the controller, after our access check.
        if (!preg_match('/^\\s*Static\\s/', $request->headers->get('Authorization', ''))) {
            $request->attributes->set('auth_required', true);
        }
    }

    public function checkCredentialWrites(EntityWriteEvent $event): void
    {
        if (!$this->requestStack->getMainRequest()?->attributes->has(self::CLIENT_ID)) {
            return;
        }

        foreach ($event->getCommands() as $command) {
            if (in_array($command->getEntityName(), self::PROTECTED_ENTITIES, true)) {
                throw new AccessDeniedHttpException('Pickware OAuth clients cannot change credentials or permissions.');
            }
        }
    }

    public function checkAccess(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        $controller = $event->getController();
        $handler = is_array($controller) ? $controller[0] : null;
        $action = is_array($controller) ? $controller[1] : null;
        $scopes = $request->attributes->get(PlatformRequest::ATTRIBUTE_OAUTH_SCOPES, []);

        if ($handler instanceof ConsentController) {
            if ($request->attributes->get(PlatformRequest::ATTRIBUTE_OAUTH_CLIENT_ID) !== 'administration') {
                throw new AccessDeniedHttpException('Only the Administration can access the consent screen.');
            }

            // Mobile PIN sessions also use the administration client ID.
            if ($action === 'approveAuthorizationRequest' && !in_array(UserVerifiedScope::IDENTIFIER, $scopes, true)) {
                throw ApiException::invalidScopeAccessToken(UserVerifiedScope::IDENTIFIER);
            }
        }

        $clientId = $this->clientIdResolver->resolveClientId($request);
        if ($clientId === null) {
            return;
        }

        $client = $this->clientRepository->loadExistingClient($clientId);
        if (!$client?->getIsActive()) {
            throw new AccessDeniedHttpException('The OAuth client is no longer active.');
        }

        $request->attributes->set(self::CLIENT_ID, $clientId);
        if ($handler instanceof RevokeController) {
            return;
        }

        $readOnly = !in_array(PickwareOAuthScopeRepository::WRITE_SCOPE, $scopes, true)
            || !in_array(PickwareOAuthScopeRepository::WRITE_SCOPE, $client->getAllowedScopes(), true);
        $request->attributes->set(self::READ_ONLY, $readOnly);
        if ($request->attributes->get(self::MCP_ROUTE, false)) {
            // MCP uses POST for both reads and writes, so its tool registry enforces the scope per call.
            return;
        }

        if ($client->getRegistrationType() !== ClientRegistrationType::Operator) {
            throw new AccessDeniedHttpException('This access token is only valid for MCP.');
        }

        $route = $request->attributes->get('_route');
        if (in_array($route, self::MOBILE_TOKEN_ROUTES, true)) {
            throw new AccessDeniedHttpException('Pickware OAuth clients cannot request mobile app tokens.');
        }

        if ($handler instanceof UserController && in_array($action, ['me', 'status'], true)) {
            return;
        }

        // Shopware skips its own step-up check for tokens whose audience is not 'administration'.
        if ($handler instanceof UserController || $handler instanceof UserAuthorizationsController) {
            throw new AccessDeniedHttpException('Pickware OAuth clients cannot manage users or their authorizations.');
        }

        if (
            $request->isMethodSafe() && (
                $handler instanceof InfoController
                || in_array($route, self::READ_ONLY_ROUTES, true)
                || ($handler instanceof RuleConfigController && $action === 'getConditionsConfig')
                || ($handler instanceof HealthCheckController && $action === 'health')
                || ($handler instanceof StateMachineActionController && $action === 'getAvailableTransitions')
            )
        ) {
            return;
        }

        if ($route === 'api.admin.search' && $request->isMethod('POST')) {
            return;
        }

        if ($handler instanceof ApiController && in_array($action, ['list', 'detail', 'search', 'searchIds', 'aggregate'], true)) {
            return;
        }

        if (
            $handler instanceof CustomEntityApiController && in_array($action, [
                'listShorthand',
                'detailShorthand',
                'searchShorthand',
                'searchIdsShorthand',
                'aggregateShorthand',
            ], true)
        ) {
            return;
        }

        if ($readOnly) {
            throw ApiException::invalidScopeAccessToken(PickwareOAuthScopeRepository::WRITE_SCOPE);
        }
    }
}
