<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\ChildTheme;

use Symfony\Component\Filesystem\Filesystem;

/**
 * Creates the plugin of a child theme from the skeleton in src/ChildThemeSkeleton. The
 * placeholders in file names and contents are replaced, the plugin is not installed.
 */
class ChildThemeGenerator
{
    public const NAME_PATTERN = '/^[A-Z][a-zA-Z0-9 ]{2,}$/';

    private const SKELETON_DIR = 'zenitCHILDTHEMENAMETRIMMED';
    private const AUTHOR_MAX_LENGTH = 100;
    private const PREVIEW_MAX_BYTES = 10 * 1024 * 1024;
    private const PREVIEW_MAX_WIDTH = 1200;

    private readonly Filesystem $filesystem;

    public function __construct(
        private readonly string $projectDir,
    ) {
        $this->filesystem = new Filesystem();
    }

    /**
     * @param string $themeName the parent theme without prefix, e.g. "Horizon"
     * @param string|null $previewImage bytes of an own preview image, null keeps the one of the parent
     * @return string the directory name of the new plugin
     *
     * @throws ChildThemeException "invalidName", "invalidAuthor", "invalidPreview", "childThemeAlreadyExists" or "somethingWentWrong"
     */
    public function generate(string $themeName, string $childThemeName, string $author, ?string $previewImage = null): string
    {
        if (preg_match(self::NAME_PATTERN, $childThemeName) !== 1) {
            throw new ChildThemeException('invalidName');
        }

        $author = trim($author);

        if ($author === '' || mb_strlen($author) > self::AUTHOR_MAX_LENGTH) {
            throw new ChildThemeException('invalidAuthor');
        }

        $previewPng = $previewImage !== null ? $this->normalizePreview($previewImage) : null;

        $pluginsDir = $this->projectDir . \DIRECTORY_SEPARATOR . 'custom' . \DIRECTORY_SEPARATOR . 'plugins';
        // "NEUES Child" => "NeuesChild": Shopware puts a hyphen before every capital of the plugin name
        $trimmed = (string) preg_replace_callback(
            '/([A-Z])([A-Z]+)(?![a-z])/',
            static fn (array $match): string => $match[1] . strtolower($match[2]),
            str_replace(' ', '', $childThemeName)
        );
        $pluginName = 'zenit' . $trimmed;
        $staging = $pluginsDir . \DIRECTORY_SEPARATOR . self::SKELETON_DIR;

        if ($this->filesystem->exists($pluginsDir . \DIRECTORY_SEPARATOR . $pluginName)) {
            throw new ChildThemeException('childThemeAlreadyExists');
        }

        // a folder left behind by an aborted run would be merged into the new plugin
        if ($this->filesystem->exists($staging)) {
            throw new ChildThemeException('somethingWentWrong');
        }

        // has to match the asset name Shopware builds the JS into, see StorefrontPluginConfiguration::getAssetName()
        $hyphenated = (string) preg_replace('/(?<!^)[A-Z]/', '-$0', $trimmed);

        // the author ends up inside JSON strings
        $replacements = [
            'CHILDTHEMENAMELOWER' => strtolower($hyphenated),
            'CHILDTHEMENAMETRIMMED' => $trimmed,
            'CHILDTHEMENAME' => $childThemeName,
            'THEMENAMELOWER' => strtolower($themeName),
            'THEMENAME' => $themeName,
            'CHILDTHEMEAUTHOR' => substr((string) json_encode($author, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES), 1, -1),
        ];

        try {
            $this->filesystem->mirror($this->skeletonPath(), $staging);
            $this->prepareConfigImages($staging, strtolower($themeName));

            if ($previewPng !== null) {
                $this->filesystem->dumpFile($staging . '/src/Resources/config/preview.png', $previewPng);
            }

            $this->replacePlaceholders($staging, $replacements);
            $this->filesystem->rename($staging, $pluginsDir . \DIRECTORY_SEPARATOR . $pluginName);
        } catch (\Throwable $exception) {
            $this->filesystem->remove($staging);

            throw new ChildThemeException('somethingWentWrong', 0, $exception);
        }

        return $pluginName;
    }

    // the image as PNG bytes (preview.png is the file Shopware picks up), downscaled to a sane width
    private function normalizePreview(string $bytes): string
    {
        if ($bytes === '' || \strlen($bytes) > self::PREVIEW_MAX_BYTES) {
            throw new ChildThemeException('invalidPreview');
        }

        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            throw new ChildThemeException('invalidPreview');
        }

        if (imagesx($image) > self::PREVIEW_MAX_WIDTH) {
            $image = imagescale($image, self::PREVIEW_MAX_WIDTH) ?: $image;
        }

        imagesavealpha($image, true);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    private function skeletonPath(): string
    {
        return \dirname(__DIR__, 2) . \DIRECTORY_SEPARATOR . 'ChildThemeSkeleton' . \DIRECTORY_SEPARATOR . self::SKELETON_DIR;
    }

    // the skeleton carries the images of every theme, the child theme keeps the ones of its parent
    private function prepareConfigImages(string $directory, string $themeNameLower): void
    {
        $config = $directory . \DIRECTORY_SEPARATOR . 'src' . \DIRECTORY_SEPARATOR . 'Resources' . \DIRECTORY_SEPARATOR . 'config';

        if (!is_dir($config)) {
            return;
        }

        foreach (['' => 'plugin.png', '-preview' => 'preview.png'] as $suffix => $target) {
            $source = $config . \DIRECTORY_SEPARATOR . $themeNameLower . $suffix . '.png';

            if (is_file($source)) {
                $this->filesystem->rename($source, $config . \DIRECTORY_SEPARATOR . $target, true);
            }
        }

        foreach (new \DirectoryIterator($config) as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'png' && !\in_array($file->getFilename(), ['plugin.png', 'preview.png'], true)) {
                $this->filesystem->remove($file->getPathname());
            }
        }
    }

    /**
     * @param array<string, string> $replacements
     */
    private function replacePlaceholders(string $directory, array $replacements): void
    {
        // collected up front, renaming while the directory is read can skip entries
        $items = iterator_to_array(new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        ), false);

        // children first, so the path of an item is still valid when it is renamed
        foreach ($items as $item) {
            if ($item->isFile() && strtolower($item->getExtension()) !== 'png') {
                $content = (string) file_get_contents($item->getPathname());
                $replaced = strtr($content, $replacements);

                if ($content !== $replaced) {
                    file_put_contents($item->getPathname(), $replaced);
                }
            }

            $name = $item->getFilename();
            $newName = strtr($name, $replacements);

            if ($name !== $newName) {
                $this->filesystem->rename($item->getPathname(), $item->getPath() . \DIRECTORY_SEPARATOR . $newName);
            }
        }
    }
}
