<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\PrefixFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

class ProductImportService
{
    private const PROTECTED_FIELDS = [
        'id', 'versionId', 'parentId', 'productNumber', 'createdAt', 'updatedAt', 'active', 'stock',
        'taxId', 'tax', 'price', 'unitId', 'manufacturerId', 'deliveryTimeId', 'cmsPageId', 'coverId',
        'categories', 'visibilities', 'media', 'properties', 'options', 'children', 'translations',
        'customFields', 'configuratorSettings', 'variantListingConfig',
    ];

    // the placeholder in a custom field value for the datasheet of the set
    private const DATASHEET_TOKEN = '{datasheet}';

    /** @var array<string, string> the media id of a file named by a "{media:<path>}" value, by its path */
    private array $mediaTokenIds = [];

    public function __construct(
        private readonly EntityRepository $productRepository,
        private readonly EntityRepository $taxRepository,
        private readonly EntityRepository $propertyGroupRepository,
        private readonly EntityRepository $languageRepository,
        private readonly EntityRepository $salesChannelRepository,
        private readonly EntityRepository $deliveryTimeRepository,
        private readonly EntityRepository $unitRepository,
        private readonly EntityRepository $categoryRepository,
        private readonly MediaImportService $mediaImportService,
        private readonly DemoManufacturerService $demoManufacturerService,
    ) {}

    /** @var array<string, true> category ids that exist, products only get assigned to those */
    private array $existingCategoryIds = [];

    public function import(DemoSetData $demoSet, Context $context, ?int $offset = null, ?int $limit = null, ?GlobalDemoData $global = null): int
    {
        $this->productNumberBase = $demoSet->productNumberBase;
        $this->productNumberPrefix = $demoSet->productNumberPrefix;

        $allProducts = $demoSet->products;
        $products = $offset === null ? $allProducts : array_slice($allProducts, $offset, $limit);

        if (empty($products)) {
            return 0;
        }

        // only products that are missing are added, the ones in the shop are left as they are (no changed entities get overwritten)
        $existingIds = array_flip($this->productRepository->searchIds(
            new Criteria(array_map(fn(array $p) => $this->generateId($p['technicalName']), $products)),
            $context
        )->getIds());
        $products = array_values(array_filter($products, fn(array $p) => !isset($existingIds[$this->generateId($p['technicalName'])])));

        if ($global !== null) {
            $this->demoManufacturerService->import($global, $context);
        }

        $this->hasManufacturer = $this->demoManufacturerService->exists($context);

        if ($this->hasManufacturer) {
            $this->assignManufacturerWhereMissing(array_keys($existingIds), $context);
        }

        if (empty($products)) {
            return 0;
        }

        $tax = $this->findTax($demoSet->taxRate, $context);
        $setName = $demoSet->technicalName;
        $this->existingCategoryIds = $this->findExistingCategoryIds($products, $setName, $context);
        $salesChannelId = $this->findDefaultSalesChannelId($context);
        $langIds = $this->findLanguageIds($context);
        $manufacturerIds = $this->resolveManufacturers($products, $setName, $langIds, $context);
        $deliveryTimeIds = $this->findDeliveryTimeIds($context);
        $propertyOptionIds = $this->resolveProperties($products, $setName, $langIds, $context);
        $datasheetMediaId = $this->resolveDatasheetMediaId($setName, $demoSet->datasheet, $context);
        $this->mediaTokenIds = $this->resolveMediaTokens($products, $setName, $context);
        $unitIds = $this->resolveUnitIds($products, $langIds, $context);
        $productNumbers = $this->buildProductNumberMap($allProducts, $context);

        $importedAt = new \DateTimeImmutable();

        $standardProducts = array_values(array_filter($products, fn($p) => !isset($p['variants'])));
        $variantProducts  = array_values(array_filter($products, fn($p) => isset($p['variants'])));

        if (!empty($standardProducts)) {
            $payload = array_map(
                fn($p) => $this->buildStandardPayload($p, $tax, $setName, $salesChannelId, $langIds, $manufacturerIds, $deliveryTimeIds, $propertyOptionIds, $datasheetMediaId, $unitIds, $productNumbers, $importedAt, $context),
                $standardProducts
            );
            $this->productRepository->upsert($payload, $context);
        }

        foreach ($variantProducts as $product) {
            $this->importVariantProduct($product, $tax, $setName, $salesChannelId, $langIds, $manufacturerIds, $deliveryTimeIds, $propertyOptionIds, $datasheetMediaId, $unitIds, $productNumbers, $importedAt, $context);
        }

        return count($products);
    }

