<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service;

use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Shopware\Core\Content\Product\DataAbstractionLayer\VariantListingConfig;
use Shopware\Core\Content\Product\Aggregate\ProductConfiguratorSetting\ProductConfiguratorSettingEntity;
use Shopware\Core\Content\Product\SalesChannel\Detail\AbstractAvailableCombinationLoader;
use Shopware\Core\Content\Product\SalesChannel\Detail\AvailableCombinationResult;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Property\Aggregate\PropertyGroupOption\PropertyGroupOptionCollection;
use Shopware\Core\Content\Property\Aggregate\PropertyGroupOption\PropertyGroupOptionEntity;
use Shopware\Core\Content\Property\PropertyGroupCollection;
use Shopware\Core\Content\Property\PropertyGroupDefinition;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerWishlistProduct\CustomerWishlistProductCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Struct\ArrayEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class ProductVariantsLoaderService
{
    private ?string $themeId = null;
    private ?int $maxGroupCount = null;
    private ?int $maxOptionsPerGroup = null;
    private ?bool $notCombinableAsCrossOut = null;

    private array $variantIdMaps = [];

    public function __construct(
        private readonly AbstractAvailableCombinationLoader $combinationLoader,
        private readonly EntityRepository                   $productRepository,
        private readonly EntityRepository                   $productConfiguratorRepository,
        private readonly ZenThemeEnvironmentHelperService   $zenThemeEnvironmentHelperService,
    ) {
    }

    public function loadVariants(SalesChannelProductEntity $product, EntityCollection $settings, SalesChannelContext $salesChannelContext): void
    {
        $allGroupsArray = $this->setSettings($product, $settings);
        $allGroups = $this->sortSettings($allGroupsArray, $product);

        // this is done in the bulk aswell so only get the config values if loadVariants is not run by bulk
        if ($this->themeId === null) {
            $this->themeId = $this->zenThemeEnvironmentHelperService->getThemeId($salesChannelContext);
            $this->maxGroupCount = $this->getMaxGroupCount($salesChannelContext);
            $this->maxOptionsPerGroup = $this->getMaxOptionCount($salesChannelContext);
            $this->notCombinableAsCrossOut = $this->getNotCombinableAsCrossOut($salesChannelContext);
        }

        $notCombinableCrossOut = $this->notCombinableAsCrossOut; // check if not available options should be crossed out
        $maxGroupCount = $this->maxGroupCount; // limit loaded groups
        $maxOptionsPerGroup = $this->maxOptionsPerGroup; // limit loaded options

        $productId = $product->getParentId() ?? $product->getId();
        $combinations = $this->combinationLoader->loadCombinations($productId, $salesChannelContext);

        [$current, $currentOptionLabels] = $this->buildCurrentOptions($product, $allGroups, $combinations);

        $groups = $allGroups;

        if ($maxGroupCount > 0) {
            $limitedGroups = \array_slice($groups->getElements(), 0, $maxGroupCount, true);
            $groups = new PropertyGroupCollection($limitedGroups);

            // limit labels to visible groups
            $visibleGroupIds     = $groups->getIds();
            $currentOptionLabels = \array_intersect_key(
                $currentOptionLabels,
                \array_flip($visibleGroupIds)
            );
        }

        $isMainProduct = $product->getParentId() === null && $product->getChildCount() > 0;
        $onlyOneGroup = $groups->count() === 1;

        $productOptionsArray = [];

        foreach ($groups as $group) {
            $groupDisplayType = $group->getDisplayType();
            $options = $group->getOptions();

            if (!$options instanceof PropertyGroupOptionCollection) {
                continue;
            }

            $optionsCombinations = [];
            $totalOptions = 0;
            $shownOptions = 0;

            $activeOptionId = null;
            $activeTrimmed = false;

            if (!$isMainProduct && isset($current[$group->getId()])) {
                $activeOptionId = $current[$group->getId()];
            }

            foreach ($options as $option) {
                // check if not available options should be crossed out
                if (!$notCombinableCrossOut) {
                    $isCombinable = true;
                } else {
                    if ($onlyOneGroup) {
                        // we do not need too much logic if only one option is available
                        if (!$combinations->hasOptionId($option->getId())) {
                            $group->getOptions()->remove($option->getId());
                            continue;
                        }

                        $isCombinable = true;
                    } else {
                        // check if the option is available/combinable
                        $isCombinable = $this->isCombinable($option, $current, $combinations);

                        if ($isCombinable === null) {
                            $group->getOptions()->remove($option->getId());
                            continue;
                        }
                    }
                }

                $totalOptions++;

                // check if we are looping through the active Option
                $isActiveOption = $activeOptionId !== null && $activeOptionId === $option->getId();

                if ($maxOptionsPerGroup > 0 && $shownOptions >= $maxOptionsPerGroup) {
                    if ($isActiveOption) {
                        // check if the current looped option is the active one
                        $activeTrimmed = true;
                    } else {
                        // option is trimmed so skip
                        continue;
                    }
                }

                $option->setCombinable($isCombinable);

                if ($isMainProduct) {
                    $isActiveOption = false;
                }

                $optionSelection = $current;
                $optionSelection[$option->getGroupId()] = $option->getId();

                $variantId = $this->resolveVariantId(
                    $productId,
                    $optionSelection,
                    $option->getGroupId(),
                    $salesChannelContext->getContext()
                );

                if ($variantId === null) {
                    continue;
                }

                $setting = $option->getConfiguratorSetting();
                $position = $setting?->getPosition() ?? $option->getPosition() ?? 0;

                // load data for displayTypes (reset per option to avoid leaking values from a previous group)
                $media = null;
                $colorHexCode = null;

                if ($groupDisplayType === 'media') {
                    $media = $option->getMedia();
                } else if ($groupDisplayType === 'color') {
                    $colorHexCode = $option->getColorHexCode();
                }

                // if the variant has a media for the option
                $configuratorSettingMedia = $option->getConfiguratorSetting()?->getMedia();

                // option data for the storefront
                $optionsCombinations[] = [
                    'id' => $option->getId(),
                    'name' => $option->getTranslated()['name'],
                    'position' => $position,
                    'translated' => $option->getTranslated(),
                    'variantId' => $variantId,
                    'combinable' => $isCombinable,
                    'isActive' => $isActiveOption,
                    'colorHexCode' => $colorHexCode ?? '',
                    'media' => $media ?? null,
                    'configuratorSettingMedia' => $configuratorSettingMedia ?? null
                ];

                $shownOptions++;
            }

            if ($maxOptionsPerGroup > 0 && !empty($optionsCombinations)) {
                if ($activeTrimmed) {
                    // active is outside trimmed so not directly visible - move it to the front
                    $activeIndex = null;

                    // using for each to improve performance
                    foreach ($optionsCombinations as $id => $row) {
                        if (!empty($row['isActive'])) {
                            $activeIndex = $id;
                            break;
                        }
                    }

                    // extract active option from current position and move it to the front
                    if ($activeIndex !== null && $activeIndex > 0) {
                        $activeOptionPayload = $optionsCombinations[$activeIndex];
                        array_splice($optionsCombinations, $activeIndex, 1);
                        array_unshift($optionsCombinations, $activeOptionPayload);
                    }
                }

                // if the options exceed the configured threshold, remove one non-active option from the end while preserving order
                if (count($optionsCombinations) > $maxOptionsPerGroup) {
                    for ($i = count($optionsCombinations) - 1; $i >= 0; $i--) {
                        if (empty($optionsCombinations[$i]['isActive'])) {
                            array_splice($optionsCombinations, $i, 1);
                            break;
                        }
                    }
                }
            }

            // group data for the storefront
            if (!empty($optionsCombinations)) {
                $productOptionsArray[] = [
                    'id' => $group->getId(),
                    'groupTranslated' => $group->getTranslated(),
                    'displayType' => $group->getDisplayType(),
                    'groupOptions' => $optionsCombinations,
                    'optionsTotalCount' => $totalOptions,
                ];
            }
        }

        $product->addExtension('zenitVariantsData', new ArrayEntity([
            'groups' => $productOptionsArray,
            'currentOptions' => $current,
            'currentOptionLabels' => $currentOptionLabels,
        ]));
    }

    public function loadVariantsBulk(array|ProductCollection|CustomerWishlistProductCollection $products, SalesChannelContext $salesChannelContext): void
    {
        $parentIds = [];
        $variantProducts = [];

        $this->themeId = $this->zenThemeEnvironmentHelperService->getThemeId($salesChannelContext);

        $this->maxGroupCount = $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-groups-threshold', $salesChannelContext, $this->themeId) ?? 0;
        $this->maxOptionsPerGroup = $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-options-threshold', $salesChannelContext, $this->themeId) ?? 0;
        $this->notCombinableAsCrossOut = $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-options-not-combinable-cross-out', $salesChannelContext, $this->themeId) ?? false;

        foreach ($products as $product) {
            if ($product->getParentId()) {
                $parentIds[] = $product->getParentId();
                $variantProducts[] = $product;
            } elseif ($product->getChildCount() > 0) {
                $parentIds[] = $product->getId();
                $variantProducts[] = $product;
            }
        }

        if (empty($variantProducts)) {
            return;
        }

        $settings = $this->getProductVariantSettings(
            array_unique($parentIds),
            $salesChannelContext->getContext()
        );

        foreach ($variantProducts as $product) {
            $this->loadVariants($product, $settings, $salesChannelContext);
        }
    }

    private function setSettings(SalesChannelProductEntity $product, EntityCollection $settings): array
    {
        $groups = [];
        $productId = $product->getParentId() ?: $product->getId();

        foreach ($settings as $setting) {
            if ($productId !== $setting->getProductId()) {
                continue;
            }

            $option = $setting->getOption();
            if ($option === null) {
                continue;
            }

            $group = $option->getGroup();
            if ($group === null) {
                continue;
            }

            $groupId = $group->getId();

            if (!isset($groups[$groupId])) {
                $groupClone = clone $group;
                $groupClone->setOptions(new PropertyGroupOptionCollection());

                $groups[$groupId] = $groupClone;
            }

            $groupClone = $groups[$groupId];

            $optionClone = clone $option;
            $optionClone->setConfiguratorSetting($setting);

            $optionsCollection = $groupClone->getOptions();
            if (!$optionsCollection->has($optionClone->getId())) {
                $optionsCollection->add($optionClone);
            }
        }

        return $groups;
    }

    private function sortSettings(array $groups, SalesChannelProductEntity $product): PropertyGroupCollection
    {
        if (empty($groups)) {
            return new PropertyGroupCollection();
        }

        $normalizedGroups = [];
        foreach ($groups as $group) {
            if (!$group) {
                continue;
            }

            if (!$group->getOptions()) {
                $group->setOptions(new PropertyGroupOptionCollection());
            }

            $normalizedGroups[$group->getId()] = $group;
        }

        foreach ($normalizedGroups as $group) {
            $options = $group->getOptions();
            if ($options === null) {
                continue;
            }

            $options->sort(
                static function (PropertyGroupOptionEntity $a, PropertyGroupOptionEntity $b) use ($group): int {
                    $settingA = $a->getConfiguratorSetting();
                    $settingB = $b->getConfiguratorSetting();

                    $hasSettingA = $settingA instanceof ProductConfiguratorSettingEntity;
                    $hasSettingB = $settingB instanceof ProductConfiguratorSettingEntity;

                    if ($hasSettingA && $hasSettingB) {
                        $posA = $settingA->getPosition();
                        $posB = $settingB->getPosition();

                        if ($posA !== $posB) {
                            return $posA <=> $posB;
                        }
                    }

                    if ($group->getSortingType() === PropertyGroupDefinition::SORTING_TYPE_ALPHANUMERIC) {
                        $nameA = (string) $a->getTranslation('name');
                        $nameB = (string) $b->getTranslation('name');

                        return strnatcmp($nameA, $nameB);
                    }

                    $aPos = $a->getTranslation('position') ?? $a->getPosition() ?? 0;
                    $bPos = $b->getTranslation('position') ?? $b->getPosition() ?? 0;

                    return $aPos <=> $bPos;
                }
            );
        }

        $collection = new PropertyGroupCollection($normalizedGroups);

        $config = $product->getVariantListingConfig();
        if ($config instanceof VariantListingConfig) {
            $config = $config->getConfiguratorGroupConfig();
        }

        if ($config === null || $config === []) {
            $collection->sortByPositions();

            return $collection;
        }

        $sortedGroupIds = array_column($config, 'id');
        $sortedGroupIds = array_unique(array_merge($sortedGroupIds, $collection->getIds()));

        $collection->sortByIdArray($sortedGroupIds);

        return $collection;
    }

    private function buildCurrentOptions(SalesChannelProductEntity $product, PropertyGroupCollection $groups, AvailableCombinationResult $combinations): array
    {
        $optionIds = $product->getOptionIds() ?? [];

        if ($optionIds instanceof \Traversable) {
            $optionIds = iterator_to_array($optionIds);
        }

        $keyMap  = $groups->getOptionIdMap();
        $current = [];

        if (!empty($optionIds)) {
            foreach ($optionIds as $optId) {
                if (isset($keyMap[$optId])) {
                    $current[$keyMap[$optId]] = $optId;
                }
            }
        }

        if (empty($current) && $product->getParentId() === null && $product->getChildCount() > 0) {
            $allCombinations = $combinations->getCombinations();

            if (!empty($allCombinations)) {
                $firstCombo = reset($allCombinations);

                foreach ($firstCombo as $optId) {
                    if (isset($keyMap[$optId])) {
                        $current[$keyMap[$optId]] = $optId;
                    }
                }
            }
        }

        $labels = [];

        if (!empty($current)) {
            foreach ($groups as $group) {
                $groupId = $group->getId();

                if (!isset($current[$groupId])) {
                    continue;
                }

                $optionId = $current[$groupId];
                $option   = $group->getOptions() ? $group->getOptions()->get($optionId) : null;

                if (!$option instanceof PropertyGroupOptionEntity) {
                    continue;
                }

                $labels[$groupId] = [
                    'groupId' => $groupId,
                    'groupName' => (string) $group->getTranslation('name'),
                    'optionId' => $optionId,
                    'optionName' => (string) $option->getTranslation('name'),
                    'groupTranslated' => $group->getTranslated(),
                    'optionTranslated' => $option->getTranslated(),
                ];
            }
        }

        return [$current, $labels];
    }

    public function getProductVariantSettings(array $productIds, Context $context): EntityCollection
    {
        $criteria = (new Criteria())
            ->addFilter(new EqualsAnyFilter('productId', $productIds))
            ->addAssociation('option.group')
            ->addAssociation('option.media')
            ->addAssociation('media')
            ->addSorting(new FieldSorting('option.group.position'))
            ->addSorting(new FieldSorting('option.position'))
            ->addSorting(new FieldSorting('position'));

        return $this->productConfiguratorRepository->search($criteria, $context)->getEntities();
    }

    /**
     * check against a single cached variant map instead of one DB query per option.
     */
    private function resolveVariantId(string $productId, array $optionSelection, string $switchedGroupId, Context $context): ?string
    {
        $map = $this->getVariantIdMap($productId, $context);
        $options = $optionSelection;

        $variantId = $map[$this->hashOptionIds($options)] ?? null;
        if ($variantId !== null) {
            return $variantId;
        }

        // fallback like shopware does
        while (count($options) > 1) {
            foreach ($options as $groupId => $optionId) {
                if ($groupId !== $switchedGroupId) {
                    unset($options[$groupId]);
                    break;
                }
            }

            $variantId = $map[$this->hashOptionIds($options)] ?? null;
            if ($variantId !== null) {
                return $variantId;
            }
        }

        return null;
    }

    // map of hashed option-id-combination to variant id
    private function getVariantIdMap(string $productId, Context $context): array
    {
        if (isset($this->variantIdMaps[$productId])) {
            return $this->variantIdMaps[$productId];
        }

        $criteria = (new Criteria())
            ->addFilter(new EqualsFilter('parentId', $productId));

        $variants = $this->productRepository->search($criteria, $context)->getEntities();

        $map = [];
        foreach ($variants as $variant) {
            $optionIds = $variant->getOptionIds();

            if (empty($optionIds)) {
                continue;
            }

            $map[$this->hashOptionIds($optionIds)] = $variant->getId();
        }

        return $this->variantIdMaps[$productId] = $map;
    }

    private function hashOptionIds(array $optionIds): string
    {
        $optionIds = array_values($optionIds);
        sort($optionIds);

        return implode('-', $optionIds);
    }

    private function isCombinable(PropertyGroupOptionEntity $option, array $current, AvailableCombinationResult $combinations): ?bool
    {
        $selection = $current;

        unset($selection[$option->getGroupId()]);
        $selection[$option->getGroupId()] = $option->getId();

        $combination = array_values($selection);

        if ($combinations->hasCombination($combination)) {
            return true;
        }

        return $combinations->hasOptionId($option->getId()) ? false : null;
    }

    private function getMaxGroupCount(SalesChannelContext $salesChannelContext): int
    {
        return $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-groups-threshold', $salesChannelContext, $this->themeId) ?? 0;
    }

    private function getMaxOptionCount(SalesChannelContext $salesChannelContext): int
    {
        return $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-options-threshold', $salesChannelContext, $this->themeId) ?? 0;
    }

    private function getNotCombinableAsCrossOut(SalesChannelContext $salesChannelContext): bool
    {
        return $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-product-listing-card-variant-switcher-options-not-combinable-cross-out', $salesChannelContext, $this->themeId) ?? false;
    }
}
