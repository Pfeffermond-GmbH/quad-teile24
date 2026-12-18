<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAf5mjjh7fgpx5;

use Shopware\Core\Framework\Api\Exception\MissingPrivilegeException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

#[Package('framework')]
class SalesChannelProxyPermissionsListener implements EventSubscriberInterface
{
    private const ROUTE_PRIVILEGES = [
        'api.proxy.store-api' => 'sales_channel:read',
        'api.proxy-order.create' => 'order:create',
        'api.proxy.modify-shipping-costs' => 'order:update',
        'api.proxy.disable-automatic-promotions' => 'order:update',
        'api.proxy.enable-automatic-promotions' => 'order:update',
    ];

    private const ALLOWED_PERMISSIONS = [
        'allowProductPriceOverwrites',
    ];

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER_ARGUMENTS => 'onKernelControllerArguments'];
    }

    public function onKernelControllerArguments(ControllerArgumentsEvent $event): void
    {
        if ($event->getRequestType() !== HttpKernelInterface::MAIN_REQUEST) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');

        if ($route === 'api.proxy.switch-customer') {
            $request->query->remove(SalesChannelContextService::PERMISSIONS);

            if ($request->request->has(SalesChannelContextService::PERMISSIONS)) {
                $requestPermissions = $request->request->all()[SalesChannelContextService::PERMISSIONS] ?? [];
                $requestPermissions = \is_array($requestPermissions) ? $requestPermissions : [];

                $request->request->set(SalesChannelContextService::PERMISSIONS, \array_filter(
                    self::ALLOWED_PERMISSIONS,
                    static fn (string $permission): bool => \in_array($permission, $requestPermissions, true)
                ));
            }
        }

        if (!\is_string($route) || !isset(self::ROUTE_PRIVILEGES[$route])) {
            return;
        }

        $requiredPrivilege = self::ROUTE_PRIVILEGES[$route];

        $arguments = $event->getArguments();
        $arguments[] = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);

        foreach ($arguments as $argument) {
            if ($argument instanceof Context && $argument->isAllowed($requiredPrivilege)) {
                return;
            }
        }

        throw new MissingPrivilegeException([$requiredPrivilege]);
    }
}