    private function assignManufacturerWhereMissing(array $productIds, Context $context): void
    {
        if ($productIds === []) {
            return;
        }

        $criteria = new Criteria($productIds);
        $criteria->addFilter(new EqualsFilter('manufacturerId', null));
        $missing = $this->productRepository->searchIds($criteria, $context)->getIds();

        if ($missing !== []) {
            $this->productRepository->update(
                array_map(static fn(string $id) => ['id' => $id, 'manufacturerId' => DemoManufacturerService::id()], array_values($missing)),
                $context
            );
        }
    }

    /**
     * A product keeps the number it already has in the shop, so a changed set (other products, other
     * order) can be imported over an earlier import. New products get the next free numbers of the
     * set's range.
     *
     * @return array<string, string> technicalName => productNumber
     */
    private function buildProductNumberMap(array $products, Context $context): array
    {
        $technicalNames = [];

        foreach ($products as $product) {
            $technicalNames[] = $product['technicalName'];

            foreach ($product['variants']['combinations'] ?? [] as $combo) {
                $technicalNames[] = $combo['technicalName'];
            }
        }

        $idByName = [];

        foreach ($technicalNames as $technicalName) {
            $idByName[$technicalName] = $this->generateId($technicalName);
        }

        $numbers = [];
        $taken = [];

        $criteria = new Criteria();
        $criteria->addFilter(new PrefixFilter('productNumber', $this->productNumberPrefix));
        $criteria->setLimit(10000);

        $nameById = array_flip($idByName);
        $demoProducts = $this->productRepository->search($criteria, $context)->getEntities();

        foreach ($demoProducts as $existing) {
            if (isset($nameById[$existing->getId()])) {
                $numbers[$nameById[$existing->getId()]] = $existing->getProductNumber();
            }

            $taken[$existing->getProductNumber()] = true;
        }

        $next = $this->productNumberBase;

        foreach ($technicalNames as $technicalName) {
            if (isset($numbers[$technicalName])) {
                continue;
            }

            do {
                $number = $this->productNumberPrefix . $next++;
            } while (isset($taken[$number]));

            $numbers[$technicalName] = $number;
            $taken[$number] = true;
        }

        return $numbers;
    }

