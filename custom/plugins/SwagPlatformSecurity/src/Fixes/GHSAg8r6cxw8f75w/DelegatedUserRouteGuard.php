<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAg8r6cxw8f75w;

use Shopware\Core\Framework\Api\ApiException;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Controller\Exception\PermissionDeniedException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * @internal
 */
#[Package('framework')]
class DelegatedUserRouteGuard implements EventSubscriberInterface
{
    private const USER_ONLY_ROUTES = [
        'api.info.me',
        'api.change.me',
        'api.info.ping',
        'api.config_me.get',
        'api.config_me.update',
        'api.oauth.authorize.approve',
    ];

    private const SELF_WAIVER_ROUTES = ['api.user.create', 'api.user.delete'];

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER_ARGUMENTS => 'onControllerArguments'];
    }

    public function onControllerArguments(ControllerArgumentsEvent $event): void
    {
        $request = $event->getRequest();
        $route = $request->attributes->get('_route');

        $userOnly = \in_array($route, self::USER_ONLY_ROUTES, true);
        if (!$userOnly && !\in_array($route, self::SELF_WAIVER_ROUTES, true)) {
            return;
        }

        $source = $this->delegatedSource($event);
        if ($source === null) {
            return;
        }

        if ($userOnly) {
            throw ApiException::userNotLoggedIn();
        }

        $targetId = $route === 'api.user.delete' ? $request->attributes->get('userId') : $request->request->get('id');

        if ($targetId === $source->getUserId() && !$source->isAllowed('user:update')) {
            throw new PermissionDeniedException();
        }
    }

    private function delegatedSource(ControllerArgumentsEvent $event): ?AdminApiSource
    {
        foreach ($event->getArguments() as $argument) {
            if (!$argument instanceof Context) {
                continue;
            }

            $source = $argument->getSource();

            if ($source instanceof AdminApiSource && $source->getUserId() !== null && $source->getIntegrationId() !== null) {
                return $source;
            }

            return null;
        }

        return null;
    }
}
