<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8ww6g4h3jmqr;

use Symfony\Component\HttpKernel\Bundle\BundleInterface;

/**
 * The hidden second parameter of the remove methods exists on newer 6.7 versions only
 * and is forwarded the same way the core reads it.
 *
 * @internal
 */
trait AssetServiceDecoratorBehaviour
{
    public function copyAssetsFromBundle(string $bundleName, bool $force = false): void
    {
        $this->inner->copyAssetsFromBundle($bundleName, $force);
    }

    public function copyAssets(BundleInterface $bundle, bool $force = false): void
    {
        $this->inner->copyAssets($bundle, $force);
    }

    public function copyAssetsFromApp(string $appName, string $appPath, bool $force = false): void
    {
        $this->guard->validateApp($appName);

        $this->inner->copyAssetsFromApp($appName, $appPath, $force);
    }

    public function removeAssetsOfBundle(string $bundleName /* , bool $deleteFiles = true */): void
    {
        $this->inner->removeAssetsOfBundle($bundleName, ...\array_slice(\func_get_args(), 1));
    }

    public function removeAssets(string $name /* , bool $deleteFiles = true */): void
    {
        if (!$this->guard->allowsDelete($name)) {
            return;
        }

        $this->inner->removeAssets($name, ...\array_slice(\func_get_args(), 1));
    }
}
