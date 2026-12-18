<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA67992cr595f5;

use Shopware\Core\Framework\HttpException;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\HttpFoundation\Response;

/**
 * Same error codes as the native core fix.
 */
#[Package('framework')]
class TwigControllerException extends HttpException
{
    public const TWIG_CONTROLLER_NOT_ALLOWED = 'FRAMEWORK__TWIG_CONTROLLER_NOT_ALLOWED';
    public const TWIG_FRAGMENT_URI_NOT_ALLOWED = 'FRAMEWORK__TWIG_FRAGMENT_URI_NOT_ALLOWED';
    public const TWIG_CONTROLLER_TAG_MISSING_CONTROLLER = 'FRAMEWORK__TWIG_CONTROLLER_TAG_MISSING_CONTROLLER';

    public static function controllerNotAllowed(string $controller): self
    {
        return new self(
            Response::HTTP_FORBIDDEN,
            self::TWIG_CONTROLLER_NOT_ALLOWED,
            'Twig controller "{{ controller }}" is not allowed',
            ['controller' => $controller]
        );
    }

    public static function fragmentUriNotAllowed(): self
    {
        return new self(
            Response::HTTP_FORBIDDEN,
            self::TWIG_FRAGMENT_URI_NOT_ALLOWED,
            'Passing a fragment URL to a Twig render function is not allowed. Use controller() for an allowed action.',
        );
    }

    public static function tagMissingController(string $serviceId): self
    {
        return new self(
            Response::HTTP_INTERNAL_SERVER_ERROR,
            self::TWIG_CONTROLLER_TAG_MISSING_CONTROLLER,
            'Service "{{ serviceId }}" is tagged as "shopware.twig.allowed_controller" without a "controller" attribute in the form "ClassName::method".',
            ['serviceId' => $serviceId],
        );
    }
}
