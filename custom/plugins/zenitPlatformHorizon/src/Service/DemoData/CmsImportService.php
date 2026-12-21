<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandler;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\Uuid\Uuid;

class CmsImportService
{
    private ?object $dropMarker = null;

    /** @var array<string, true> technicalNames of the set's products that were imported, layouts only link to these */
    private array $availableProducts = [];

    public function __construct(
        private readonly EntityRepository $cmsPageRepository,
        private readonly EntityRepository $categoryRepository,
        private readonly EntityRepository $productRepository,
        private readonly MediaImportService $mediaImportService,
        private readonly Connection $connection,
    ) {}

    /**
     * @param list<string> $roles which of the DemoSetData::ROLE_* pages to import
     */
    public function import(DemoSetData $demoSet, Context $context, array $roles): int
    {
        $pages = array_values(array_filter(
            $demoSet->pages,
            static fn(array $page) => in_array(DemoSetData::pageRole($page['technicalName']), $roles, true)
        ));

        if (empty($pages)) {
            return 0;
        }

        $this->availableProducts = $this->existingProducts($demoSet->products, $context);

        $rootTechnicalName = $demoSet->categoryTree['technicalName'];
        $categoriesByPage = $this->categoriesByPage($demoSet);
        $count = 0;

        foreach ($pages as $page) {
            // resolve productId placeholders in the layout
            [$payload, $exported] = $this->importPage($page, $demoSet->technicalName, $demoSet->allProducts, $context);
            $count++;

            if ($exported['type'] === 'landingpage') {
                $this->assignToCategories([DemoIds::generate($rootTechnicalName)], $payload['id'], $context);
            } elseif ($exported['type'] === 'product_list') {
                $this->assignToCategories($categoriesByPage[$page['technicalName']] ?? [], $payload['id'], $context);
            } elseif ($exported['type'] === 'product_detail') {
                $this->assignToProducts($demoSet->products, $payload['id'], $context);
            }
        }

        return $count;
    }

    /**
     * The categories each category layout belongs to, as the category tree names it. A category
     * that names no layout, or one the set doesn't ship, gets the main category layout.
     *
     * @return array<string, list<string>> layout technicalName => category ids
     */
    private function categoriesByPage(DemoSetData $demoSet): array
    {
        $shipped = array_column($demoSet->pages, 'technicalName');
        $main = null;

        foreach ($shipped as $technicalName) {
            if (str_ends_with($technicalName, '_cms_category_main')) {
                $main = $technicalName;
            }
        }

        $byPage = [];
        $walk = function (array $node) use (&$walk, &$byPage, $shipped, $main): void {
            foreach ($node['children'] ?? [] as $child) {
                $layout = $child['cmsPageTechnicalName'] ?? null;
                $layout = in_array($layout, $shipped, true) ? $layout : $main;

                if ($layout !== null) {
                    $byPage[$layout][] = DemoIds::generate($child['technicalName']);
                }

                $walk($child);
            }
        };
        $walk($demoSet->categoryTree);

        return $byPage;
    }

    public function importFooter(GlobalDemoData $global, string $area, Context $context): int
    {
        $this->availableProducts = [];
        $pageIds = [];

        foreach ($global->pagesFor($area) as $page) {
            [$payload] = $this->importPage($page, DemoSetData::AREA_FOOTER, [], $context);
            $pageIds[$page['technicalName']] = $payload['id'];
        }

        $updates = [];
        $walk = function (array $node) use (&$walk, &$updates, $pageIds): void {
            if (isset($node['cmsPageTechnicalName'], $pageIds[$node['cmsPageTechnicalName']])) {
                $updates[DemoIds::generate($node['technicalName'])] = $pageIds[$node['cmsPageTechnicalName']];
            }

            foreach ($node['children'] ?? [] as $child) {
                $walk($child);
            }
        };

        foreach ($global->treesFor($area) as $tree) {
            $walk($tree);
        }

        $assignableIds = $updates === [] ? [] : $this->idsWithoutCustomLayout($this->categoryRepository, array_keys($updates), $context);

        if ($assignableIds !== []) {
            $this->categoryRepository->update(
                array_map(static fn(string $id) => ['id' => $id, 'cmsPageId' => $updates[$id]], $assignableIds),
                $context
            );
        }

        return count($pageIds);
    }

