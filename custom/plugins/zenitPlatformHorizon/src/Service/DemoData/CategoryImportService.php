<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

class CategoryImportService
{
    public function __construct(
        private readonly EntityRepository $categoryRepository,
        private readonly EntityRepository $languageRepository,
        private readonly MediaImportService $mediaImportService,
    ) {}

    public function import(DemoSetData $demoSet, Context $context): int
    {
        $tree = $demoSet->categoryTree;

        if (empty($tree)) {
            return 0;
        }

        $setName = $demoSet->technicalName;
        $langIds = $this->findLanguageIds($context);

        // each set is its own root-level tree
        $payload = $this->buildPayload($tree, null, $setName, $langIds, $context, null, $this->existingIds([$tree], $context));

        if ($payload === []) {
            return 0;
        }

        $this->categoryRepository->upsert($payload, $context);

        return count($payload);
    }

    /**
     * The footer or the service tree, the same for every set. Their layouts are assigned afterwards,
     * see CmsImportService::importFooter().
     */
    public function importFooter(GlobalDemoData $global, string $area, Context $context): int
    {
        $langIds = $this->findLanguageIds($context);
        $payload = [];

        // they stay on the top level, the service tree follows the footer one when that is there
        $afterId = $area === DemoSetData::AREA_SERVICE ? $this->idIfExists($global->footerRootId(), $context) : null;

        $trees = $global->treesFor($area);
        $existing = $this->existingIds($trees, $context);

        foreach ($trees as $tree) {
            $payload = array_merge($payload, $this->buildPayload($tree, null, DemoSetData::AREA_FOOTER, $langIds, $context, $afterId, $existing));
            $afterId = $this->generateId($tree['technicalName']);
        }

        if ($payload === []) {
            return 0;
        }

        $this->categoryRepository->upsert($payload, $context);

        return count($payload);
    }

    private function idIfExists(?string $id, Context $context): ?string
    {
        return $id !== null && $this->categoryRepository->searchIds(new Criteria([$id]), $context)->getIds() !== [] ? $id : null;
    }

    /**
     * The ids of the trees' categories that already exist in the shop. An import only adds what is
     * missing, so what the shop owner changed is not overwritten.
     *
     * @param list<array<string, mixed>> $trees
     * @return array<string, true>
     */
    private function existingIds(array $trees, Context $context): array
    {
        $ids = [];
        $walk = function (array $node) use (&$walk, &$ids): void {
            $ids[] = $this->generateId($node['technicalName']);

            foreach ($node['children'] ?? [] as $child) {
                $walk($child);
            }
        };

        foreach ($trees as $tree) {
            $walk($tree);
        }

        // a search with an empty id list throws
        if ($ids === []) {
            return [];
        }

        return array_fill_keys($this->categoryRepository->searchIds(new Criteria($ids), $context)->getIds(), true);
    }

    // afterCategoryId chains siblings, otherwise Shopware displays them in arbitrary order
    private function buildPayload(array $node, ?string $parentId, string $setName, array $langIds, Context $context, ?string $afterCategoryId = null, array $existing = []): array
    {
        $id = $this->generateId($node['technicalName']);

        if (isset($existing[$id])) {
            return $this->buildChildren($node, $id, $setName, $langIds, $context, $existing);
        }

        $systemLocale = array_search(Defaults::LANGUAGE_SYSTEM, $langIds, true);

        // what the API sends
        $entry = [
            'id' => $id,
            'parentId' => $parentId,
            'afterCategoryId' => $afterCategoryId,
        ] + ($node['translations'][$systemLocale] ?? [])
          + array_diff_key($node, array_flip(['technicalName', 'children', 'cmsPageTechnicalName', 'media', 'translations']))
          + $this->buildTranslationsPayload($node['translations'] ?? [], $langIds);

        $mediaId = isset($node['media']) ? $this->importMedia($node, $setName, $context) : null;

        if ($mediaId !== null) {
            $entry['mediaId'] = $mediaId;
        }

        return array_merge([$entry], $this->buildChildren($node, $id, $setName, $langIds, $context, $existing));
    }

    private function importMedia(array $node, string $setName, Context $context): string
    {
        return $this->mediaImportService->importFile(
            $node['media'],
            DemoIds::categoryMediaSeed($setName, $node['technicalName']),
            $setName,
            $node['technicalName'] . '_image',
            null,
            'category',
            $context
        );
    }

    private function buildChildren(array $node, string $id, string $setName, array $langIds, Context $context, array $existing): array
    {
        $payload = [];
        $previousChildId = null;

        foreach ($node['children'] ?? [] as $child) {
            $payload = array_merge($payload, $this->buildPayload($child, $id, $setName, $langIds, $context, $previousChildId, $existing));
            $previousChildId = $this->generateId($child['technicalName']);
        }

        return $payload;
    }

    private function findLanguageIds(Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addAssociation('locale');

        $result = $this->languageRepository->search($criteria, $context);

        $ids = [];
        foreach ($result as $language) {
            if ($language->getLocale() !== null) {
                $ids[$language->getLocale()->getCode()] = $language->getId();
            }
        }

        return $ids;
    }

    private function buildTranslationsPayload(array $translationsDef, array $langIds): array
    {
        $translations = [];

        foreach ($translationsDef as $locale => $fields) {
            if (isset($langIds[$locale])) {
                $translations[] = ['languageId' => $langIds[$locale]] + $fields;
            }
        }

        return $translations === [] ? [] : ['translations' => $translations];
    }

    private function generateId(string $technicalName): string
    {
        return DemoIds::generate($technicalName);
    }
}
