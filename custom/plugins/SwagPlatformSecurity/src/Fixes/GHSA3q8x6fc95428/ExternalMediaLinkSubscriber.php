<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA3q8x6fc95428;

use Shopware\Core\Content\Media\File\FileNameValidator;
use Shopware\Core\Content\Media\MediaException;
use Shopware\Core\Content\Media\Thumbnail\ExternalThumbnailCollection;
use Shopware\Core\Content\Media\Thumbnail\ExternalThumbnailsParameters;
use Shopware\Core\Content\Media\Upload\MediaUploadParameters;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * The external link and external thumbnail actions store the caller's URLs and file name in system scope,
 * which skips the media write validation, so they are checked with the rules of the native fix before the controller runs.
 * The routes only exist from Shopware 6.7.1.0 (external link) and 6.7.9.0 (external thumbnails) on.
 *
 * @internal
 */
#[Package('discovery')]
class ExternalMediaLinkSubscriber implements EventSubscriberInterface
{
    private const EXTERNAL_LINK_ROUTE = 'api.action.media.external-link';

    private const EXTERNAL_THUMBNAILS_ROUTE = 'api.action.media.add-external-thumbnails';

    public static function getSubscribedEvents(): array
    {
        // After Symfony's request payload resolver (priority 0), which maps the payload onto the parameter objects
        return [KernelEvents::CONTROLLER_ARGUMENTS => ['onControllerArguments', -10]];
    }

    public function onControllerArguments(ControllerArgumentsEvent $event): void
    {
        $route = $event->getRequest()->attributes->get('_route');

        if ($route === self::EXTERNAL_LINK_ROUTE) {
            $this->validateExternalLink($event);

            return;
        }

        if ($route !== self::EXTERNAL_THUMBNAILS_ROUTE) {
            return;
        }

        foreach ($event->getArguments() as $argument) {
            if ($argument instanceof ExternalThumbnailsParameters) {
                $this->validateThumbnailUrls($argument->thumbnails);
            }
        }
    }

    private function validateExternalLink(ControllerArgumentsEvent $event): void
    {
        $request = $event->getRequest();

        // Depending on the version the controller prefers the query or the body, so a URL in either has to pass
        foreach ([$request->query->all(), $request->request->all()] as $parameters) {
            $url = $parameters['url'] ?? null;

            if (\is_string($url)) {
                $this->assertStrictUrl($url);
            }
        }

        foreach ($event->getArguments() as $argument) {
            if (!$argument instanceof MediaUploadParameters) {
                continue;
            }

            // A name derived from the strictly validated URL has no separators, but may contain query characters the file name validator rejects
            if ($argument->fileName) {
                (new FileNameValidator())->validateFileName($argument->getFileNameWithoutExtension());
            }

            // @phpstan-ignore function.alreadyNarrowedType (always true on trunk, MediaUploadParameters only takes thumbnails from 6.7.9.0 on)
            if (method_exists($argument, 'getThumbnails')) {
                $this->validateThumbnailUrls($argument->getThumbnails());
            }
        }
    }

    private function validateThumbnailUrls(ExternalThumbnailCollection $thumbnails): void
    {
        foreach ($thumbnails as $thumbnail) {
            $this->assertStrictUrl($thumbnail->url);
        }
    }

    private function assertStrictUrl(string $url): void
    {
        if (!ExternalMediaUrl::isStrict(urldecode($url))) {
            throw MediaException::invalidUrl($url);
        }
    }
}
