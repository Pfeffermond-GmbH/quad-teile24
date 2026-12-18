<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAphg98v2jg4c4;

use Shopware\Core\Content\Media\Upload\PresignedMediaUploadService;
use Shopware\Core\Content\Media\Upload\PresignedUploadFinalizePayload;
use Shopware\Core\Content\Media\Upload\PresignedUploadPreparePayload;
use Shopware\Core\Content\Media\Upload\PresignedUploadPrepareResult;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;

/**
 * Registered only on versions providing the presigned upload service.
 *
 * @internal
 */
#[Package('discovery')]
readonly class PresignedUploadDecorator extends PresignedMediaUploadService
{
    public function __construct(
        private PresignedMediaUploadService $inner,
        private ActiveContentTypeValidator $validator,
    ) {
    }

    public function prepare(PresignedUploadPreparePayload $payload, Context $context): PresignedUploadPrepareResult
    {
        $this->validator->validate($payload->extension, $payload->mimeType);

        return $this->inner->prepare($payload, $context);
    }

    public function finalize(string $mediaId, PresignedUploadFinalizePayload $payload, Context $context): void
    {
        $this->validator->validate($payload->extension, $payload->mimeType);
        $this->inner->finalize($mediaId, $payload, $context);
    }

    public function isAvailable(): bool
    {
        return $this->inner->isAvailable();
    }
}