    /**
     * Writes one layout, together with its media. A layout that exists is updated.
     *
     * @param array<string, mixed> $page
     * @param list<array{technicalName: string, slug: ?string}> $products the full catalog for the product placeholders
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} the written payload and the exported page
     */
    private function importPage(array $page, string $setName, array $products, Context $context): array
    {
        $techName = $page['technicalName'];
        $exportDir = $page['exportDir'];

        $exported = $this->loadExport($exportDir);
        $mediaMap = $this->mediaImportService->importManifest($exportDir, $setName, $techName, $context);
        $mediaUrlMap = $this->mediaImportService->resolveManifestUrls($mediaMap, $context);

        $payload = $this->buildPagePayload($exported, $techName, $products, $mediaMap, $mediaUrlMap);

        $this->setPageLock($payload['id'], false);
        $this->removeSections($payload['id']);
        $this->cmsPageRepository->upsert([$payload], $context);
        $this->setPageLock($payload['id'], (bool) ($page['locked'] ?? false));

        return [$payload, $exported];
    }

    // The upsert only adds and updates - sections that are gone from a newer layout would stay.
    // sql here is safe due the id - DAL would need more calls
    private function removeSections(string $pageId): void
    {
        $this->connection->executeStatement(
            'DELETE FROM `cms_section` WHERE `cms_page_id` = :id',
            ['id' => Uuid::fromHexToBytes($pageId)]
        );
    }

    /**
     * The set's products that are in the shop - missing ones are left out of the layout's product lists.
     *
     * @param list<array<string, mixed>> $products
     * @return array<string, true>
     */
    private function existingProducts(array $products, Context $context): array
    {
        $idToName = [];

        foreach ($products as $product) {
            $idToName[$this->generateId($product['technicalName'])] = $product['technicalName'];
        }

        // a search with an empty id list throws
        if ($idToName === []) {
            return [];
        }

        $foundIds = $this->productRepository->searchIds(new Criteria(array_keys($idToName)), $context)->getIds();
        $existing = [];

        foreach ($foundIds as $id) {
            $existing[$idToName[$id]] = true;
        }

        return $existing;
    }

    /**
     * If merchant assigned another layout - keep it
     *
     * @param list<string> $ids
     * @return list<string>
     */
    private function idsWithoutCustomLayout(EntityRepository $repository, array $ids, Context $context): array
    {
        $hasNoLayout = new EqualsFilter('cmsPageId', null);
        $hasLockedLayout = new EqualsFilter('cmsPage.locked', true);

        $criteria = new Criteria($ids);
        $criteria->addFilter(new MultiFilter(MultiFilter::CONNECTION_OR, [$hasNoLayout, $hasLockedLayout]));

        return array_values($repository->searchIds($criteria, $context)->getIds());
    }

    /**
     * @param list<string> $categoryIds
     */
    private function assignToCategories(array $categoryIds, string $cmsPageId, Context $context): void
    {
        if (empty($categoryIds)) {
            return;
        }

        $assignableIds = $this->idsWithoutCustomLayout($this->categoryRepository, $categoryIds, $context);

        if (empty($assignableIds)) {
            return;
        }

        $this->categoryRepository->update(
            array_map(fn(string $id) => ['id' => $id, 'cmsPageId' => $cmsPageId], $assignableIds),
            $context
        );
    }

    /**
     *
     * @param list<array<string, mixed>> $products
     */
    private function assignToProducts(array $products, string $cmsPageId, Context $context): void
    {
        $productIds = array_map(fn(array $product) => $this->generateId($product['technicalName']), $products);

        if (empty($productIds)) {
            return;
        }

        $assignableIds = $this->idsWithoutCustomLayout($this->productRepository, $productIds, $context);

        if (empty($assignableIds)) {
            return;
        }

        $this->productRepository->update(
            array_map(fn(string $id) => ['id' => $id, 'cmsPageId' => $cmsPageId], $assignableIds),
            $context
        );
    }

