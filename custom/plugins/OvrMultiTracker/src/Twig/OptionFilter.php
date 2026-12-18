<?php

namespace OvrMultiTracker\Twig;

use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class OptionFilter extends AbstractExtension
{
    /**
     * @var EntityRepository
     */
    private $optionRepository;


    public function __construct(EntityRepository $optionRepository)
    {
        $this->optionRepository = $optionRepository;
    }

    public function getFilters()
    {
        return [
            new TwigFilter('ovr_extended_analytics_variant_by_product', [$this, 'getVariantByProduct']),
            new TwigFilter('ovr_extended_analytics_variant_by_option_names', [$this, 'getVariantByOptionNames']),
        ];
    }

    public function getVariantByOptionNames($optionNames)
    {
        $variant = '';
        if(!$optionNames){
            return '';
        }
        foreach ($optionNames as $optionName) {
            if ($variant !== '') {
                $variant .= ', ';
            }
            $variant .= $optionName;
        }
        return $variant;
    }

    public function getVariantByProduct(ProductEntity $product)
    {
        $options = $product->getOptions();
        if(!$options){
            $options = $this->getOptions($product->getOptionIds());
        }
        $variant = '';
        foreach ($options as $option) {
            if ($variant !== '') {
                $variant .= ', ';
            }
            $variant .= $option->getTranslation('name');
        }
        return $variant;
    }

    public function getOptions($optionIds)
    {
        if (!is_array($optionIds) || !count($optionIds)) {
            return [];
        }
        $criteria = new Criteria($optionIds);
        return $this->optionRepository->search($criteria, \Shopware\Core\Framework\Context::createDefaultContext())->getEntities();
    }
}