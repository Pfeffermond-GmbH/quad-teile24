<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service;

use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Shopware\Core\Content\Media\MediaCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

class CategoryIconMediaService {
    private EntityRepository $mediaRepository;
    private array $cache = [];

    public function __construct(EntityRepository $mediaRepository, private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService)
    {
        $this->mediaRepository = $mediaRepository;
    }

    public function getCategoryIconMediaCollection(Context $context, CategoryCollection|null $categories = null): MediaCollection {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned() || !$categories) {
            return new MediaCollection([]);
        }

        $categoryIconMediaIds = $this->getCategoryIconMediaIds($categories);

        if (empty($categoryIconMediaIds)) {
            return new MediaCollection([]);
        }

        $categoryIconMediaIds = array_values(array_unique($categoryIconMediaIds));
        sort($categoryIconMediaIds);

        $cacheKey = implode('|', [
            'zenitPlatformHorizonCategoryIconMediaCollection',
            $context->getLanguageId(),
            $context->getVersionId(),
            md5(json_encode($categoryIconMediaIds)),
        ]);

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $criteria = new Criteria($categoryIconMediaIds);
        $result = $this->mediaRepository->search($criteria, $context);

        return $this->cache[$cacheKey] = $result->getTotal() === 0 ? new MediaCollection([]) : new MediaCollection($result->getEntities());
    }

    private function getCategoryIconMediaIds(CategoryCollection $navigationTree, array &$categoryIconMediaIds = []): array {
        $categoryIconMediaIds = $categoryIconMediaIds ?? [];

        foreach ($navigationTree as $treeItem) {
            $customFields = $treeItem->getTranslated()['customFields'];
            $categoryIconMediaId = $customFields['zenit_horizon_navigation_icon_media'] ?? null;

            if ($categoryIconMediaId !== null) {
                $categoryIconMediaIds[] = $categoryIconMediaId;
            }

            $children = $treeItem->getChildren();

            if ($children) {
                $this->getCategoryIconMediaIds($children, $categoryIconMediaIds);
            }

        }

        return $categoryIconMediaIds;
    }
}