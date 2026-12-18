<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAx6mgfrx26p8j;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Util\Filesystem;
use Symfony\Component\Filesystem\Path;

/**
 * Only paths inside the location exist.
 * The core filesystem checks has() before read() and realpath(), so a path outside of the App is never read.
 */
#[Package('framework')]
class ContainedFilesystem extends Filesystem
{
    public static function wrap(Filesystem $filesystem): self
    {
        return $filesystem instanceof self ? $filesystem : new self($filesystem->location, $filesystem->io);
    }

    public function has(string ...$path): bool
    {
        return $this->isInside(...$path) && parent::has(...$path);
    }

    public function hasFile(string ...$path): bool
    {
        return $this->isInside(...$path) && parent::hasFile(...$path);
    }

    private function isInside(string ...$path): bool
    {
        return Path::isBasePath($this->location, Path::join($this->location, ...$path));
    }
}
