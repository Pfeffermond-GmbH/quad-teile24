<?php

namespace OvrMultiTracker\Twig;

use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class ManufacturerFilter extends AbstractExtension
{
    /**
     * @var EntityRepository
     */
    private $manufacturerRepository;


    public function __construct(EntityRepository $manufacturerRepository)
    {
        $this->manufacturerRepository = $manufacturerRepository;
    }

    public function getFilters()
    {
        return [
            new TwigFilter('ovr_extended_analytics_manufacturer_by_id', [$this, 'getManufacturerById']),
        ];
    }

    public function getManufacturerById($manufacturerId)
    {
        if(!$manufacturerId){
            return '';
        }
        $criteria = new Criteria([$manufacturerId]);
        return $this->manufacturerRepository->search($criteria, \Shopware\Core\Framework\Context::createDefaultContext())->first();
    }
}