    private function importVariantProduct(array $product, array $tax, string $setName, string $salesChannelId, array $langIds, array $manufacturerIds, array $deliveryTimeIds, array $propertyOptionIds, ?string $datasheetMediaId, array $unitIds, array $productNumbers, \DateTimeImmutable $importedAt, Context $context): void
    {
        $variantDef = $product['variants'];
        $parentId   = $this->generateId($product['technicalName']);

        $groupPayload = [];
        foreach ($variantDef['propertyGroups'] as $group) {
            $groupEntry = [
                'id' => $this->generateId($group['technicalName']),
                'displayType' => $group['displayType'] ?? 'text',
                'sortingType' => $group['sortingType'] ?? 'alphanumeric',
                'options' => array_map(fn($opt) => array_merge(
                    [
                        'id' => $this->generateId($opt['technicalName']),
                    ],
                    isset($opt['colorHexCode']) ? ['colorHexCode' => $opt['colorHexCode']] : [],
                    isset($opt['position']) ? ['position' => $opt['position']] : [],
                    $this->translatableFields(['name' => $opt['name']], $opt['translations'] ?? [], $langIds)
                ), $group['options']),
            ];

            $groupEntry = array_merge($groupEntry, $this->translatableFields(['name' => $group['name']], $group['translations'] ?? [], $langIds));
            $groupPayload[] = $groupEntry;
        }
        $this->addMissingPropertyGroups($groupPayload, $context);

        $allOptionTechNames = array_merge(
            ...array_map(
                fn($group) => array_column($group['options'], 'technicalName'),
                $variantDef['propertyGroups']
            )
        );

        $configuratorSettings = array_map(fn($optTechName) => [
            'id'       => $this->generateId('cs_' . $product['technicalName'] . '_' . $optTechName),
            'optionId' => $this->generateId($optTechName),
        ], $allOptionTechNames);

        $configuratorGroupConfig = array_map(fn($group) => [
            'id'                    => $this->generateId($group['technicalName']),
            'representation'        => 'box',
            'expressionForListings' => true,
        ], $variantDef['propertyGroups']);

        // informational only - a parent with stock 0 looks sold out in listings
        $parentStock = array_sum(array_column($variantDef['combinations'], 'stock'));

        $parentPayload = array_merge([
            'id'            => $parentId,
            'productNumber' => $productNumbers[$product['technicalName']],
            'createdAt'     => $importedAt,
            'stock'         => $parentStock,
            'active'        => $product['active'] ?? true,
            'taxId'         => $tax['id'],
            'deliveryTimeId' => $this->resolveDeliveryTimeId($product['technicalName'], $deliveryTimeIds),
            'price'         => [$this->buildPriceEntry($product['price'], $tax['rate'], $product['listPrice'] ?? null)],
            'categories' => array_map(fn(string $id) => ['id' => $id], $this->resolveCategoryIds($product, $setName)),
            'visibilities' => [[
                'id'             => $this->generateId($product['technicalName'] . '_vis'),
                'salesChannelId' => $salesChannelId,
                'visibility'     => ProductVisibilityDefinition::VISIBILITY_ALL,
            ]],
            'variantListingConfig' => [
                'displayParent'           => false,
                'mainVariantId'           => null,
                'configuratorGroupConfig' => $configuratorGroupConfig,
            ],
            'configuratorSettings' => $configuratorSettings,
            'customFields' => $this->buildCustomFields($product, $datasheetMediaId),
        ],
            $this->buildManufacturerReference($product, $manufacturerIds),
            $this->buildShopFields($product),
            $this->buildPropertiesPayload($product, $propertyOptionIds),
            $this->buildUnitPricePayload($product, $unitIds),
            $this->translatableFields(array_merge($this->nameFallbackFields($product), $this->searchKeywordsFallback($product)), $product['translations'] ?? [], $langIds),
            $this->buildGalleryMediaPayload($product['media'] ?? null, $product['technicalName'], $setName, $context)
        );

        $this->productRepository->upsert([$parentPayload], $context);

        $childPayload = array_map(fn($combo) => array_merge([
            'id'            => $this->generateId($combo['technicalName']),
            'parentId'      => $parentId,
            'productNumber' => $productNumbers[$combo['technicalName']],
            'createdAt'     => $importedAt,
            'stock'         => $combo['stock'],
            'options'       => array_map(fn($optTechName) => [
                'id' => $this->generateId($optTechName),
            ], $combo['options']),
        ], $this->buildVariantMediaPayload($combo['media'] ?? null, $combo['technicalName'], $setName, $context)), $variantDef['combinations']);

        $this->productRepository->upsert($childPayload, $context);

    }