    // returns the exportdata
    private function loadExport(string $exportDir): array
    {
        $path = $exportDir . '/cms-page.json';
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return $data[0];
    }

    private function buildPagePayload(array $page, string $techName, array $products, array $mediaMap, array $mediaUrlMap): array
    {
        $sections = [];

        foreach ($page['sections'] as $sectionIndex => $section) {
            $sections[] = $this->buildSectionPayload($section, $sectionIndex, $techName, $products, $mediaMap, $mediaUrlMap);
        }

        // what the API sends is written as it is, only ids, names, media and product references are the shop's own
        $payload = $page;
        unset($payload['name'], $payload['locked'], $payload['previewMediaId']);

        $payload['id'] = $this->generateId($techName);
        $payload['translations'] = $this->buildNameTranslations($page['name']);
        $payload['sections'] = $sections;

        if (isset($page['previewMediaId'], $mediaMap[$page['previewMediaId']])) {
            $payload['previewMediaId'] = $mediaMap[$page['previewMediaId']];
        }

        return $payload;
    }

    // the API sends the final name per language
    private function buildNameTranslations(array $name): array
    {
        $translations = [];

        foreach ($name as $locale => $value) {
            $translations[$locale] = ['name' => $value];
        }

        return $translations;
    }

    private function buildSectionPayload(array $section, int $sectionIndex, string $techName, array $products, array $mediaMap, array $mediaUrlMap): array
    {
        $blocks = [];

        foreach ($section['blocks'] as $blockIndex => $block) {
            $blocks[] = $this->buildBlockPayload($block, $sectionIndex, $blockIndex, $techName, $products, $mediaMap, $mediaUrlMap);
        }

        $section = $this->withResolvedMedia($section, $mediaMap);
        $section['id'] = $this->generateId($techName . '_section_' . $sectionIndex);
        $section['blocks'] = $blocks;

        return $section;
    }

    private function buildBlockPayload(array $block, int $sectionIndex, int $blockIndex, string $techName, array $products, array $mediaMap, array $mediaUrlMap): array
    {
        $slots = [];

        foreach ($block['slots'] as $slotIndex => $slot) {
            $slots[] = $this->buildSlotPayload($slot, $sectionIndex, $blockIndex, $slotIndex, $techName, $products, $mediaMap, $mediaUrlMap);
        }

        $block = $this->withResolvedMedia($block, $mediaMap);
        $block['id'] = $this->generateId($techName . '_section_' . $sectionIndex . '_block_' . $blockIndex);
        $block['slots'] = $slots;

        return $block;
    }

    // a media reference of the layout is the id of the shop's media for it
    private function withResolvedMedia(array $node, array $mediaMap): array
    {
        foreach ($node as $key => $value) {
            if (is_string($value) && str_ends_with($key, 'MediaId')) {
                $node[$key] = $this->resolveMediaMapValue($value, $mediaMap);
            }
        }

        return $node;
    }

    private function buildSlotPayload(array $slot, int $sectionIndex, int $blockIndex, int $slotIndex, string $techName, array $products, array $mediaMap, array $mediaUrlMap): array
    {
        $translations = [];

        foreach ($slot['translations'] ?? [] as $locale => $translation) {
            $translation['config'] = $this->resolvePlaceholders($translation['config'] ?? [], $products, $mediaMap, $mediaUrlMap);
            $translations[$locale] = $translation;
        }

        $slot['id'] = $this->generateId($techName . '_section_' . $sectionIndex . '_block_' . $blockIndex . '_slot_' . $slotIndex);
        $slot['translations'] = $translations;

        return $slot;
    }

