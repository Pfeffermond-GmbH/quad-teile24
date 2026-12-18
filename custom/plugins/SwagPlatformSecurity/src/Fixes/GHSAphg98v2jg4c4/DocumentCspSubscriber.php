<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAphg98v2jg4c4;

use Shopware\Core\Framework\Log\Package;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * @internal
 */
#[Package('discovery')]
class DocumentCspSubscriber implements EventSubscriberInterface
{
    private const ROUTES = [
        'frontend.account.order.single.document',
        'frontend.account.order.single.document.a11y',
    ];

    public function __construct(private readonly string $contentSecurityPolicy)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => ['onResponse', -1024]];
    }

    public function onResponse(ResponseEvent $event): void
    {
        $response = $event->getResponse();
        if (!$response->isSuccessful() || !$response->headers->has('Content-Disposition') || !\in_array($event->getRequest()->attributes->get('_route'), self::ROUTES, true)) {
            return;
        }

        // Separate enforcing policies intersect, preserving restrictions already set by the application.
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy, false);
    }
}
