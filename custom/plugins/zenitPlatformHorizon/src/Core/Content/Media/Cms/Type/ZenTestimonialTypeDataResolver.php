<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Media\Cms\Type;

use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenTestimonialStruct;
use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;

class ZenTestimonialTypeDataResolver extends AbstractCmsElementResolver
{
    public function __construct(
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService
    ) {
    }

    public function getType(): string
    {
        return 'zen-testimonial';
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return null;
        }

        $itemsConfig = $slot->getFieldConfig()->get('testimonialItems');
        if ($itemsConfig === null || !$itemsConfig->isStatic()) {
            return null;
        }

        $mediaIds = array_values(array_filter(array_column($itemsConfig->getArrayValue(), 'mediaId')));
        if (empty($mediaIds)) {
            return null;
        }

        $criteriaCollection = new CriteriaCollection();
        $criteriaCollection->add('media_' . $slot->getUniqueIdentifier(), MediaDefinition::class, new Criteria($mediaIds));

        return $criteriaCollection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $testimonial = new ZenTestimonialStruct();
        $slot->setData($testimonial);

        $itemsConfig = $slot->getFieldConfig()->get('testimonialItems');
        if ($itemsConfig === null || !$itemsConfig->isStatic()) {
            return;
        }

        $mediaResult = $result->get('media_' . $slot->getUniqueIdentifier());

        foreach ($itemsConfig->getArrayValue() as $item) {
            if (empty($item['quote'])) {
                continue;
            }

            $media = null;
            if (!empty($item['mediaId']) && $mediaResult) {
                $media = $mediaResult->get($item['mediaId']);
            }

            $testimonial->addItem([
                'quote' => (string) $item['quote'],
                'name' => $item['name'] ?? null,
                'subline' => $item['subline'] ?? null,
                'rating' => (float) ($item['rating'] ?? 0),
                'url' => $item['url'] ?? null,
                'newTab' => (bool) ($item['newTab'] ?? false),
                'media' => $media instanceof MediaEntity ? $media : null,
            ]);
        }
    }
}
