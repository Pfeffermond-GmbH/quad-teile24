<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

final class GlobalDemoData
{
    /**
     * @param array{areas: array<string, array<string, mixed>>, pages: list<array<string, mixed>>} $footer
     *        the category trees of the areas by name ("footer", "service") and their layouts
     * @param array{name: array<string, string>, description: array<string, string>, link: string, logo: ?string}|null $manufacturer
     * @param array<string, array{size: int, sha256: string}> $files every file, by relative path
     */
    public function __construct(
        public readonly array $footer,
        public readonly ?array $manufacturer,
        public readonly array $files,
        public readonly string $mediaBaseUrl,
    ) {}

    /**
     * @param array<string, mixed> $manifest as served by GET /v1/demodata/_global
     */
    public static function fromManifest(array $manifest): self
    {
        return new self(
            is_array($manifest['footer'] ?? null) ? $manifest['footer'] : ['areas' => [], 'pages' => []],
            is_array($manifest['manufacturer'] ?? null) ? $manifest['manufacturer'] : null,
            $manifest['files'] ?? [],
            (string) ($manifest['mediaBaseUrl'] ?? ''),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function footerPages(): array
    {
        return $this->footer['pages'] ?? [];
    }

    /**
     * The tree of one area ("footer" or "service").
     *
     * @return list<array<string, mixed>>
     */
    public function treesFor(string $area): array
    {
        $tree = $this->footer['areas'][$area] ?? null;

        return $tree === null ? [] : [$tree];
    }

    /**
     * The layouts the categories of one area link to.
     *
     * @return list<array<string, mixed>>
     */
    public function pagesFor(string $area): array
    {
        $names = [];
        $walk = function (array $node) use (&$walk, &$names): void {
            if (isset($node['cmsPageTechnicalName'])) {
                $names[$node['cmsPageTechnicalName']] = true;
            }

            foreach ($node['children'] ?? [] as $child) {
                $walk($child);
            }
        };

        foreach ($this->treesFor($area) as $tree) {
            $walk($tree);
        }

        return array_values(array_filter($this->footerPages(), static fn(array $page) => isset($names[$page['technicalName']])));
    }

    public function footerRootId(): ?string
    {
        return $this->areaRootId(DemoSetData::AREA_FOOTER);
    }

    public function serviceRootId(): ?string
    {
        return $this->areaRootId(DemoSetData::AREA_SERVICE);
    }

    private function areaRootId(string $area): ?string
    {
        $tree = $this->footer['areas'][$area] ?? null;

        return $tree === null ? null : DemoIds::generate($tree['technicalName']);
    }

    /**
     * The files one import step ('footer', 'service' or 'manufacturer') needs, as relative paths.
     *
     * @return list<string>
     */
    public function filesForStep(string $step): array
    {
        $paths = match ($step) {
            DemoSetData::AREA_FOOTER, DemoSetData::AREA_SERVICE => $this->footerFiles($step),
            'manufacturer' => $this->logoFiles(),
            default => [],
        };

        return array_values(array_unique($paths));
    }

    // the data with local paths, once the files are downloaded: a folder for each layout, the full path for the logo
    public function withBasePath(string $basePath): self
    {
        $footer = ['pages' => array_map(static fn(array $page) => $page + ['exportDir' => $basePath . '/' . $page['dir']], $this->footerPages())] + $this->footer;

        $manufacturer = null;

        if ($this->manufacturer !== null) {
            $logo = $this->manufacturer['logo'] ?? null;
            $manufacturer = ['logo' => is_string($logo) && isset($this->files[$logo]) ? $basePath . '/' . $logo : null] + $this->manufacturer;
        }

        return new self($footer, $manufacturer, $this->files, $this->mediaBaseUrl);
    }

    /**
     * @return list<string> relative paths of the files the layouts of an area need
     */
    private function footerFiles(string $area): array
    {
        $paths = [];

        foreach ($this->pagesFor($area) as $page) {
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
     * @return list<string>
     */
    private function logoFiles(): array
    {
        $logo = $this->manufacturer['logo'] ?? null;

        return is_string($logo) && isset($this->files[$logo]) ? [$logo] : [];
    }
}