    // resolves the API's product, media and category placeholders to ids and urls
    private function resolvePlaceholders(mixed $node, array $products, array $mediaMap, array $mediaUrlMap): mixed
    {
        if (is_string($node)) {
            return $this->resolveStringPlaceholder($node, $products, $mediaMap, $mediaUrlMap);
        }

        if (!is_array($node)) {
            return $node;
        }

        $isList = array_is_list($node);
        $result = [];

        foreach ($node as $key => $value) {
            $resolved = $this->resolvePlaceholders($value, $products, $mediaMap, $mediaUrlMap);

            if ($resolved === $this->dropMarker()) {
                continue;
            }

            if ($isList) {
                $result[] = $resolved;
            } else {
                $result[$key] = $resolved;
            }
        }

        return $result;
    }

    // turns a placeholder into an id or url, drops it if there is nothing for it, other text stays
    private function resolveStringPlaceholder(string $value, array $products, array $mediaMap, array $mediaUrlMap): mixed
    {
        if (preg_match('/^category-\d+$/', $value)) {
            return $this->dropMarker();
        }

        if (preg_match('/^product-(\d+)$/', $value, $matches)) {
            $index = ((int) $matches[1]) - 1;

            if (!isset($products[$index]['technicalName'])) {
                return $this->dropMarker();
            }

            return $this->productIdIfAvailable($products[$index]['technicalName']);
        }

        // product-slug:<slug>:<variant> resolves to one combination; combination technicalNames are always "<parent>_<variantSlug>"
        if (preg_match('/^product-slug:([^:]+):(.+)$/', $value, $matches)) {
            foreach ($products as $product) {
                if (($product['slug'] ?? null) === $matches[1]) {
                    return $this->productIdIfAvailable($product['technicalName'], '_' . $matches[2]);
                }
            }

            return $this->dropMarker();
        }

        if (preg_match('/^product-slug:(.+)$/', $value, $matches)) {
            foreach ($products as $product) {
                if (($product['slug'] ?? null) === $matches[1]) {
                    return $this->productIdIfAvailable($product['technicalName']);
                }
            }

            return $this->dropMarker();
        }

        if (array_key_exists($value, $mediaMap)) {
            return $this->resolveMediaMapValue($value, $mediaMap);
        }

        return $this->resolveEmbeddedCategoryLinks($this->resolveEmbeddedMediaUrls($value, $mediaUrlMap));
    }

    // resolve storefront links to existing categories
    private function resolveEmbeddedCategoryLinks(string $value): string
    {
        if (!str_contains($value, '{{category-link:')) {
            return $value;
        }

        return (string) preg_replace_callback(
            '/\{\{category-link:([a-zA-Z0-9_-]+)\}\}/',
            fn(array $matches) => SeoUrlPlaceholderHandler::DOMAIN_PLACEHOLDER . '/navigation/' . $this->generateId($matches[1]) . '#',
            $value
        );
    }

    private function resolveEmbeddedMediaUrls(string $value, array $mediaUrlMap): string
    {
        if (!str_contains($value, '{{media-url:')) {
            return $value;
        }

        return (string) preg_replace_callback(
            '/\{\{media-url:([a-zA-Z0-9_-]+)\}\}/',
            static fn(array $matches) => $mediaUrlMap[$matches[1]] ?? $matches[0],
            $value
        );
    }

    // the media id for a key of the media manifest, any other text stays as it is
    private function resolveMediaMapValue(string $value, array $mediaMap): string
    {
        return $mediaMap[$value] ?? $value;
    }

    private function productIdIfAvailable(string $technicalName, string $variantSuffix = ''): string|object
    {
        if (!isset($this->availableProducts[$technicalName])) {
            return $this->dropMarker();
        }

        return $this->generateId($technicalName . $variantSuffix);
    }

    private function dropMarker(): object
    {
        return $this->dropMarker ??= new \stdClass();
    }

    private function generateId(string $technicalName): string
    {
        return DemoIds::generate($technicalName);
    }

    // DAL kannt write "locked"
    private function setPageLock(string $pageId, bool $locked): void
    {
        $this->connection->executeStatement(
            'UPDATE `cms_page` SET `locked` = :locked WHERE `id` = :id',
            ['locked' => $locked ? 1 : 0, 'id' => Uuid::fromHexToBytes($pageId)]
        );
    }
}