    private function buildStandardPayload(array $product, array $tax, string $setName, string $salesChannelId, array $langIds, array $manufacturerIds, array $deliveryTimeIds, array $propertyOptionIds, ?string $datasheetMediaId, array $unitIds, array $productNumbers, \DateTimeImmutable $importedAt, Context $context): array
    {
        return array_merge([
            'id'            => $this->generateId($product['technicalName']),
            'productNumber' => $productNumbers[$product['technicalName']],
            'createdAt'     => $importedAt,
            'stock'         => $product['stock'],
            'active'        => $product['active'] ?? true,
            'taxId'         => $tax['id'],
            'deliveryTimeId' => $this->resolveDeliveryTimeId($product['technicalName'], $deliveryTimeIds),
            'price'         => [$this->buildPriceEntry($product['price'], $tax['rate'], $product['listPrice'] ?? null)],
            'categories' => array_map(fn(string $id) => ['id' => $id], $this->resolveCategoryIds($product, $setName)),
            'visibilities' => [[
                'id'             => $this->generateId($product['technicalName'] . '_vis'),
                'salesChannelId' => $salesChannelId,
                'visibility'     => ProductVisibilityDefinition::VISIBILITY_ALL,
            ]],
            'customFields' => $this->buildCustomFields($product, $datasheetMediaId),
        ],
            $this->buildManufacturerReference($product, $manufacturerIds),
            $this->buildShopFields($product),
            $this->buildPropertiesPayload($product, $propertyOptionIds),
            $this->buildUnitPricePayload($product, $unitIds),
            $this->translatableFields(array_merge($this->nameFallbackFields($product), $this->searchKeywordsFallback($product)), $product['translations'] ?? [], $langIds),
            $this->buildGalleryMediaPayload($product['media'] ?? null, $product['technicalName'], $setName, $context)
        );
    }

    private bool $hasManufacturer = false;

    private int $productNumberBase = 0;

    private string $productNumberPrefix = '';

