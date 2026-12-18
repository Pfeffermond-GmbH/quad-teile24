<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAhqxvfg5xfwvr;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Store\Exception\LicenseDomainVerificationException;
use Shopware\Core\Framework\Store\Services\FirstRunWizardClient;
use Shopware\Core\Framework\Store\StoreException;

/**
 * The First Run Wizard writes the verification file of the Store to the public filesystem, without checking it.
 * Like the native fix, only a bare `.html` or `.txt` file name with short alphanumeric content is accepted,
 * before the file is written and before the Store is asked to check it.
 *
 * @internal
 */
#[Package('checkout')] // @phpstan-ignore class.extendsFinalByPhpDoc (FirstRunWizardService requires an instance of this documented-final client)
class VerifiedFirstRunWizardClient extends FirstRunWizardClient
{
    private const VERIFICATION_FILE_NAME_PATTERN = '/^[A-Za-z0-9_-]+\.(html|txt)$/D';

    private const VERIFICATION_CONTENT_PATTERN = '/^[A-Za-z0-9]{1,1024}$/D';

    public function fetchVerificationInfo(string $domain, Context $context): array
    {
        $verificationInfo = parent::fetchVerificationInfo($domain, $context);

        if (!self::isValidVerificationFile($verificationInfo)) {
            throw self::verificationFailure($domain);
        }

        return $verificationInfo;
    }

    /**
     * The Store response is decoded JSON, so its shape is not guaranteed
     *
     * @param array<mixed> $verificationInfo
     */
    private static function isValidVerificationFile(array $verificationInfo): bool
    {
        $fileName = $verificationInfo['fileName'] ?? null;
        $content = $verificationInfo['content'] ?? null;

        if (!\is_string($fileName) || !\is_string($content)) {
            return false;
        }

        return preg_match(self::VERIFICATION_FILE_NAME_PATTERN, $fileName) === 1
            && preg_match(self::VERIFICATION_CONTENT_PATTERN, $content) === 1;
    }

    private static function verificationFailure(string $domain): \Throwable
    {
        // The core throws StoreException::licenseDomainVerificationFailure() from 6.7.10.0 on, both use the same error code
        // @phpstan-ignore function.alreadyNarrowedType (the method does not exist before 6.7.10.0)
        if (method_exists(StoreException::class, 'licenseDomainVerificationFailure')) {
            return StoreException::licenseDomainVerificationFailure($domain);
        }

        // @phpstan-ignore new.deprecatedClass (only reached before 6.7.10.0), method.deprecatedClass (only reached before 6.7.10.0)
        return new LicenseDomainVerificationException($domain);
    }
}
