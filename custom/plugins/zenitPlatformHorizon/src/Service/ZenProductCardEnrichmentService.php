<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service;

use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Theme\ThemeConfigValueAccessor;

class ZenProductCardEnrichmentService
{
    private const IMG_SWITCH_MIN_IMAGES = 2;

    private const IMG_SWITCH_MAX_IMAGES = 10;

    private const IMG_SWITCH_DEFAULT_IMAGES = 5;

    public function __construct(
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService,
        private readonly ProductVariantsLoaderService $productVariantsLoaderService,
        private readonly ThemeConfigValueAccessor $themeConfigAccessor,
        private readonly ZenReviewCountService $zenReviewCountService
    ) {
    }

    /**
     * Associations needed by the product cards, e.g. to switch the cover image
     *
     * The product media are only added if the image switch is active, sorted by position and
     * limited to the number of images it shows (including the cover). Equal positions are sorted
     * by id, so the limit always selects the same images in the order the template shows them.
     *
     * The limit and sorting of an already existing media association are left untouched,
     * because the extension that added it may need other product images. Only the media
     * entities are added to it, so the images have a URL.
     */
    public function addAssociations(Criteria $criteria, SalesChannelContext $context): void
    {
        $themeId = $this->zenThemeEnvironmentHelperService->getThemeId($context);

        if (\in_array($this->themeConfigAccessor->get('zen-product-listing-card-img-switch', $context, $themeId), [null, 'none'], true)) {
            return;
        }

        if ($criteria->hasAssociation('media')) {
            $criteria->getAssociation('media')->addAssociation('media');

            return;
        }

        $criteria->getAssociation('media')
            ->addSorting(new FieldSorting('position'), new FieldSorting('id'))
            ->setLimit($this->getImgSwitchLimit($context, $themeId))
            ->addAssociation('media');
    }

    /**
     * Loads the variants for the variant switch and the review count of the product cards,
     * depending on the theme configuration
     */
    public function enrichProducts(ProductCollection $products, SalesChannelContext $context): void
    {
        if ($products->count() === 0) {
            return;
        }

        if ($this->hasCardVariantSwitch($context)) {
            $this->enrichVariants($products, $context);
        }

        if ($this->hasReviewCount($context)) {
            $this->zenReviewCountService->enrichProducts($products->getElements());
        }
    }

    private function getImgSwitchLimit(SalesChannelContext $context, ?string $themeId): int
    {
        if (($this->themeConfigAccessor->get('zen-product-listing-card-img-switch-mode', $context, $themeId) ?? 'second') === 'second') {
            return self::IMG_SWITCH_MIN_IMAGES;
        }

        $imageCount = $this->themeConfigAccessor->get('zen-product-listing-card-img-switch-count', $context, $themeId) ?? self::IMG_SWITCH_DEFAULT_IMAGES;

        return max(self::IMG_SWITCH_MIN_IMAGES, min(self::IMG_SWITCH_MAX_IMAGES, (int) $imageCount));
    }

    private function enrichVariants(ProductCollection $products, SalesChannelContext $context): void
    {
        foreach ($products as $product) {
            $parentId = $product->getParentId();

            if (!$parentId && $product->getChildCount() <= 0) {
                continue;
            }

            $parentId = $parentId ?? $product->getId();

            $settings = $this->productVariantsLoaderService->getProductVariantSettings([$parentId], $context->getContext());
            $this->productVariantsLoaderService->loadVariants($product, $settings, $context);
        }
    }

    private function hasCardVariantSwitch(SalesChannelContext $context): bool
    {
        $themeId = $this->zenThemeEnvironmentHelperService->getThemeId($context);

        $position = $this->themeConfigAccessor->get('zen-product-listing-card-variant-switcher-position', $context, $themeId);
        $positionMobile = $this->themeConfigAccessor->get('zen-product-listing-card-variant-switcher-position-mobile', $context, $themeId);

        return !\in_array($position, [null, 'none', 'hidden'], true) || !\in_array($positionMobile, [null, 'none', 'hidden'], true);
    }

    private function hasReviewCount(SalesChannelContext $context): bool
    {
        $themeId = $this->zenThemeEnvironmentHelperService->getThemeId($context);

        return (bool) $this->themeConfigAccessor->get('zen-product-listing-card-rating-count', $context, $themeId);
    }
}
