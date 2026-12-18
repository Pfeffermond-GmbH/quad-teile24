<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxj2c8fw5mr6m;

use Shopware\Core\DevOps\Environment\EnvironmentHelper;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

/**
 * GHSA-xj2c-8fw5-mr6m: prevents Host header poisoning of the administration password reset link.
 *
 * UserRecoveryService builds the reset link with the router, which derives its host from the
 * incoming request. Shopware ships no trusted hosts, so a spoofed Host reaches the mail that is
 * sent to the administrator. On the anonymous reset route this listener pins the router context
 * to the configured APP_URL, so the generated link cannot follow the request.
 *
 * Requires a valid APP_URL; without one the request is left untouched, as no trustworthy
 * administration host can be derived.
 */
#[Package('framework')]
class UserRecoveryRequestContextListener implements EventSubscriberInterface
{
    private const RECOVERY_ROUTE = 'api.action.user.user-recovery';

    public function __construct(private readonly RouterInterface $router)
    {
    }

    public static function getSubscribedEvents(): array
    {
        // Default priority, so this runs after the RouterListener resolved the route and
        // populated the request context from the request.
        return [KernelEvents::REQUEST => 'onKernelRequest'];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if ($event->getRequest()->attributes->get('_route') !== self::RECOVERY_ROUTE) {
            return;
        }

        // With trusted hosts configured Symfony validates the request host itself.
        if (Request::getTrustedHosts() !== []) {
            return;
        }

        $appUrl = parse_url((string) EnvironmentHelper::getVariable('APP_URL', ''));

        if (!\is_array($appUrl) || !isset($appUrl['host'])) {
            return;
        }

        $scheme = $appUrl['scheme'] ?? '';

        if (!\in_array($scheme, ['http', 'https'], true)) {
            return;
        }

        $context = $this->router->getContext();
        $context->setScheme($scheme);
        $context->setHost($appUrl['host']);

        if ($scheme === 'https') {
            $context->setHttpsPort($appUrl['port'] ?? 443);
        } else {
            $context->setHttpPort($appUrl['port'] ?? 80);
        }
    }
}
