<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8xfcpww73rm5;

use Shopware\Core\Framework\Api\ApiException;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * PATCH /api/_info/me lets a user edit their own profile, including the `avatarMedia` association.
 * That write runs in SYSTEM_SCOPE, where ACL and write protection are off, so any field beyond the
 * id would be written to the media entity and, through its associations (`user`, `avatarUsers`), to
 * other users. A profile edit may therefore only link an avatar: `avatarMedia` must be `{id: string}`.
 */
#[Package('fundamentals@framework')]
class ProfileAvatarMediaListener implements EventSubscriberInterface
{
    private const PROTECTED_ROUTE = 'api.change.me';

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
        if ($request->attributes->get('_route') !== self::PROTECTED_ROUTE) {
            return;
        }

        if (!$request->request->has('avatarMedia')) {
            return;
        }

        $avatarMedia = $request->request->all()['avatarMedia'];
        if (!\is_array($avatarMedia) || array_keys($avatarMedia) !== ['id'] || !\is_string($avatarMedia['id'])) {
            throw ApiException::missingPrivileges(['user:update']);
        }
    }
}
