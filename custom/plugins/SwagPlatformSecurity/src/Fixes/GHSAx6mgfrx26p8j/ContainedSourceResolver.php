<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAx6mgfrx26p8j;

use Shopware\Core\Framework\App\AppEntity;
use Shopware\Core\Framework\App\Manifest\Manifest;
use Shopware\Core\Framework\App\Source\SourceResolver;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Util\Filesystem;

#[Package('framework')]
class ContainedSourceResolver extends SourceResolver
{
    public function filesystemForManifest(Manifest $manifest): Filesystem
    {
        return ContainedFilesystem::wrap(parent::filesystemForManifest($manifest));
    }

    public function filesystemForApp(AppEntity $app): Filesystem
    {
        return ContainedFilesystem::wrap(parent::filesystemForApp($app));
    }

    public function filesystemForAppName(string $appName): Filesystem
    {
        return ContainedFilesystem::wrap(parent::filesystemForAppName($appName));
    }
}