    /**
     * Name and description every product already has, used for the default language.
     *
     * @return array<string, mixed>
     */
    private function nameFallbackFields(array $product): array
    {
        return [
            'name'        => $product['name'],
            'description' => $product['description'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function searchKeywordsFallback(array $product): array
    {
        return ['customSearchKeywords' => $product['customSearchKeywords'] ?? []];
    }

    /**
     * The fields the API says go to the product as they are (weight, ean, ...), without the ones the
     * import controls itself.
     *
     * @return array<string, mixed>
     */
    private function buildShopFields(array $product): array
    {
        $fields = is_array($product['shopFields'] ?? null) ? $product['shopFields'] : [];

        return array_filter(
            array_diff_key($fields, array_flip(self::PROTECTED_FIELDS)),
            static fn($value, $name) => is_string($name) && preg_match('/^[a-zA-Z]+$/', $name) === 1 && (is_scalar($value) || $value === null),
            ARRAY_FILTER_USE_BOTH
        );
    }

    private function buildUnitPricePayload(array $product, array $unitIds): array
    {
        if (!isset($product['unit'], $unitIds[$product['unit']['code']])) {
            return [];
        }

        return [
            'unitId'        => $unitIds[$product['unit']['code']],
            'purchaseUnit'  => $product['unit']['purchaseUnit'],
            'referenceUnit' => $product['unit']['referenceUnit'],
        ];
    }

    /**
     * The custom fields the API names for the product, for every theme instance. The datasheet
     * token becomes the id of the uploaded datasheet, without a datasheet the field is left out.
     *
     * @return array<string, mixed>
     */
    private function buildCustomFields(array $product, ?string $datasheetMediaId = null): array
    {
        $customFields = [];

        foreach (is_array($product['customFields'] ?? null) ? $product['customFields'] : [] as $name => $value) {
            if (!is_string($name) || preg_match('/^[a-z0-9_]+$/', $name) !== 1 || !is_scalar($value)) {
                continue;
            }

            if ($value === self::DATASHEET_TOKEN) {
                $value = $datasheetMediaId;
            } elseif (is_string($value) && DemoSetData::mediaTokenPath($value) !== null) {
                $value = $this->mediaTokenIds[DemoSetData::mediaTokenPath($value)];
            }

            if ($value !== null) {
                $customFields[$name] = $value;
            }
        }

        return $customFields;
    }

    private function buildManufacturerReference(array $product, array $manufacturerIds): array
    {
        $reference = $this->hasManufacturer ? ['manufacturerId' => DemoManufacturerService::id()] : [];

        if (isset($product['manufacturer']['technicalName'], $manufacturerIds[$product['manufacturer']['technicalName']])) {
            $reference['manufacturerId'] = $manufacturerIds[$product['manufacturer']['technicalName']];
        }

        if (isset($product['manufacturerNumber'])) {
            $reference['manufacturerNumber'] = $product['manufacturerNumber'];
        }

        return $reference;
    }

    /**
     * Uploads the files that custom field values name as "{media:<path>}". Only a file the import
     * downloaded counts, a path that is not inside the work folder is ignored.
     *
     * @param list<array<string, mixed>> $products
     * @return array<string, string> media id by path
     */
    private function resolveMediaTokens(array $products, string $setName, Context $context): array
    {
        $ids = [];

        foreach ($products as $product) {
            foreach (is_array($product['customFields'] ?? null) ? $product['customFields'] : [] as $value) {
                $path = is_string($value) ? DemoSetData::mediaTokenPath($value) : null;

                if ($path === null || isset($ids[$path])) {
                    continue;
                }

                $relative = DemoIds::relativePath($path);

                $ids[$path] = $this->mediaImportService->importFile(
                    $path,
                    DemoIds::fileMediaSeed($setName, $path),
                    $setName,
                    // file names must be unique per media folder, all sets share the product folder
                    $setName . '_file_' . DemoIds::slug(pathinfo($relative, PATHINFO_DIRNAME) . '_' . pathinfo($relative, PATHINFO_FILENAME)),
                    null,
                    'product',
                    $context
                );
            }
        }

        return $ids;
    }

    private function resolveDatasheetMediaId(string $setName, ?string $filePath, Context $context): ?string
    {
        if ($filePath === null) {
            return null;
        }

        return $this->mediaImportService->importFile(
            $filePath,
            DemoIds::datasheetSeed($setName),
            $setName,
            // file names must be unique per media folder, all sets share the product folder
            'Produktdatenblatt-' . $setName,
            'application/pdf',
            'product',
            $context
        );
    }

    /**
     * A fresh shop has no units at all, so they're created here. Global, not per set.
     *
     * @return array<string, string> unit code => unitId
     */
    private function resolveUnitIds(array $products, array $langIds, Context $context): array
    {
        $units = [];
        foreach ($products as $product) {
            if (isset($product['unit']['code'])) {
                $units[$product['unit']['code']] = $product['unit'];
            }
        }

        if (empty($units)) {
            return [];
        }

        $payload = [];
        $ids     = [];

        foreach ($units as $code => $unit) {
            $unitId = $this->generateId('demo_unit_' . $code);
            $ids[$code] = $unitId;

            $translations = [];
            if (isset($langIds['de-DE'])) {
                $translations[] = ['languageId' => $langIds['de-DE'], 'shortCode' => $code, 'name' => $unit['nameDe']];
            }
            if (isset($langIds['en-GB'])) {
                $translations[] = ['languageId' => $langIds['en-GB'], 'shortCode' => $code, 'name' => $unit['nameEn']];
            }

            $payload[] = [
                'id'           => $unitId,
                'shortCode'    => $code,
                'name'         => $unit['nameDe'],
                'translations' => $translations,
            ];
        }

        // units that exist are left as they are
        $existing = array_flip($this->unitRepository->searchIds(new Criteria(array_column($payload, 'id')), $context)->getIds());
        $missing = array_values(array_filter($payload, static fn(array $unit) => !isset($existing[$unit['id']])));

        if ($missing !== []) {
            $this->unitRepository->upsert($missing, $context);
        }

        return $ids;
    }

    private function resolveManufacturers(array $products, string $setName, array $langIds, Context $context): array
    {
        return [];
    }

    /**
     * Writes new groups whole and, for groups that exist, only their missing options.
     *
     * @param list<array<string, mixed>> $groups
     */
    private function addMissingPropertyGroups(array $groups, Context $context): void
    {
        if ($groups === []) {
            return;
        }

        $criteria = new Criteria(array_column($groups, 'id'));
        $criteria->addAssociation('options');
        $existingGroups = $this->propertyGroupRepository->search($criteria, $context);
        $missing = [];

        foreach ($groups as $group) {
            $existing = $existingGroups->get($group['id']);

            if ($existing === null) {
                $missing[] = $group;

                continue;
            }

            $knownOptions = array_flip($existing->getOptions()?->getIds() ?? []);
            $newOptions = array_values(array_filter($group['options'] ?? [], static fn(array $option) => !isset($knownOptions[$option['id']])));

            if ($newOptions !== []) {
                $missing[] = ['id' => $group['id'], 'options' => $newOptions];
            }
        }

        if ($missing !== []) {
            $this->propertyGroupRepository->upsert($missing, $context);
        }
    }

    /**
     * Filterable properties, deduplicated across the set by slug. 'filterable' is AND-combined
     * across products sharing a group.
     *
     * @return array<string, string> "<groupSlug>|<optionSlug>" => optionId
     */
    private function resolveProperties(array $products, string $setName, array $langIds, Context $context): array
    {
        $groups = [];

        foreach ($products as $product) {
            foreach ($product['properties'] ?? [] as $property) {
                $groupSlug = $this->slug($property['group']['de-DE']);
                $optionSlug = $this->slug($property['option']['de-DE']);

                $groups[$groupSlug]['definition'] = $property['group'];
                $groups[$groupSlug]['options'][$optionSlug] = $property['option'];
                $groups[$groupSlug]['filterable'] = ($groups[$groupSlug]['filterable'] ?? true) && ($property['filterable'] ?? true);
            }
        }

        if (empty($groups)) {
            return [];
        }

        $payload = [];
        $optionIds = [];

        foreach ($groups as $groupSlug => $group) {
            $groupId = $this->generateId('demo_' . $setName . '_prop_' . $groupSlug);

            $options = [];
            foreach ($group['options'] as $optionSlug => $optionName) {
                $optionId = $this->generateId('demo_' . $setName . '_prop_' . $groupSlug . '_' . $optionSlug);
                $optionIds[$groupSlug . '|' . $optionSlug] = $optionId;

                $options[] = array_merge(
                    ['id' => $optionId],
                    $this->translatableFields(['name' => $optionName['de-DE']], $this->wrapPerLocale('name', $optionName), $langIds)
                );
            }

            $payload[] = array_merge(
                [
                    'id'          => $groupId,
                    'displayType' => 'text',
                    'sortingType' => 'alphanumeric',
                    'filterable'  => $group['filterable'],
                    'options'     => $options,
                ],
                $this->translatableFields(['name' => $group['definition']['de-DE']], $this->wrapPerLocale('name', $group['definition']), $langIds)
            );
        }

        $this->addMissingPropertyGroups($payload, $context);

        return $optionIds;
    }

    /**
     * @param array<string, string> $perLocale locale => value
     * @return array<string, array<string, string>>
     */
    private function wrapPerLocale(string $field, array $perLocale): array
    {
        $translations = [];

        foreach ($perLocale as $locale => $value) {
            $translations[$locale] = [$field => $value];
        }

        return $translations;
    }

    /**
     * @return array{properties?: list<array{id: string}>}
     */
    private function buildPropertiesPayload(array $product, array $propertyOptionIds): array
    {
        if (empty($product['properties'])) {
            return [];
        }

        $properties = [];

        foreach ($product['properties'] as $property) {
            $groupSlug = $this->slug($property['group']['de-DE']);
            $optionSlug = $this->slug($property['option']['de-DE']);
            $key = $groupSlug . '|' . $optionSlug;

            if (isset($propertyOptionIds[$key])) {
                $properties[] = ['id' => $propertyOptionIds[$key]];
            }
        }

        return empty($properties) ? [] : ['properties' => $properties];
    }

    private function slug(string $value): string
    {
        return DemoIds::slug($value);
    }

    private function buildTranslationsPayload(array $translationsDef, array $langIds): array
    {
        $translations = [];

        foreach ($translationsDef as $locale => $fields) {
            if (!isset($langIds[$locale])) {
                continue;
            }

            $entry = ['languageId' => $langIds[$locale]];

            foreach (['name', 'description', 'position', 'customSearchKeywords'] as $field) {
                if (isset($fields[$field])) {
                    $entry[$field] = $fields[$field];
                }
            }

            $translations[] = $entry;
        }

        return empty($translations) ? [] : ['translations' => $translations];
    }

    private function translatableFields(array $fallbackFields, array $translationsDef, array $langIds): array
    {
        $translationsPayload = $this->buildTranslationsPayload($translationsDef, $langIds);

        if (empty($translationsPayload)) {
            return $fallbackFields;
        }

        $systemLocale = array_search(Defaults::LANGUAGE_SYSTEM, $langIds, true);
        $systemFields = $translationsDef[$systemLocale] ?? [];

        foreach ($fallbackFields as $field => $value) {
            if (isset($systemFields[$field])) {
                $fallbackFields[$field] = $systemFields[$field];
            }
        }

        return array_merge($fallbackFields, $translationsPayload);
    }

    private function buildPriceEntry(float $grossPrice, float $taxRate, ?float $listGrossPrice = null): array
    {
        $netPrice = round($grossPrice / (1 + $taxRate / 100), 2);

        $entry = [
            'currencyId' => Defaults::CURRENCY,
            'gross'      => $grossPrice,
            'net'        => $netPrice,
            'linked'     => true,
        ];

        if ($listGrossPrice !== null) {
            $listNetPrice = round($listGrossPrice / (1 + $taxRate / 100), 2);
            $entry['listPrice'] = [
                'gross'  => $listGrossPrice,
                'net'    => $listNetPrice,
                'linked' => true,
            ];
        }

        return $entry;
    }

    private function buildGalleryMediaPayload(?array $mediaDef, string $idSeedPrefix, string $setName, Context $context): array
    {
        if (empty($mediaDef['gallery'])) {
            return [];
        }

        $coverFile    = $mediaDef['cover'] ?? $mediaDef['gallery'][0];
        $mediaEntries = [];
        $coverId      = null;

        foreach (array_values($mediaDef['gallery']) as $position => $filePath) {
            $mediaId = $this->mediaImportService->importFile(
                $filePath,
                DemoIds::fileMediaSeed($setName, $filePath),
                $setName,
                basename($filePath, '.' . pathinfo($filePath, PATHINFO_EXTENSION)),
                null,
                'product',
                $context
            );

            $productMediaId = $this->generateId($idSeedPrefix . '_product_media_' . $position);

            $mediaEntries[] = [
                'id'       => $productMediaId,
                'mediaId'  => $mediaId,
                'position' => $position,
            ];

            if ($filePath === $coverFile) {
                $coverId = $productMediaId;
            }
        }

        if (empty($mediaEntries)) {
            return [];
        }

        return [
            'media'   => $mediaEntries,
            'coverId' => $coverId ?? $mediaEntries[0]['id'],
        ];
    }

    private function buildVariantMediaPayload(array|string|null $mediaDef, string $idSeedPrefix, string $setName, Context $context): array
    {
        if (is_array($mediaDef)) {
            return $this->buildGalleryMediaPayload($mediaDef, $idSeedPrefix, $setName, $context);
        }

        return $this->buildSingleMediaPayload($mediaDef, $idSeedPrefix, $setName, $context);
    }

    private function buildSingleMediaPayload(?string $filePath, string $idSeedPrefix, string $setName, Context $context): array
    {
        if ($filePath === null) {
            return [];
        }

        $mediaId = $this->mediaImportService->importFile(
            $filePath,
            DemoIds::fileMediaSeed($setName, $filePath),
            $setName,
            basename($filePath, '.' . pathinfo($filePath, PATHINFO_EXTENSION)),
            null,
            'product',
            $context
        );

        $productMediaId = $this->generateId($idSeedPrefix . '_product_media');

        return [
            'media'   => [[
                'id'       => $productMediaId,
                'mediaId'  => $mediaId,
                'position' => 0,
            ]],
            'coverId' => $productMediaId,
        ];
    }

    private function findTax(float $rate, Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('taxRate', $rate));
        $criteria->setLimit(1);

        $result = $this->taxRepository->search($criteria, $context);

        if ($result->getTotal() === 0) {
            $result = $this->taxRepository->search(new Criteria(), $context);
        }

        if ($result->getTotal() === 0) {
            throw new \RuntimeException('No tax rate found in Shopware.');
        }

        $tax = $result->first();

        return ['id' => $tax->getId(), 'rate' => (float) $tax->getTaxRate()];
    }

    private function findLanguageIds(Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addAssociation('locale');

        $result = $this->languageRepository->search($criteria, $context);

        $ids = [];
        foreach ($result as $language) {
            if ($language->getLocale() !== null) {
                $ids[$language->getLocale()->getCode()] = $language->getId();
            }
        }

        return $ids;
    }

    /**
     * @return array<int, string> whatever delivery times are configured in this shop
     */
    private function findDeliveryTimeIds(Context $context): array
    {
        // stable order keeps resolveDeliveryTimeId() idempotent
        $criteria = new Criteria();
        // skip "Instant download" (0-0), the demo products are physical
        $criteria->addFilter(new RangeFilter('max', [RangeFilter::GT => 0]));
        $criteria->addSorting(new FieldSorting('id'));

        return $this->deliveryTimeRepository->searchIds($criteria, $context)->getIds();
    }

    private function resolveDeliveryTimeId(string $technicalName, array $deliveryTimeIds): ?string
    {
        if (empty($deliveryTimeIds)) {
            return null;
        }

        return $deliveryTimeIds[crc32($technicalName) % count($deliveryTimeIds)];
    }

    private function findDefaultSalesChannelId(Context $context): string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT));
        $criteria->setLimit(1);

