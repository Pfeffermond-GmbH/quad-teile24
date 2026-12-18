<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA23g6m65m5qcg;

use Shopware\Core\Content\Media\Core\Params\MediaLocationStruct;
use Shopware\Core\Content\Media\MediaException;
use Shopware\Core\Content\Media\Upload\FileMetadataResult;
use Shopware\Core\Content\Media\Upload\PresignedUrlGeneratorInterface;
use Shopware\Core\Content\Media\Upload\PresignedUrlResult;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * When finalize fails for a media without a file, core rolls back by calling deleteFromStorage() and then deleting
 * the media in SYSTEM_SCOPE. A caller without `media:delete` must not reach that rollback, so deleteFromStorage()
 * throws instead: the exception leaves the catch block before the entity delete runs.
 * deleteFromStorage() is only called from that rollback in every affected version.
 *
 * The `$private` parameter was added to the interface in 6.7.13.0. It is optional here so the class satisfies both
 * signatures, and PHP ignores the surplus argument when the 6.7.11/6.7.12 implementation is called with it.
 */
#[Package('discovery')]
readonly class PresignedUrlGeneratorDecorator implements PresignedUrlGeneratorInterface
{
    private const FINALIZE_ROUTE = 'api.action.media.finalize-upload';

    public function __construct(
        private PresignedUrlGeneratorInterface $inner,
        private RequestStack $requestStack,
    ) {
    }

    public function generate(MediaLocationStruct $location, string $mimeType, bool $private = false): PresignedUrlResult
    {
        return $this->inner->generate($location, $mimeType, $private);
    }

    public function isEnabled(): bool
    {
        return $this->inner->isEnabled();
    }

    public function isSupported(): bool
    {
        return $this->inner->isSupported();
    }

    public function getFileMetadata(string $path, bool $private = false): ?FileMetadataResult
    {
        return $this->inner->getFileMetadata($path, $private);
    }

    public function deleteFromStorage(string $path, bool $private = false): void
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request !== null && $request->attributes->get('_route') === self::FINALIZE_ROUTE) {
            $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);

            if ($context instanceof Context && !$context->isAllowed('media:delete')) {
                throw MediaException::presignedUploadFinalizeFailed((string) $request->attributes->get('mediaId'));
            }
        }

        $this->inner->deleteFromStorage($path, $private);
    }
}
