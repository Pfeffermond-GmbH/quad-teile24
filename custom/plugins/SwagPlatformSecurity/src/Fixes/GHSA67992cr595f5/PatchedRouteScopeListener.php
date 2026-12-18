<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA67992cr595f5;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Routing\RouteScopeListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

/**
 * Skips route scope validation for a fragment sub-request that {@see TwigFragmentAllowlistListener} accepted.
 *
 * That listener removed every route attribute a template could set and only lets allowlisted actions through,
 * which usually have no route and therefore no route scope.
 *
 * @internal
 */
#[Package('framework')]
class PatchedRouteScopeListener extends RouteScopeListener
{
    public function checkScope(ControllerEvent $event): void
    {
        if ($event->getRequest()->attributes->get(TwigControllerAllowlist::ATTRIBUTE_TWIG_ALLOWED_CONTROLLER) === true) {
            return;
        }

        parent::checkScope($event);
    }
}
