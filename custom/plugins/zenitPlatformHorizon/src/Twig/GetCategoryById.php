<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Twig;

use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class GetCategoryById extends AbstractExtension
{
    private EntityRepository $categoryRepository;
    private ?EntityRepository $swagDynamicAccessCategoryRuleRepository;
    private ?object $acrisDisplayCategoryService;
    private array $cache = [];

    public function __construct(
        EntityRepository $categoryRepository,
        ?EntityRepository $swagDynamicAccessCategoryRuleRepository,
        ?object $acrisDisplayCategoryService ) {
        $this->categoryRepository = $categoryRepository;
        $this->swagDynamicAccessCategoryRuleRepository = $swagDynamicAccessCategoryRuleRepository;
        $this->acrisDisplayCategoryService = $acrisDisplayCategoryService;
    }

    public function getFunctions(): array {
        return [
            new TwigFunction('zenGetCategoryById', [$this, 'zenGetCategoryById']),
        ];
    }

    public function zenGetCategoryById(string|null $id, SalesChannelContext $context, array $params = []): CategoryEntity|array|null {
        if (!is_string($id) || $id === '') {
            return null;
        }

        $defaultParams = [
            'sortChildren' => true,
            'removeHiddenCategories' => true,
            'returnAsTree' => true,
            'loadChildren' => true,
            'loadFirstLevelOnly' => false
        ];

        $mergedParams = array_replace_recursive($defaultParams, $params);

        $cacheKey = 'zenitGetCategoryById_' . $id . '_' . $context->getContext()->getLanguageId() . '_' . implode(',', $context->getRuleIds()) . '_' . md5(serialize($mergedParams));

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $loadChildren = $mergedParams['loadChildren'];
        $loadFirstLevelOnly = $mergedParams['loadFirstLevelOnly'];
        $sortChildren = $mergedParams['sortChildren'];
        $removeHiddenCategories = $mergedParams['removeHiddenCategories'];
        $returnAsTree = $mergedParams['returnAsTree'];

        $criteria = new Criteria([$id]);
        $criteria->addAssociation('media');
        $criteria->addFilter(new EqualsFilter('active', true));

        if ($loadChildren) {
            //add associations recursive
            $navigationDepth = $context->getSalesChannel()->getNavigationCategoryDepth();
            $associationPath = 'children';

            for ($i = 0; $i <= $navigationDepth; $i++) {
                $criteria->addAssociation($associationPath);
                $criteria->addAssociation($associationPath . '.media');
                $associationPath .= '.children';

                if ($loadFirstLevelOnly) {
                    break;
                }
            }
        }

        $result = $this->categoryRepository->search($criteria, $context->getContext());
        $elements = $result->getEntities()?->getElements();
        $category = null;

        if (array_key_exists($id, $elements)) {
            $category = $elements[$id];
        }

        //return if category is not in a navigation
        if ($category && $category->getLevel() <= 1) {
            $salesChannel = $context->getSalesChannel();

            $navigationCategoryId = $salesChannel->getNavigationCategoryId();
            $footerCategoryId = $salesChannel->getFooterCategoryId();
            $serviceCategoryId = $salesChannel->getServiceCategoryId();

            if (!in_array($id, [$navigationCategoryId, $footerCategoryId, $serviceCategoryId])) {
                return $this->cache[$cacheKey] = null;
            }
        }

        if ($loadChildren) {
            if ($sortChildren && $category && $category->getChildren()) {
                $this->sortCategoryChildrenRecursively($category);
            }

            if ($category && $category->getChildren()) {
                $forbiddenCategoryIds = $this->getForbiddenCategoryIds($context);

                $children = $this->getChildrenRecursively($category, $removeHiddenCategories, $forbiddenCategoryIds, $context);
                $category->setChildren(new CategoryCollection($children));
            }

            if ($returnAsTree && $category && $category->getChildren()) {
                return $this->cache[$cacheKey] = $this->getTree($category);
            }
        }

        return $this->cache[$cacheKey] = $category;
    }

    protected function getTree(CategoryEntity $category): array {
        $tree = [];

        foreach ($category->getChildren() as $id => $child) {
            $tree[$id] = [
                'category' => $child,
                'afterCategoryId' => $child->getAfterCategoryId(),
                'children' => $child->getChildren() !== null ? $this->getTree($child) : [],
            ];
        }

        return $tree;
    }

    private function sortCategoryChildrenRecursively(CategoryEntity $category): void {
        $childrenCollection = $category->getChildren();

        if ($childrenCollection === null || $childrenCollection->count() <= 1) {
            if ($childrenCollection !== null) {
                foreach ($childrenCollection->getElements() as $childCategory) {
                    $this->sortCategoryChildrenRecursively($childCategory);
                }
            }

            return;
        }

        $children = $childrenCollection->getElements();

        $childrenByPredecessor  = [];
        $rootNodes = [];

        foreach ($children as $id => $child) {
            $after = $child->getAfterCategoryId();

            if ($after === null || !array_key_exists($after, $children)) {
                $rootNodes[] = $child;
            } else {
                $childrenByPredecessor[$after][] = $child;
            }
        }

        $sorted = [];

        $appendChain = function (CategoryEntity $node) use (&$sorted, &$childrenByPredecessor, &$appendChain): void {
            $nodeId = $node->getId();

            if (isset($sorted[$nodeId])) {
                return;
            }

            $sorted[$nodeId] = $node;

            if (isset($childrenByPredecessor[$nodeId])) {
                foreach ($childrenByPredecessor[$nodeId] as $nextChild) {
                    $appendChain($nextChild);
                }
                unset($childrenByPredecessor[$nodeId]);
            }
        };

        foreach ($rootNodes as $nodes) {
            $appendChain($nodes);
        }

        foreach ($childrenByPredecessor as $list) {
            foreach ($list as $child) {
                $appendChain($child);
            }
        }

        $category->setChildren(new CategoryCollection($sorted));

        foreach ($category->getChildren()->getElements() as $childCategory) {
            $this->sortCategoryChildrenRecursively($childCategory);
        }
    }

    /**
     * Loads the dynamic access rules once for the current rule context
     * and returns the ids of the categories that are forbidden for it.
     */
    private function getForbiddenCategoryIds(SalesChannelContext $context): array {
        if ($this->swagDynamicAccessCategoryRuleRepository === null) {
            return [];
        }

        $currentRuleIds = $context->getRuleIds();
        $cacheKey = 'zenitForbiddenCategoryIds_' . implode(',', $currentRuleIds);

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $result = $this->swagDynamicAccessCategoryRuleRepository->search(new Criteria(), $context->getContext());

        $forbiddenCategoryIds = [];

        foreach ($result->getEntities() as $rule) {
            if (!in_array($rule->getRuleId(), $currentRuleIds, true)) {
                $forbiddenCategoryIds[$rule->getCategoryId()] = true;
            }
        }

        return $this->cache[$cacheKey] = $forbiddenCategoryIds;
    }

    protected function getChildrenRecursively(CategoryEntity $category, bool $removeHiddenCategories, array $forbiddenCategoryIds, SalesChannelContext $context): array {
        $children = $category->getChildren()->getElements();
        $visibleChildren = [];

        foreach ($children as $id => $child) {
            if (!$child->getActive()) {
                continue;
            }

            // compatibility with restriction extensions
            if (isset($forbiddenCategoryIds[$child->getId()])) {
                continue;
            }

            if ($this->isAcrisCategoryForbidden($child, $context)) {
                continue;
            }

            if ($removeHiddenCategories && $child->getVisible() || !$removeHiddenCategories) {
                if ($child->getChildren()) {
                    $child->setChildren(new CategoryCollection($this->getChildrenRecursively($child, $removeHiddenCategories, $forbiddenCategoryIds, $context)));
                }

                $visibleChildren[$id] = $child;
            }
        }

        return $visibleChildren;
    }

    private function isAcrisCategoryForbidden(?CategoryEntity $category, SalesChannelContext $context): bool
    {
        if ($category === null) {
            return false;
        }

        if ($this->acrisDisplayCategoryService === null) {
            return false;
        }

        return !$this->acrisDisplayCategoryService->isCategoryAllowedForCustomerGroup(
            $category->getId(),
            $context
        );
    }
}