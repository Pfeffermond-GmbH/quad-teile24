<?php

namespace OvrMultiTracker\Twig;

use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class CategoryFilter extends AbstractExtension
{
    /**
     * @var EntityRepository
     */
    private $categoryRepository;


    public function __construct(EntityRepository $categoryRepository)
    {
        $this->categoryRepository = $categoryRepository;
    }

    public function getFilters()
    {
        return [
            new TwigFilter('ovr_extended_analytics_categories_by_product', [$this, 'getCategoriesByProduct']),
            new TwigFilter('ovr_extended_analytics_categories_by_ids', [$this, 'getCategoriesByIds']),
            new TwigFilter('ovr_extended_analytics_categories_by_category', [$this, 'getCategoriesByCategory']),
        ];
    }

    public function getCategoriesByProduct(ProductEntity $product)
    {
        if ($product->getCategories() !== null) {
            $mainCategory = $product->getCategories()->first();
        } else {
            $categoryIds = $product->getCategoryTree();
            $mainCategory = $this->loadCategories($categoryIds);
        }
        return $this->getCategoriesByCategory($mainCategory);
    }

    public function getCategoriesByIds($ids){
        if(!$ids){
            return '';
        }
        $mainCategory = $this->loadCategories($ids);
        return $this->getCategoriesByCategory($mainCategory);
    }

    public function getCategoriesByCategory($category){
        if(!$category){
            return [];
        }
        $breadcrumb = $category->getPlainBreadcrumb();
        $breadcrumb = array_values(array_slice($breadcrumb, 1));
        return $breadcrumb;
    }

    private function loadCategories($categoryIds)
    {
        if (!$categoryIds) {
            return null;
        }
        $criteria = new Criteria($categoryIds);
        $categories = $this->categoryRepository
            ->search($criteria, Context::createDefaultContext())->getEntities();
        $mainCategory = null;
        foreach ($categories as $category) {
            if (!$mainCategory) {
                $mainCategory = $category;
                continue;
            }
            if ($category->getLevel() <= $mainCategory->getLevel()) {
                return $mainCategory;
            }
            $mainCategory = $category;
        }
        return $mainCategory;
    }
}