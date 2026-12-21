<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Font;

use Shopware\Core\Content\Media\Aggregate\MediaFolder\MediaFolderCollection;
use Shopware\Core\Content\Media\Aggregate\MediaFolder\MediaFolderEntity;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Builds the @font-face rules, font-family values and preload URLs of the fonts in the media folder "Fonts"
 */
class ZenFontFaceService
{
    final public const CUSTOM_FIELD_FALLBACK = 'zen_font_fallback';

    // shared with zenitPlatformFontChange, so a change of a font invalidates the pages of both extensions
    private const CACHE_TAG_PREFIX = 'zen-font-';

    final public const FALLBACKS = ['sans-serif', 'serif', 'monospace', 'cursive', 'fantasy', 'system-ui'];

    /**
     * Sorted by preference, the browser takes the first supported format.
     *
     * @var array<string, string>
     */
    private const FORMATS = [
        'woff2' => 'woff2',
        'woff' => 'woff',
        'ttf' => 'truetype',
        'otf' => 'opentype',
    ];

    // longer names first, so that e.g. "semibold" is matched before "bold"
    private const WEIGHT_NAMES = [
        'extralight' => 200, 'ultralight' => 200,
        'extrabold' => 800, 'ultrabold' => 800,
        'semibold' => 600, 'demibold' => 600,
        'hairline' => 100, 'thin' => 100,
        'regular' => 400, 'normal' => 400, 'book' => 400,
        'medium' => 500,
        'light' => 300,
        'black' => 900, 'heavy' => 900,
        'bold' => 700,
    ];

    /**
     * @param EntityRepository<MediaFolderCollection> $mediaFolderRepository
     */
    public function __construct(private readonly EntityRepository $mediaFolderRepository)
    {
    }

    /**
     * Cache tag of the storefront pages that contain the @font-face rules of the font
     */
    public static function getCacheTag(string $folderId): string
    {
        return self::CACHE_TAG_PREFIX . $folderId;
    }

    /**
     * @param array<mixed> $folderIds
     */
    public function loadFonts(array $folderIds, Context $context): MediaFolderCollection
    {
        $folderIds = array_values(array_unique(array_filter(
            $folderIds,
            static fn ($id): bool => \is_string($id) && Uuid::isValid($id)
        )));

        if ($folderIds === []) {
            return new MediaFolderCollection();
        }

        $criteria = new Criteria($folderIds);
        $criteria->addAssociation('media');

        return $this->mediaFolderRepository->search($criteria, $context)->getEntities();
    }

    /**
     * Returns the value for a CSS font-family declaration, e.g. 'Rubik', sans-serif
     */
    public function getFontFamily(MediaFolderEntity $folder): string
    {
        $fallback = $folder->getCustomFields()[self::CUSTOM_FIELD_FALLBACK] ?? null;

        return '\'' . $this->sanitizeName($folder->getName()) . '\', ' . (\in_array($fallback, self::FALLBACKS, true) ? $fallback : 'sans-serif');
    }

    public function buildFontFaceCss(MediaFolderCollection $folders): string
    {
        $css = '';

        foreach ($folders as $folder) {
            $name = $this->sanitizeName($folder->getName());

            foreach ($this->groupFaces($folder) as $face) {
                $sources = [];

                foreach (self::FORMATS as $extension => $format) {
                    if (isset($face['files'][$extension])) {
                        $url = addcslashes((string) $face['files'][$extension]->getUrl(), "\"\\\n\r");
                        $sources[] = \sprintf('url("%s") format("%s")', $url, $format);
                    }
                }

                $css .= \sprintf(
                    '@font-face{font-family:\'%s\';font-style:%s;font-weight:%s;font-display:swap;src:%s%s}',
                    $name,
                    $face['style'],
                    $face['weightMin'] === $face['weightMax'] ? $face['weightMin'] : $face['weightMin'] . ' ' . $face['weightMax'],
                    implode(',', $sources),
                    $face['unicodeRange'] ? ';unicode-range:' . $face['unicodeRange'] : ''
                );
            }
        }

        return $css;
    }

