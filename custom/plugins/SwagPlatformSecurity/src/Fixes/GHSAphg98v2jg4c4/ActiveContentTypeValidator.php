<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAphg98v2jg4c4;

use Shopware\Core\Content\Media\MediaException;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\Mime\MimeTypes;

/**
 * @internal
 */
#[Package('discovery')]
class ActiveContentTypeValidator
{
    public function validate(string $extension, string $mimeType): void
    {
        if ($this->isContentTypeAllowed($extension, $mimeType)) {
            return;
        }

        $contentType = strtolower(trim(explode(';', $mimeType, 2)[0]));

        throw MediaException::invalidFile(\sprintf('The content type "%s" does not match the file extension "%s"', $contentType, strtolower($extension)));
    }

    public function isContentTypeAllowed(string $extension, string $mimeType): bool
    {
        $contentType = strtolower(trim(explode(';', $mimeType, 2)[0]));
        if (!\in_array($contentType, ['text/html', 'application/xhtml+xml', 'text/xml', 'application/xml'], true) && !str_ends_with($contentType, '+xml')) {
            return true;
        }

        $extension = strtolower($extension);
        $allowed = MimeTypes::getDefault()->getMimeTypes($extension);
        if ($extension === 'svg') {
            // SVG uploads are validated separately even when MIME detection reports generic XML.
            $allowed = [...$allowed, 'text/xml', 'application/xml'];
        }

        return \in_array($contentType, $allowed, true);
    }
}
