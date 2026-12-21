<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

/**
 * One demo set as the API delivers it: a pruned category tree, a handful of products and the three
 * shopping experiences (home, category, product).
 *
 */
final class DemoSetData
{
    public const ROLE_HOME = 'home';
    public const ROLE_CATEGORY_PAGE = 'categoryPage';
    public const ROLE_PRODUCT_PAGE = 'productPage';
    public const AREA_FOOTER = 'footer';
    public const AREA_SERVICE = 'service';
    public const GLOBAL_PREFIX = 'global/';
    public const MEDIA_TOKEN_START = '{media:';

    /**
     * The path inside a media token, e.g. "hero.jpg" for "{media:hero.jpg}". Null when the value is not a token.
     */
    public static function mediaTokenPath(string $value): ?string
    {
        if (!str_starts_with($value, self::MEDIA_TOKEN_START) || !str_ends_with($value, '}')) {
            return null;
        }

        return substr($value, strlen(self::MEDIA_TOKEN_START), -1);
    }

    /**
     * @param array<string, mixed> $categoryTree single root node
     * @param list<array<string, mixed>> $products the imported products
     * @param list<array{technicalName: string, slug: ?string}> $allProducts the full catalog, CMS placeholders index into it
     * @param list<array<string, mixed>> $pages home, category and product layout
     * @param array<string, array{size: int, sha256: string}> $files every file of the set, by relative path
     * @param int $productNumberBase first product number of the set
     * @param string $productNumberPrefix goes in front of every product number
     * @param float $taxRate the tax rate of the products
     */
    public function __construct(
        public readonly string $technicalName,
        public readonly string $displayName,
        public readonly array $categoryTree,
        public readonly array $products,
        public readonly array $allProducts,
        public readonly array $pages,
        public readonly ?string $datasheet,
        public readonly array $files,
        public readonly string $mediaBaseUrl,
        public readonly int $productNumberBase,
        public readonly string $productNumberPrefix,
        public readonly float $taxRate,
    ) {}

    /**
     * @param array<string, mixed> $manifest
     */
    public static function fromManifest(array $manifest): self
    {
        // important: only a-z, 0-9 and "-": the name is used in a folder path, so nothing from the API may leave that folder (for e.g. "./ ../")
        if (preg_match('/^[a-z0-9-]+$/', (string) ($manifest['name'] ?? '')) !== 1) {
            throw new DemoDataApiException('The demo set has an invalid name.');
        }

        return new self(
            (string) $manifest['name'],
            (string) $manifest['label'],
            $manifest['categoryTree'],
            $manifest['products'] ?? [],
            $manifest['catalogIndex'] ?? [],
            $manifest['pages'] ?? [],
            $manifest['datasheet'] ?? null,
            $manifest['files'] ?? [],
            (string) ($manifest['mediaBaseUrl'] ?? ''),
            (int) ($manifest['productNumberBase'] ?? throw new DemoDataApiException('The demo set has no product number base.')),
            (string) ($manifest['productNumberPrefix'] ?? throw new DemoDataApiException('The demo set has no product number prefix.')),
            (float) ($manifest['taxRate'] ?? throw new DemoDataApiException('The demo set has no tax rate.')),
        );
    }

    public static function pageRole(string $pageTechnicalName): ?string
    {
        return match (true) {
            str_ends_with($pageTechnicalName, '_cms_home') => self::ROLE_HOME,
            str_ends_with($pageTechnicalName, '_cms_category_main'),
            str_ends_with($pageTechnicalName, '_cms_category_main_sidebar'),
            str_ends_with($pageTechnicalName, '_cms_category_sub') => self::ROLE_CATEGORY_PAGE,
            str_ends_with($pageTechnicalName, '_cms_product') => self::ROLE_PRODUCT_PAGE,
            default => null,
        };
    }

    public function rootCategoryId(): string
    {
        return DemoIds::generate($this->categoryTree['technicalName']);
    }

    /**
     * The files one import step needs, as relative paths.
     *
     * @return list<string>
     */
    public function filesForStep(string $step, int $offset = 0, int $limit = 0): array
    {
        // the manifest lists every file of the set, so each step picks only the ones its data references
        $paths = match ($step) {
            'categories' => $this->filesIn($this->categoryTree),
            'products' => array_merge(
                $this->filesIn($limit > 0 ? array_slice($this->products, $offset, $limit) : $this->products),
                $this->datasheet !== null ? [$this->datasheet] : []
            ),
            default => $this->pageFiles($step),
        };

        return array_values(array_unique($paths));
    }

    // after the download: every file name in the data (also inside "{media:…}") becomes its full path in $basePath, each layout gets its folder
    public function withBasePath(string $basePath): self
    {
        // goes through the data and replaces each text that is a known file name with its full path
        $absolute = function (mixed $value) use (&$absolute, $basePath): mixed {
            if (is_string($value)) {
                $tokenPath = self::mediaTokenPath($value);

                if ($tokenPath !== null && isset($this->files[$tokenPath])) {
                    return self::MEDIA_TOKEN_START . $basePath . '/' . $tokenPath . '}';
                }

                return isset($this->files[$value]) ? $basePath . '/' . $value : $value;
            }

            return is_array($value) ? array_map($absolute, $value) : $value;
        };

        $withExportDir = static fn(array $page) => $page + ['exportDir' => $basePath . '/' . $page['dir']];
        $pages = array_map($withExportDir, $this->pages);

        return new self(
            $this->technicalName,
            $this->displayName,
            $absolute($this->categoryTree),
            $absolute($this->products),
            $this->allProducts,
            $pages,
            $this->datasheet !== null ? $basePath . '/' . $this->datasheet : null,
            $this->files,
            $this->mediaBaseUrl,
            $this->productNumberBase,
            $this->productNumberPrefix,
            $this->taxRate,
        );
    }

    /**
     * @return list<string> relative paths of the files a page's media manifest names
     */
    private function pageFiles(string $role): array
    {
        $paths = [];

        foreach ($this->pages as $page) {
            if (DemoSetData::pageRole($page['technicalName']) !== $role) {
                continue;
            }

            foreach ($page['mediaManifest'] ?? [] as $entry) {
                $path = $page['dir'] . '/media/' . $entry['file'];

                if (isset($this->files[$path])) {
                    $paths[] = $path;
                }
            }
        }

        return $paths;
    }

    /**
     * @return list<string> every string in $value that is one of the set's files
     */
    private function filesIn(mixed $value): array
    {
        if (is_string($value)) {
            $tokenPath = self::mediaTokenPath($value);

            if ($tokenPath !== null) {
                return isset($this->files[$tokenPath]) ? [$tokenPath] : [];
            }

            return isset($this->files[$value]) ? [$value] : [];
        }

        if (!is_array($value)) {
            return [];
        }

        $paths = [];

        foreach ($value as $item) {
            $paths = array_merge($paths, $this->filesIn($item));
        }

        return $paths;
    }
}