    /**
     * Returns one woff2 file per font: the latin file of the normal style that covers or is closest to weight 400.
     *
     * @return list<string>
     */
    public function getPreloadUrls(MediaFolderCollection $folders): array
    {
        $urls = [];

        foreach ($folders as $folder) {
            $best = null;
            $bestDistance = \PHP_INT_MAX;

            foreach ($this->groupFaces($folder) as $face) {
                $isLatin = $face['unicodeRange'] === null || str_contains($face['unicodeRange'], 'U+0000-00FF');

                if ($face['style'] !== 'normal' || !$isLatin || !isset($face['files']['woff2'])) {
                    continue;
                }

                $distance = max(0, $face['weightMin'] - 400, 400 - $face['weightMax']);

                if ($distance < $bestDistance) {
                    $best = $face;
                    $bestDistance = $distance;
                }
            }

            if ($best !== null) {
                $urls[] = (string) $best['files']['woff2']->getUrl();
            }
        }

        return $urls;
    }

    /**
     * Reads weight (or weight range of a variable font) and style from a file name,
     * e.g. "Rubik-SemiBoldItalic" => [600, 600, 'italic'], "Rubik-300-900-latin" => [300, 900, 'normal']
     *
     * @return array{int, int, string}
     */
    public static function parseFileName(string $fileName): array
    {
        $name = mb_strtolower($fileName);
        $compact = (string) preg_replace('/[\s_-]/', '', $name);
        $style = preg_match('/italic|oblique/', $compact) ? 'italic' : 'normal';

        if (preg_match('/(?:^|\D)([1-9]00)-([1-9]00)(?:\D|$)/', $name, $match) && $match[1] < $match[2]) {
            return [(int) $match[1], (int) $match[2], $style];
        }

        if (preg_match('/(?:^|\D)([1-9]00)(?:\D|$)/', $name, $match)) {
            return [(int) $match[1], (int) $match[1], $style];
        }

        foreach (self::WEIGHT_NAMES as $weightName => $weight) {
            if (str_contains($compact, $weightName)) {
                return [$weight, $weight, $style];
            }
        }

        return [400, 400, $style];
    }

    /**
     * @return list<array{weightMin: int, weightMax: int, style: string, unicodeRange: ?string, files: array<string, MediaEntity>}>
     */
    private function groupFaces(MediaFolderEntity $folder): array
    {
        $faces = [];

        foreach ($folder->getMedia() ?? [] as $media) {
            $extension = mb_strtolower((string) $media->getFileExtension());

            if (!isset(self::FORMATS[$extension]) || !$media->hasFile() || !$media->getUrl()) {
                continue;
            }

            [$weightMin, $weightMax, $style] = self::parseFileName((string) $media->getFileName());
            $unicodeRange = self::sanitizeUnicodeRange($media->getCustomFields()[ZenFontFolderService::CUSTOM_FIELD_UNICODE_RANGE] ?? null);
            $key = $weightMin . '-' . $weightMax . $style . '|' . $unicodeRange;

            $faces[$key] ??= ['weightMin' => $weightMin, 'weightMax' => $weightMax, 'style' => $style, 'unicodeRange' => $unicodeRange, 'files' => []];
            $faces[$key]['files'][$extension] = $media;
        }

        ksort($faces, \SORT_NATURAL);

        return array_values($faces);
    }

    /**
     * Returns the value only if it is a valid CSS unicode-range list, otherwise null
     */
    public static function sanitizeUnicodeRange(mixed $value): ?string
    {
        if (!\is_string($value)) {
            return null;
        }

        $value = trim($value);

        return preg_match('/^U\+[0-9A-F?]{1,6}(-[0-9A-F]{1,6})?(\s*,\s*U\+[0-9A-F?]{1,6}(-[0-9A-F]{1,6})?)*$/i', $value) ? $value : null;
    }

    private function sanitizeName(string $name): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N} _.\-]/u', '', $name));
    }
}