        $result = $this->salesChannelRepository->search($criteria, $context);

        if ($result->getTotal() === 0) {
            $result = $this->salesChannelRepository->search(new Criteria(), $context);
        }

        if ($result->getTotal() === 0) {
            throw new \RuntimeException('No sales channel found in Shopware.');
        }

        return $result->first()->getId();
    }

    private function generateId(string $technicalName): string
    {
        return DemoIds::generate($technicalName);
    }

    private function productCategoryPaths(array $product): array
    {
        if (isset($product['categoryPaths'])) {
            return $product['categoryPaths'];
        }

        return isset($product['categoryPath']) ? [$product['categoryPath']] : [];
    }

    private function resolveCategoryIds(array $product, string $setName): array
    {
        $ids = [];

        foreach ($this->productCategoryPaths($product) as $path) {
            for ($depth = 1; $depth <= count($path); $depth++) {
                $technicalName = 'demo_' . $setName . '_' . implode('_', array_slice($path, 0, $depth));
                $id = $this->generateId($technicalName);

                if (isset($this->existingCategoryIds[$id])) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * The category import can be skipped, then the products simply don't get categories.
     *
     * @return array<string, true>
     */
    private function findExistingCategoryIds(array $products, string $setName, Context $context): array
    {
        $candidates = [];

        foreach ($products as $product) {
            foreach ($this->productCategoryPaths($product) as $path) {
                for ($depth = 1; $depth <= count($path); $depth++) {
                    $candidates[] = $this->generateId('demo_' . $setName . '_' . implode('_', array_slice($path, 0, $depth)));
                }
            }
        }

        if ($candidates === []) {
            return [];
        }

        return array_fill_keys($this->categoryRepository->searchIds(new Criteria(array_values(array_unique($candidates))), $context)->getIds(), true);
    }
}