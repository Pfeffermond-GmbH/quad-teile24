<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Media\Cms\Type;

use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenBrandStruct;
use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Product\Aggregate\ProductManufacturer\ProductManufacturerDefinition;
use Shopware\Core\Content\Product\Aggregate\ProductManufacturer\ProductManufacturerEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\NotFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

class ZenBrandTypeDataResolver extends AbstractCmsElementResolver
{
    private const DEFAULT_LIMIT = 24;
    private const MAX_LIMIT = 100;

    public function __construct(
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService
    ) {
    }

    public function getType(): string
    {
        return 'zen-brand';
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return null;
        }

        $config = $slot->getFieldConfig();
        $isManual = $config->get('selectionMode')?->getStringValue() !== 'all';

        if ($isManual) {
            $ids = $this->getManufacturerIds($slot);

            if (empty($ids)) {
                return null;
            }

            $criteria = new Criteria($ids);
        } else {
            $limit = (int) ($config->get('limit')?->getValue() ?? self::DEFAULT_LIMIT);

            $criteria = new Criteria();
            $criteria->setLimit(max(1, min(self::MAX_LIMIT, $limit)));
            $criteria->addSorting(new FieldSorting('name', FieldSorting::ASCENDING));
        }

        $criteria->addAssociation('media');

        if ($config->get('onlyWithLogo')?->getBoolValue()) {
            $criteria->addFilter(new NotFilter(NotFilter::CONNECTION_AND, [
                new EqualsFilter('mediaId', null),
            ]));
        }

        $criteriaCollection = new CriteriaCollection();
        $criteriaCollection->add('manufacturers_' . $slot->getUniqueIdentifier(), ProductManufacturerDefinition::class, $criteria);

        return $criteriaCollection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $brandSlider = new ZenBrandStruct();
        $slot->setData($brandSlider);

        $searchResult = $result->get('manufacturers_' . $slot->getUniqueIdentifier());

        if (!$searchResult) {
            return;
        }

        $config = $slot->getFieldConfig();
        $entities = $searchResult->getEntities();

        if ($config->get('selectionMode')?->getStringValue() === 'all') {
            $manufacturers = array_values($entities->getElements());
        } else {
            // the search result is not sorted, so the configured order of the ids is restored
            $manufacturers = [];

            foreach ($this->getManufacturerIds($slot) as $id) {
                $manufacturer = $entities->get($id);

                if ($manufacturer instanceof ProductManufacturerEntity) {
                    $manufacturers[] = $manufacturer;
                }
            }
        }

        $brandSlider->setManufacturers($manufacturers);
    }

    /**
     * @return string[]
     */
    private function getManufacturerIds(CmsSlotEntity $slot): array
    {
        $value = $slot->getFieldConfig()->get('manufacturers')?->getArrayValue() ?? [];

        return array_values(array_unique(array_filter($value, static fn ($id): bool => \is_string($id) && $id !== '')));
    }
}
