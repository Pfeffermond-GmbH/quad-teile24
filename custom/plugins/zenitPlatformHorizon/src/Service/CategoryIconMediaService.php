<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service;

use Shopware\Core\Content\Media\MediaCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;

class CategoryIconMediaService {
    private EntityRepository $mediaRepository;

    public function __construct(EntityRepository $mediaRepository)
    {
        $this->mediaRepository = $mediaRepository;
    }

    public function getCategoryIconMediaCollection(Context $context, CategoryCollection|null $navigationTree = null): MediaCollection {
        if (!$navigationTree) {
            return new MediaCollection([]);
        }

        $categoryIconMediaIds = $this->getCategoryIconMediaIds($navigationTree);

        if (empty($categoryIconMediaIds)) {
            return new MediaCollection([]);
        }

        $categoryIconMediaIds = array_values($categoryIconMediaIds);

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsAnyFilter('id', $categoryIconMediaIds));
        $result = $this->mediaRepository->search($criteria, $context);

        if ($result->getTotal() === 0) {
            return new MediaCollection([]);
        }

        return new MediaCollection($result->getEntities());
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