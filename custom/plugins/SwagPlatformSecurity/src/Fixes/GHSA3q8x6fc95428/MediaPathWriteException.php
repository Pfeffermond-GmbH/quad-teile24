<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA3q8x6fc95428;

use Shopware\Core\Framework\HttpException;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uses the error codes of the native core fix, so API clients see the same error with and without the plugin.
 */
#[Package('discovery')]
class MediaPathWriteException extends HttpException
{
    public const MEDIA_ILLEGAL_PATH = 'CONTENT__MEDIA_ILLEGAL_PATH';

    public const API_INVALID_CLONE_OVERWRITE = 'FRAMEWORK__API_INVALID_CLONE_OVERWRITE';

    public static function illegalPath(): self
    {
        return new self(
            Response::HTTP_BAD_REQUEST,
            self::MEDIA_ILLEGAL_PATH,
            'The media path can only be set to an external http(s) URL.'
        );
    }

    public static function invalidCloneOverwrite(string $propertyPath): self
    {
        return new self(
            Response::HTTP_BAD_REQUEST,
            self::API_INVALID_CLONE_OVERWRITE,
            'The value of "{{ propertyPath }}" is not allowed in clone overwrites.',
            ['propertyPath' => $propertyPath]
        );
    }
}
