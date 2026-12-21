<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use Shopware\Core\Content\Media\Event\MediaFileExtensionWhitelistEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Allows uploading font files into the font management
 */
class ZenMediaFileExtensionSubscriber implements EventSubscriberInterface
{
    final public const FONT_EXTENSIONS = ['woff2', 'woff', 'ttf', 'otf'];

    public static function getSubscribedEvents(): array
    {
        return [
            MediaFileExtensionWhitelistEvent::class => 'onWhitelist',
        ];
    }

    public function onWhitelist(MediaFileExtensionWhitelistEvent $event): void
    {
        $event->setWhitelist(array_values(array_unique([...$event->getWhitelist(), ...self::FONT_EXTENSIONS])));
    }
}
