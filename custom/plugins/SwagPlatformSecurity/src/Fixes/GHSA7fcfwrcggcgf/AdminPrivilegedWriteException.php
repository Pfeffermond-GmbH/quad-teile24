<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA7fcfwrcggcgf;

use Shopware\Core\Framework\HttpException;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Validation\WriteConstraintViolationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

/**
 * Uses the error codes of the native core fix, so API clients see the same error with and without the plugin.
 */
#[Package('framework')]
class AdminPrivilegedWriteException extends HttpException
{
    public const USER_CHANGE_NOT_ALLOWED = 'USER__USER_CHANGE_NOT_ALLOWED';

    public const ADMIN_INTEGRATION_CHANGE_NOT_ALLOWED = 'INTEGRATION__ADMIN_INTEGRATION_CHANGE_NOT_ALLOWED';

    public static function userChangeNotAllowed(): self
    {
        return new self(
            Response::HTTP_FORBIDDEN,
            self::USER_CHANGE_NOT_ALLOWED,
            'A user and its access keys can only be changed or deleted by that user or an admin.'
        );
    }

    /**
     * The same error as for an immutable field on Shopware 6.7.7 and later, where `user_access_key.user_id` is immutable.
     */
    public static function accessKeyUserNotChangeable(): WriteConstraintViolationException
    {
        $message = 'The field "user_id" of "user_access_key" is immutable and cannot be updated.';

        return new WriteConstraintViolationException(new ConstraintViolationList([
            new ConstraintViolation($message, $message, ['field' => 'user_id', 'entity' => 'user_access_key'], null, 'user_id', null),
        ]));
    }

    public static function adminIntegrationChangeNotAllowed(): self
    {
        return new self(
            Response::HTTP_FORBIDDEN,
            self::ADMIN_INTEGRATION_CHANGE_NOT_ALLOWED,
            'An admin integration can only be changed or deleted by an admin.'
        );
    }
}
