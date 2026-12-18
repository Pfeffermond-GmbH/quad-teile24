<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Shopware\Core\Framework\HttpException;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\HttpFoundation\Response;

#[Package('framework')]
class TemplateContextChangeException extends HttpException
{
    public const TWIG_METHOD_CALL_NOT_ALLOWED = 'FRAMEWORK__TWIG_METHOD_CALL_NOT_ALLOWED';

    public static function twigMethodCallNotAllowed(string $class, string $method): self
    {
        return new self(
            Response::HTTP_FORBIDDEN,
            self::TWIG_METHOD_CALL_NOT_ALLOWED,
            'Calling "{{ class }}::{{ method }}()" from a template is not allowed',
            ['class' => $class, 'method' => $method]
        );
    }
}
