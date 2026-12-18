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
    private EntityRepository $salesChannelRepository;
    private ?EntityRepository $swagDynamicAccessCategoryRuleRepository;
    private SalesChannelContext $salesChannelContext;

    public function __construct(
        EntityRepository $categoryRepository,
        EntityRepository $salesChannelRepository,
        ?EntityRepository $swagDynamicAccessCategoryRuleRepository) {
        $this->categoryRepository = $categoryRepository;
        $this->salesChannelRepository = $salesChannelRepository;
        $this->swagDynamicAccessCategoryRuleRepository = $swagDynamicAccessCategoryRuleRepository;
    }

    public function getFunctions(): array {
        return [
            new TwigFunction('getCategoryById', [$this, 'getCategoryById']),
        ];
    }

    public function getCategoryById(string|null $id, SalesChannelContext $context, array $params = []): CategoryEntity|array|null {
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
        extract($mergedParams);

        $criteria = new Criteria();
        $criteria->addAssociation('media');
        $criteria->addFilter(new EqualsFilter('id', $id));
        $criteria->addFilter(new EqualsFilter('active', true));

        $this->salesChannelContext = $context;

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
            $criteria = new Criteria();
            $criteria->addFilter(new EqualsFilter('id', $context->getSalesChannel()->getId()));

            $result = $this->salesChannelRepository->search($criteria, $context->getContext());
            $salesChannel = $result->getEntities()?->first();

            $navigationCategoryId = $salesChannel?->getNavigationCategoryId();
            $footerCategoryId = $salesChannel?->getFooterCategoryId();
            $serviceCategoryId = $salesChannel?->getServiceCategoryId();

            if (!in_array($id, [$navigationCategoryId, $footerCategoryId, $serviceCategoryId])) {
                return null;
            }
        }

        if ($loadChildren) {
            if ($sortChildren && $category && $category->getChildren()) {
                $this->sortCategoryChildrenRecursively($category, $navigationDepth);
            }

            if ($category && $category->getChildren()) {
                $children = $this->getChildrenRecursively($category, $removeHiddenCategories);
                $category->setChildren(new CategoryCollection($children));
            }

            if ($returnAsTree && $category && $category->getChildren()) {
                return $this->getTree($category);
            }
        }

        return $category ?? null;
    }

    protected function getTree(CategoryEntity $category): array {
        $tree = [];

        foreach ($category->getChildren() as $id => $category) {
            $tree[$id] = [
                'category' => $category,
                'afterCategoryId' => $category->getAfterCategoryId(),
                'children' => $category->getChildren()
            ];
        }

        return $tree;
    }

    private function sortCategoryChildrenRecursively(CategoryEntity $category, int $navigationDepth, int $currentDepth = 1): void {
        if ($category->getChildren()) {
            $sortedChildren = [];
            $unsortedChildren = $category->getChildren()->getElements();

            while (!empty($unsortedChildren)) {
                $initialSortedChildCount = count($sortedChildren);

                foreach ($unsortedChildren as $id => $unsortedChild) {
                    $afterCategoryId = $unsortedChild->getAfterCategoryId();

                    if ($afterCategoryId === null || array_key_exists($afterCategoryId, $sortedChildren)) {
                        $sortedChildren[$id] = $unsortedChild;
                        unset($unsortedChildren[$id]);
                    }
                }

                if ($initialSortedChildCount === count($sortedChildren)) {
                    // just in case some unsorted children are left, we append them to the array (should never happen with consistent data)
                    foreach ($unsortedChildren as $id => $unsortedChild) {
                        $sortedChildren[$id] = $unsortedChild;
                    }

                    break;
                }
            }

            $category->setChildren(new CategoryCollection($sortedChildren));

            // loop if  another navigation level is available
            if ($currentDepth < $navigationDepth) {
                foreach ($category->getChildren()->getElements() as $childCategory) {
                    $this->sortCategoryChildrenRecursively($childCategory, $navigationDepth, $currentDepth + 1);
                }
            }
        }
    }

    protected function getChildrenRecursively(CategoryEntity $category, Bool $removeHiddenCategories): array {
        $children = $category->getChildren()->getElements();
        $visibleChildren = [];

        foreach ($children as $id => $child) {
            if (!$child->getActive()) {
                continue;
            }

            if ($this->swagDynamicAccessCategoryRuleRepository && $this->swagDynamicAccessCategoryForbidden($child->getId())) {
                continue;
            }

            if ($removeHiddenCategories && $child->getVisible() || !$removeHiddenCategories) {
                if ($child->getChildren()) {
                    $child->setChildren(new CategoryCollection($this->getChildrenRecursively($child, $removeHiddenCategories)));
                }

                $visibleChildren[$id] = $child;
            }
        }

        return $visibleChildren;
    }

    private function swagDynamicAccessCategoryForbidden(string $categoryId): bool {
        $isForbidden = false;
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('categoryId', $categoryId));
        $currentRuleIds = $this->salesChannelContext->getRuleIds();

        $result = $this->swagDynamicAccessCategoryRuleRepository->search($criteria, $this->salesChannelContext->getContext());
        $rules = $result->getEntities()?->getElements();

        foreach ($rules as $rule) {
            if (!in_array($rule->getRuleId(), $currentRuleIds)) {
                $isForbidden = true;
            }
        }
        
        return $isForbidden;
    }
}