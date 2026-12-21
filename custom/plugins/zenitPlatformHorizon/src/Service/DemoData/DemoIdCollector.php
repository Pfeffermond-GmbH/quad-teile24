<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

// Works out the ids an import creates without needing the database, for the overview and for removing.
class DemoIdCollector
{
    // all ids of one set by kind: categories, products, variants, properties, units, pages, media
    public function collect(DemoSetData $set): array
    {
        $name = $set->technicalName;

        $categories = [];
        $categoryMedia = [];
        $productMedia = [DemoIds::generate(DemoIds::datasheetSeed($name))];

        $walk = function (array $node) use (&$walk, &$categories, &$categoryMedia, $name): void {
            $categories[] = DemoIds::generate($node['technicalName']);

            if (isset($node['media'])) {
                $categoryMedia[] = DemoIds::generate(DemoIds::categoryMediaSeed($name, $node['technicalName']));
            }

            foreach ($node['children'] ?? [] as $child) {
                $walk($child);
            }
        };
        $walk($set->categoryTree);

        $products = [];
        $variants = [];
        $propertyGroups = [];
        $units = [];

        foreach ($set->products as $product) {
            $products[] = DemoIds::generate($product['technicalName']);

            foreach ($product['variants']['combinations'] ?? [] as $combination) {
                $variants[] = DemoIds::generate($combination['technicalName']);

                foreach ($this->mediaFiles($combination['media'] ?? null) as $file) {
                    $productMedia[] = DemoIds::generate(DemoIds::fileMediaSeed($name, $file));
                }
            }

            foreach (is_array($product['customFields'] ?? null) ? $product['customFields'] : [] as $value) {
                $path = is_string($value) ? DemoSetData::mediaTokenPath($value) : null;

                if ($path !== null) {
                    $productMedia[] = DemoIds::generate(DemoIds::fileMediaSeed($name, $path));
                }
            }

            foreach ($product['variants']['propertyGroups'] ?? [] as $group) {
                $propertyGroups[] = DemoIds::generate($group['technicalName']);
            }

            foreach ($product['properties'] ?? [] as $property) {
                $propertyGroups[] = DemoIds::generate('demo_' . $name . '_prop_' . DemoIds::slug($property['group']['de-DE']));
            }

            if (isset($product['unit']['code'])) {
                $units[] = DemoIds::unitId($product['unit']['code']);
            }

            foreach ($this->mediaFiles($product['media'] ?? null) as $file) {
                $productMedia[] = DemoIds::generate(DemoIds::fileMediaSeed($name, $file));
            }
        }

        $cmsPages = [];
        $cmsPageRoles = [];
        $pageMedia = [];

        foreach ($set->pages as $page) {
            $pageId = DemoIds::generate($page['technicalName']);
            $cmsPages[] = $pageId;

            $role = DemoSetData::pageRole($page['technicalName']);

            if ($role !== null) {
                $cmsPageRoles[$role][] = $pageId;
            }

            foreach (array_keys($page['mediaManifest'] ?? []) as $key) {
                $pageMedia[$role ?? 'other'][] = DemoIds::generate(DemoIds::cmsMediaSeed($name, $page['technicalName'], (string) $key));
            }
        }

        $mediaByArea = array_map(
            static fn(array $ids) => array_values(array_unique($ids)),
            ['categories' => $categoryMedia, 'products' => $productMedia] + $pageMedia
        );

        return [
            'categories' => array_values(array_unique($categories)),
            'products' => array_values(array_unique($products)),
            'productVariants' => array_values(array_unique($variants)),
            'manufacturers' => [], // a set has no manufacturers of its own, the demo manufacturer is in collectGlobal()
            'propertyGroups' => array_values(array_unique($propertyGroups)),
            'cmsPages' => array_values(array_unique($cmsPages)),
            'cmsPageRoles' => $cmsPageRoles,
            'units' => array_values(array_unique($units)),
            'media' => array_values(array_unique(array_merge(...array_values($mediaByArea)))),
            'mediaByArea' => $mediaByArea,
        ];
    }

    // the same for what belongs to no set: footer, service and the manufacturer
    public function collectGlobal(GlobalDemoData $global): array
    {
        $footerAreas = [];

        foreach ([DemoSetData::AREA_FOOTER, DemoSetData::AREA_SERVICE] as $area) {
            $areaCategories = [];
            $areaMedia = [];

            $walkFooter = function (array $node) use (&$walkFooter, &$areaCategories): void {
                $areaCategories[] = DemoIds::generate($node['technicalName']);

                foreach ($node['children'] ?? [] as $child) {
                    $walkFooter($child);
                }
            };

            foreach ($global->treesFor($area) as $tree) {
                $walkFooter($tree);
            }

            $areaPages = [];

            foreach ($global->pagesFor($area) as $page) {
                $areaPages[] = DemoIds::generate($page['technicalName']);

                foreach (array_keys($page['mediaManifest'] ?? []) as $key) {
                    $areaMedia[] = DemoIds::generate(DemoIds::cmsMediaSeed(DemoSetData::AREA_FOOTER, $page['technicalName'], (string) $key));
                }
            }

            $footerAreas[$area] = [
                'categories' => array_values(array_unique($areaCategories)),
                'pages' => array_values(array_unique($areaPages)),
                'media' => array_values(array_unique($areaMedia)),
            ];
        }

        return $footerAreas + [
            'manufacturer' => ['id' => DemoManufacturerService::id(), 'media' => DemoManufacturerService::mediaId()],
        ];
    }

    // the files of a product's media: one file, or the gallery with its cover
    private function mediaFiles(array|string|null $media): array
    {
        if ($media === null) {
            return [];
        }

        if (is_string($media)) {
            return [$media];
        }

        return array_values(array_filter(array_merge($media['gallery'] ?? [], isset($media['cover']) ? [$media['cover']] : [])));
    }
}