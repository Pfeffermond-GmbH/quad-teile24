<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8ww6g4h3jmqr;

use Shopware\Core\Framework\App\AppArchiveValidator;
use Shopware\Core\Framework\App\Exception\AppArchiveValidationFailure;
use Shopware\Core\Framework\Log\Package;

/**
 * The core validator only rejects `../` with the native directory separator, but on Shopware
 * versions with symfony/filesystem below 7.4.9 a backslash `..\` segment escapes the extraction root.
 *
 * @internal
 */
#[Package('framework')]
class BackslashSafeAppArchiveValidator extends AppArchiveValidator
{
    public function validate(\ZipArchive $archive, ?string $expectedAppName = null): void
    {
        parent::validate($archive, $expectedAppName);

        for ($i = 0; $i < $archive->numFiles; ++$i) {
            $stat = $archive->statIndex($i);

            \assert($stat !== false);

            if (\in_array('..', preg_split('#[/\\\\]#', $stat['name']) ?: [], true)) {
                throw AppArchiveValidationFailure::directoryTraversal();
            }
        }
    }
}
