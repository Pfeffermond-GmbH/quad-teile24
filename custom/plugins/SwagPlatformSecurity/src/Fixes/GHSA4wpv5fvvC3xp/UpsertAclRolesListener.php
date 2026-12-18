<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4wpv5fvvC3xp;

use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Controller\Exception\PermissionDeniedException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[Package('fundamentals@framework')]
class UpsertAclRolesListener implements EventSubscriberInterface
{
    private const PROTECTED_ROUTES = [
        'api.user.create',
        'api.user.update',
        'api.integration.create',
        'api.integration.update',
    ];

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER_ARGUMENTS => 'onKernelControllerArguments'];
    }

    public function onKernelControllerArguments(ControllerArgumentsEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!\in_array($request->attributes->get('_route'), self::PROTECTED_ROUTES, true) || !$request->request->has('aclRoles')) {
            return;
        }

        foreach ($event->getArguments() as $argument) {
            if (!$argument instanceof Context) {
                continue;
            }

            $source = $argument->getSource();
            if ($source instanceof AdminApiSource && $source->isAllowed('acl_role:update')) {
                return;
            }

            break;
        }

        throw new PermissionDeniedException();
    }
}
