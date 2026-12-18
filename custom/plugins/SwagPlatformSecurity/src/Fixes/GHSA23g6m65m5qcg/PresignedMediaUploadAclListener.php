<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA23g6m65m5qcg;

use Shopware\Core\Content\Media\Upload\PresignedUploadPreparePayload;
use Shopware\Core\Framework\Api\ApiException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\PlatformRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * The presigned upload routes declare no `_acl`, and the service writes the media in SYSTEM_SCOPE,
 * so any Admin API token could create media or replace the file of an existing one.
 * Both routes require `media:update`; preparing without a `mediaId` creates a media and also requires `media:create`.
 */
#[Package('discovery')]
class PresignedMediaUploadAclListener implements EventSubscriberInterface
{
    private const PREPARE_ROUTE = 'api.action.media.presign-upload';
    private const FINALIZE_ROUTE = 'api.action.media.finalize-upload';

    public static function getSubscribedEvents(): array
    {
        // Symfony maps #[MapRequestPayload] arguments on the same event at priority 0, the payload is only readable after that.
        return [KernelEvents::CONTROLLER_ARGUMENTS => ['onKernelControllerArguments', -10]];
    }

    public function onKernelControllerArguments(ControllerArgumentsEvent $event): void
    {
        $route = $event->getRequest()->attributes->get('_route');
        if ($route !== self::PREPARE_ROUTE && $route !== self::FINALIZE_ROUTE) {
            return;
        }

        $context = $event->getRequest()->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
        if (!$context instanceof Context) {
            return;
        }

        if (!$context->isAllowed('media:update')) {
            throw ApiException::missingPrivileges(['media:update']);
        }

        if ($route === self::PREPARE_ROUTE && $this->createsMedia($event->getArguments()) && !$context->isAllowed('media:create')) {
            throw ApiException::missingPrivileges(['media:create']);
        }
    }

    /**
     * @param array<mixed> $arguments
     */
    private function createsMedia(array $arguments): bool
    {
        foreach ($arguments as $argument) {
            if ($argument instanceof PresignedUploadPreparePayload) {
                return $argument->mediaId === null;
            }
        }

        return true;
    }
}
