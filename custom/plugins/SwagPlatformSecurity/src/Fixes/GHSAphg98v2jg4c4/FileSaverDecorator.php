<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAphg98v2jg4c4;

use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('discovery')]
class FileSaverDecorator extends FileSaver
{
    public function __construct(
        private readonly FileSaver $inner,
        private readonly ActiveContentTypeValidator $validator,
    ) {
        // All public parent behavior is delegated to the original service.
    }

    public function persistFileToMedia(MediaFile $mediaFile, string $destination, string $mediaId, Context $context): void
    {
        $this->validator->validate($mediaFile->getFileExtension(), $mediaFile->getMimeType());
        $this->inner->persistFileToMedia($mediaFile, $destination, $mediaId, $context);
    }

    public function renameMedia(string $mediaId, string $destination, Context $context): void
    {
        $this->inner->renameMedia($mediaId, $destination, $context);
    }
}
