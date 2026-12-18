<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAhqxvfg5xfwvr;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\SystemConfig\Event\SystemConfigDomainLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Before 6.7.9.0, SystemConfigService::getDomain() adds every static default to every domain.
 * Keeps the statically configured Store API base URL out of the other domains, as the core does from then on.
 *
 * @internal
 */
#[Package('checkout')]
class StoreApiUriDomainFilter implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        // Runs before any other listener sees the loaded domain
        return [SystemConfigDomainLoadedEvent::class => ['onDomainLoaded', \PHP_INT_MAX]];
    }

    public function onDomainLoaded(SystemConfigDomainLoadedEvent $event): void
    {
        $config = $event->getConfig();

        if (!\array_key_exists(StoreApiUriFix::STORE_API_URI_KEY, $config)) {
            return;
        }

        if (str_starts_with(StoreApiUriFix::STORE_API_URI_KEY, rtrim($event->getDomain(), '.') . '.')) {
            return;
        }

        unset($config[StoreApiUriFix::STORE_API_URI_KEY]);
        $event->setConfig($config);
    }
}
