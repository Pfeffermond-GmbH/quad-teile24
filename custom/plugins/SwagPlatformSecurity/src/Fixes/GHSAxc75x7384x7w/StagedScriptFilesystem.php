<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Util\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Delegates all reads to the real app filesystem while redirecting the single
 * storefront script dist directory to a temporary directory containing only
 * publishable files.
 *
 * @internal
 */
#[Package('framework')]
class StagedScriptFilesystem extends Filesystem
{
    private readonly string $normalizedScriptPath;

    public function __construct(
        private readonly Filesystem $inner,
        string $scriptRelativePath,
        private readonly string $stagedScriptDirectory,
    ) {
        parent::__construct($inner->location);
        $this->normalizedScriptPath = Path::canonicalize($scriptRelativePath);
    }

    public function has(string ...$path): bool
    {
        if ($this->matchesScriptPath($path)) {
            return true;
        }

        return $this->inner->has(...$path);
    }

    public function hasFile(string ...$path): bool
    {
        return $this->inner->hasFile(...$path);
    }

    public function path(string ...$path): string
    {
        if ($this->matchesScriptPath($path)) {
            return $this->stagedScriptDirectory;
        }

        return $this->inner->path(...$path);
    }

    public function realpath(string ...$path): string
    {
        if ($this->matchesScriptPath($path)) {
            return $this->stagedScriptDirectory;
        }

        return $this->inner->realpath(...$path);
    }

    public function read(string ...$path): string
    {
        return $this->inner->read(...$path);
    }

    /**
     * @return array<SplFileInfo>
     */
    public function findFiles(string $name, string $in): array
    {
        return $this->inner->findFiles($name, $in);
    }

    /**
     * @param array<int|string, string> $path
     */
    private function matchesScriptPath(array $path): bool
    {
        if ($path === []) {
            return false;
        }

        return Path::canonicalize(Path::join(...$path)) === $this->normalizedScriptPath;
    }
}
