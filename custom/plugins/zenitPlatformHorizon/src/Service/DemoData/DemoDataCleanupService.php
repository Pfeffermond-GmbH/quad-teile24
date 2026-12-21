<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Doctrine\DBAL\Exception as DbalException;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\RestrictDeleteViolationException;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Removes demo data by id. Nothing is removed when the theme is uninstalled,
 * demo data only gets removed when someone asks for it in the Administration.
 */
class DemoDataCleanupService
{
    private const CHUNK_SIZE = 50;

    public function __construct(
        private readonly EntityRepository $productRepository,
        private readonly EntityRepository $categoryRepository,
        private readonly EntityRepository $cmsPageRepository,
        private readonly EntityRepository $manufacturerRepository,
        private readonly EntityRepository $propertyGroupRepository,
        private readonly EntityRepository $unitRepository,
        private readonly EntityRepository $mediaRepository,
        private readonly EntityRepository $mediaFolderRepository,
        private readonly EntityRepository $mediaFolderConfigurationRepository,
        private readonly Connection $connection,
        private readonly DemoIdCollector $collector,
    ) {}

    public function remove(DemoSetData $demoSet, Context $context, array $areas = []): array
    {
        @set_time_limit(0);

        $ids = $this->collector->collect($demoSet);
        $wants = static fn(string $area) => $areas === [] || in_array($area, $areas, true);
        $skipped = [];
        $result = [];
        $mediaIds = [];

        if ($wants('products')) {
            $result['products'] = $this->deleteExisting(
                $this->productRepository,
                array_merge($ids['productVariants'], $ids['products']),
                $context,
                [$ids['productVariants'], $ids['products']],
                'products',
                $skipped,
                $demoSet->displayName
            );
            $result['manufacturers'] = $this->deleteExisting($this->manufacturerRepository, $this->withoutUsedManufacturers($ids['manufacturers'], $skipped, $demoSet->displayName), $context, null, 'manufacturers', $skipped, $demoSet->displayName);
            $result['propertyGroups'] = $this->deleteExisting($this->propertyGroupRepository, $ids['propertyGroups'], $context, null, 'propertyGroups', $skipped, $demoSet->displayName);
            $result['units'] = $this->deleteUnusedUnits($ids['units'], $context);
            $mediaIds = array_merge($mediaIds, $ids['mediaByArea']['products'] ?? []);
        }

        if ($wants('categories')) {
            $usage = $this->salesChannelCategoryUsage();
            $protected = array_values(array_intersect($ids['categories'], array_keys($usage)));

            if ($protected !== []) {
                $names = $this->entityNames('category', $protected);
                $items = array_map(static fn(string $id) => [
                    'reason' => 'salesChannelEntry',
                    'name' => $names[$id] ?? $id,
                    'by' => $usage[$id],
                ], $protected);

                $this->note($skipped, $demoSet->displayName, 'categories', $items);
            }

            $result['categories'] = $this->deleteExisting(
                $this->categoryRepository,
                array_values(array_diff($ids['categories'], $protected)),
                $context,
                null,
                'categories',
                $skipped,
                $demoSet->displayName
            );
            $mediaIds = array_merge($mediaIds, $ids['mediaByArea']['categories'] ?? []);
        }

        $pageIds = [];

        foreach ($ids['cmsPageRoles'] as $role => $rolePageIds) {
            if ($wants($role)) {
                $pageIds = array_merge($pageIds, $rolePageIds);
            }
        }

        // a page used as a sales channel's home page, by a landing page, or by something outside
        // this set is kept rather than silently broken
        $pageUsage = $this->cmsPageUsage($pageIds, $ids['categories'], $ids['products']);
        $protectedPageIds = array_keys($pageUsage);

        if ($protectedPageIds !== []) {
            $names = $this->entityNames('cms_page', $protectedPageIds);
            $items = [];

            foreach ($pageUsage as $pageId => $uses) {
                foreach ($uses as $use) {
                    $items[] = ['reason' => $use['reason'], 'name' => $names[$pageId] ?? $pageId, 'by' => [$use['by']]];
                }
            }

            $this->note($skipped, $demoSet->displayName, 'cmsPages', $items);
        }

        // a kept page's own media must not disappear from under it
        foreach ($ids['cmsPageRoles'] as $role => $rolePageIds) {
            if ($wants($role) && array_intersect($rolePageIds, $protectedPageIds) === []) {
                $mediaIds = array_merge($mediaIds, $ids['mediaByArea'][$role] ?? []);
            }
        }

        $pageIds = array_values(array_diff($pageIds, $protectedPageIds));

        $this->unlockCmsPages($pageIds);
        $result['cmsPages'] = $this->deleteExisting($this->cmsPageRepository, $pageIds, $context, null, 'cmsPages', $skipped, $demoSet->displayName);

        $result['media'] = $this->deleteExisting($this->mediaRepository, array_values(array_unique($mediaIds)), $context);

        $this->removeEmptyMediaFolders($context);

        $result['skipped'] = $skipped;

        return $result;
    }

    /**
     * Removes what belongs to no set: the footer, the service area and the demo manufacturer. Only
     * the named areas go. What is still in use stays and is reported, like with a set.
     *
     * @param list<string> $areas any of 'footer', 'service' and 'manufacturer'
     * @return array<string, mixed> counts per area, plus 'skipped' like remove()
     */
    public function removeGlobal(GlobalDemoData $global, Context $context, array $areas): array
    {
        @set_time_limit(0);

        $ids = $this->collector->collectGlobal($global);
        $skipped = [];
        $result = [];
        $mediaIds = [];

        foreach ([DemoSetData::AREA_FOOTER, DemoSetData::AREA_SERVICE] as $area) {
            if (in_array($area, $areas, true)) {
                $mediaIds = array_merge($mediaIds, $this->removeFooter($ids[$area], $area, $context, $result, $skipped));
            }
        }

        if (in_array('manufacturer', $areas, true)) {
            $manufacturerId = $ids['manufacturer']['id'];
            $result['manufacturer'] = $this->deleteExisting($this->manufacturerRepository, $this->withoutUsedManufacturers([$manufacturerId], $skipped), $context, null, 'manufacturers', $skipped);

            // the logo stays while products still use the manufacturer
            if ($this->manufacturerRepository->searchIds(new Criteria([$manufacturerId]), $context)->getIds() === []) {
                $mediaIds[] = $ids['manufacturer']['media'];
            }
        }

        $result['media'] = $this->deleteExisting($this->mediaRepository, array_values(array_unique($mediaIds)), $context);

        $this->removeEmptyMediaFolders($context);

        $result['skipped'] = $skipped;

        return $result;
    }

    /**
     * What keeps a page from being removed: a sales channel using it as home page, a landing page,
     * or a category or product outside the given own ones still pointing at it - Shopware refuses to
     * delete the first two, the third would silently lose its layout.
     *
     * @param list<string> $pageIds
     * @param list<string> $ownCategoryIds this set's own category ids (or the footer's)
     * @param list<string> $ownProductIds
     * @return array<string, list<array{reason: string, by: string}>> by page id, only pages in use
     */
    private function cmsPageUsage(array $pageIds, array $ownCategoryIds, array $ownProductIds): array
    {
        if ($pageIds === []) {
            return [];
        }

        $ids = array_map(Uuid::fromHexToBytes(...), $pageIds);
        $binary = ['ids' => ArrayParameterType::BINARY];
        $usage = [];

        // SQL: only ids are needed, the DAL would hydrate whole entities and take one search per table
        $homes = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`home_cms_page_id`)) AS page_id, LOWER(HEX(`id`)) AS id FROM `sales_channel` WHERE `home_cms_page_id` IN (:ids)',
            ['ids' => $ids],
            $binary
        );
        $names = $this->entityNames('sales_channel', array_column($homes, 'id'));

        foreach ($homes as $row) {
            $usage[$row['page_id']][] = ['reason' => 'salesChannelHome', 'by' => $names[$row['id']] ?? $row['id']];
        }

        $landingPages = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`cms_page_id`)) AS page_id, LOWER(HEX(`id`)) AS id FROM `landing_page` WHERE `cms_page_id` IN (:ids)',
            ['ids' => $ids],
            $binary
        );
        $names = $this->entityNames('landing_page', array_column($landingPages, 'id'));

        foreach ($landingPages as $row) {
            $usage[$row['page_id']][] = ['reason' => 'landingPage', 'by' => $names[$row['id']] ?? $row['id']];
        }

        $own = array_fill_keys(array_merge($ownCategoryIds, $ownProductIds), true);

        $rows = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`id`)) AS id, LOWER(HEX(`cms_page_id`)) AS page_id, \'category\' AS kind FROM `category` WHERE `cms_page_id` IN (:ids)
             UNION ALL
             SELECT LOWER(HEX(`id`)) AS id, LOWER(HEX(`cms_page_id`)) AS page_id, \'product\' AS kind FROM `product` WHERE `cms_page_id` IN (:ids) AND `parent_id` IS NULL',
            ['ids' => $ids],
            $binary
        );

        $external = array_values(array_filter($rows, static fn(array $row) => !isset($own[$row['id']])));

        foreach (['category', 'product'] as $kind) {
            $ofKind = array_values(array_filter($external, static fn(array $row) => $row['kind'] === $kind));
            $names = $this->entityNames($kind, array_column($ofKind, 'id'));

            foreach ($ofKind as $row) {
                $usage[$row['page_id']][] = ['reason' => $kind, 'by' => $names[$row['id']] ?? $row['id']];
            }
        }

        return $usage;
    }

    /**
     * Takes the footer and service categories out of the sales channels using them, then removes
     * them with their layouts. Keeps a page still assigned outside the footer.
     *
     * @param array{categories: list<string>, pages: list<string>, media: list<string>} $footer
     * @param array<string, mixed> $result
     * @param list<string> $skipped
     * @return list<string> the media to remove
     */
    private function removeFooter(array $footer, string $area, Context $context, array &$result, array &$skipped): array
    {
        // the footer and service tree stays as a whole while a sales channel uses one of its categories
        $channelUsage = $this->salesChannelCategoryUsage();
        $assigned = array_values(array_intersect($footer['categories'], array_keys($channelUsage)));

        if ($assigned !== []) {
            $names = $this->entityNames('category', $assigned);

            $this->note($skipped, '', $area . 'Categories', array_map(static fn(string $id) => [
                'reason' => 'salesChannelEntry',
                'name' => $names[$id] ?? $id,
                'by' => $channelUsage[$id],
            ], $assigned));

            $result[$area . 'Categories'] = 0;
            $result[$area . 'Pages'] = 0;

            return [];
        }

        $usage = $this->cmsPageUsage($footer['pages'], $footer['categories'], []);

        $protectedPageIds = array_keys($usage);

        if ($protectedPageIds !== []) {
            $names = $this->entityNames('cms_page', $protectedPageIds);
            $items = [];

            foreach ($usage as $pageId => $uses) {
                foreach ($uses as $use) {
                    $items[] = ['reason' => $use['reason'], 'name' => $names[$pageId] ?? $pageId, 'by' => $use['by'] === '' ? [] : [$use['by']]];
                }
            }

            $this->note($skipped, '', $area . 'Pages', $items);
        }

        $pageIds = array_values(array_diff($footer['pages'], $protectedPageIds));

        $this->unlockCmsPages($pageIds);

        $result[$area . 'Categories'] = $this->deleteExisting($this->categoryRepository, $footer['categories'], $context, null, $area . 'Categories', $skipped);
        $result[$area . 'Pages'] = $this->deleteExisting($this->cmsPageRepository, $pageIds, $context, null, $area . 'Pages', $skipped);

        // a kept page's media must stay too - left for the next removal attempt instead
        return $protectedPageIds === [] ? $footer['media'] : [];
    }

    /**
     * Deletes what is deletable and reports the rest, so one row still in use doesn't fail the
     * whole request.
     *
     * @param list<string> $ids
     * @param list<list<string>>|null $batches deleted in this order, so variants go before their parents
     * @param list<array<string, mixed>> $skipped appended to when something could not be removed
     */
    private function deleteExisting(EntityRepository $repository, array $ids, Context $context, ?array $batches = null, ?string $area = null, array &$skipped = [], string $set = ''): int
    {
        $count = 0;
        $blocked = [];
        $batches ??= [$ids];
        $all = array_merge(...$batches);

        // a search with an empty id list throws
        if ($all === []) {
            return 0;
        }

        $existing = array_flip($repository->searchIds(new Criteria($all), $context)->getIds());

        foreach ($batches as $batch) {
            $present = array_values(array_filter($batch, static fn(string $id) => isset($existing[$id])));

            foreach (array_chunk($present, self::CHUNK_SIZE) as $chunk) {
                $count += $this->deleteChunk($repository, $chunk, $context, $blocked);
            }
        }

        if ($blocked !== [] && $area !== null) {
            $names = $this->entityNames($repository->getDefinition()->getEntityName(), array_keys($blocked));
            $items = [];

            foreach ($blocked as $id => $by) {
                $items[] = ['reason' => 'restricted', 'name' => $names[$id] ?? $id, 'by' => $by];
            }

            $this->note($skipped, $set, $area, $items);
        }

        return $count;
    }

    private function deleteChunk(EntityRepository $repository, array $ids, Context $context, array &$blocked): int
    {
        try {
            $repository->delete(array_map(static fn(string $id) => ['id' => $id], $ids), $context);

            return count($ids);
        } catch (RestrictDeleteViolationException|DbalException $exception) {
            if (count($ids) === 1) {
                $blocked[$ids[0]] = $exception instanceof RestrictDeleteViolationException ? $this->restrictedBy($exception) : [];

                return 0;
            }

            [$first, $second] = array_chunk($ids, (int) ceil(count($ids) / 2));

            return $this->deleteChunk($repository, $first, $context, $blocked) + $this->deleteChunk($repository, $second, $context, $blocked);
        }
    }

    /**
     * @return list<string> the entities a delete was refused for, e.g. product_configurator_setting
     */
    private function restrictedBy(RestrictDeleteViolationException $exception): array
    {
        $entities = [];

        foreach ($exception->getRestrictions() as $violation) {
            foreach (array_keys($violation->getRestrictions()) as $entity) {
                $entities[] = (string) $entity;
            }
        }

        return array_values(array_unique($entities));
    }

    /**
     * @param list<array<string, mixed>> $skipped
     * @param list<array{reason: string, name: string, by: list<string>}> $items
     */
    private function note(array &$skipped, string $set, string $area, array $items): void
    {
        if ($items === []) {
            return;
        }

        $skipped[] = ['set' => $set, 'area' => $area, 'count' => count($items), 'items' => $items];
    }

    /**
     * A readable name for each id, to tell the user what is meant. Falls back to the id.
     *
     * @param list<string> $ids
     * @return array<string, string>
     */
    private function entityNames(string $entity, array $ids): array
    {
        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            return [];
        }

        $queries = [
            'category' => ['category_translation', 'category_id', 'name'],
            'cms_page' => ['cms_page_translation', 'cms_page_id', 'name'],
            'landing_page' => ['landing_page_translation', 'landing_page_id', 'name'],
            'sales_channel' => ['sales_channel_translation', 'sales_channel_id', 'name'],
            'product_manufacturer' => ['product_manufacturer_translation', 'product_manufacturer_id', 'name'],
            'property_group' => ['property_group_translation', 'property_group_id', 'name'],
            'media' => ['media_translation', 'media_id', 'title'],
        ];

        $binary = array_map(Uuid::fromHexToBytes(...), $ids);
        $names = [];

        // SQL: any language's name is fine for a message, the DAL only returns the context language
        if ($entity === 'product') {
            $rows = $this->connection->fetchAllAssociative(
                'SELECT LOWER(HEX(p.`id`)) AS id, COALESCE(MAX(t.`name`), p.`product_number`) AS name
                 FROM `product` p LEFT JOIN `product_translation` t ON t.`product_id` = p.`id` AND t.`product_version_id` = p.`version_id`
                 WHERE p.`id` IN (:ids) GROUP BY p.`id`, p.`product_number`',
                ['ids' => $binary],
                ['ids' => ArrayParameterType::BINARY]
            );
        } elseif (isset($queries[$entity])) {
            [$table, $column, $field] = $queries[$entity];

            $rows = $this->connection->fetchAllAssociative(
                sprintf('SELECT LOWER(HEX(`%1$s`)) AS id, MAX(`%2$s`) AS name FROM `%3$s` WHERE `%1$s` IN (:ids) AND `%2$s` IS NOT NULL GROUP BY `%1$s`', $column, $field, $table),
                ['ids' => $binary],
                ['ids' => ArrayParameterType::BINARY]
            );
        } else {
            return [];
        }

        foreach ($rows as $row) {
            if (is_string($row['name']) && $row['name'] !== '') {
                $names[$row['id']] = $row['name'];
            }
        }

        return $names;
    }

    /**
     * Manufacturers that products still use stay, deleting them would silently take the manufacturer
     * away from those products.
     *
     * @param list<string> $manufacturerIds
     * @param list<array<string, mixed>> $skipped
     * @return list<string> the ids that are free to remove
     */
    private function withoutUsedManufacturers(array $manufacturerIds, array &$skipped, string $set = ''): array
    {
        if ($manufacturerIds === []) {
            return [];
        }

        // SQL: plain existence check over all products, versions and variants included
        $used = $this->connection->fetchFirstColumn(
            'SELECT DISTINCT LOWER(HEX(`product_manufacturer_id`)) FROM `product` WHERE `product_manufacturer_id` IN (:ids)',
            ['ids' => array_map(Uuid::fromHexToBytes(...), $manufacturerIds)],
            ['ids' => ArrayParameterType::BINARY]
        );

        if ($used === []) {
            return $manufacturerIds;
        }

        $names = $this->entityNames('product_manufacturer', $used);

        $this->note($skipped, $set, 'manufacturers', array_map(static fn(string $id) => [
            'reason' => 'manufacturerInUse',
            'name' => $names[$id] ?? $id,
            'by' => [],
        ], $used));

        return array_values(array_diff($manufacturerIds, $used));
    }

    // Units are shared between sets; one that's still in use by another set's product stays.
    private function deleteUnusedUnits(array $unitIds, Context $context): int
    {
        $count = 0;

        foreach ($unitIds as $unitId) {
            // SQL: plain existence check over all products, versions and variants included
            $inUse = $this->connection->fetchOne(
                'SELECT 1 FROM `product` WHERE `unit_id` = :id LIMIT 1',
                ['id' => Uuid::fromHexToBytes($unitId)]
            );

            if ($inUse !== false) {
                continue;
            }

            $count += $this->deleteExisting($this->unitRepository, [$unitId], $context);
        }

        return $count;
    }

    // locked pages can't be deleted through the DAL.
    private function unlockCmsPages(array $pageIds): void
    {
        if ($pageIds === []) {
            return;
        }

        $ids = array_map(Uuid::fromHexToBytes(...), $pageIds);

        // SQL: one statement per table, the DAL would have to search the products and categories first
        foreach (['product', 'category'] as $table) {
            $this->connection->executeStatement(
                'UPDATE `' . $table . '` SET `cms_page_id` = NULL WHERE `cms_page_id` IN (:ids)',
                ['ids' => $ids],
                ['ids' => ArrayParameterType::BINARY]
            );
        }

        $this->connection->executeStatement(
            'UPDATE `cms_page` SET `locked` = 0 WHERE `id` IN (:ids)',
            ['ids' => $ids],
            ['ids' => ArrayParameterType::BINARY]
        );
    }

    /**
     * @return array<string, list<string>> category id => names of the sales channels using it as
     *         navigation, footer or service entry point
     */
    private function salesChannelCategoryUsage(): array
    {
        // SQL: three id columns of every sales channel, the DAL would hydrate each channel with its config
        $rows = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`id`)) AS id, LOWER(HEX(`navigation_category_id`)) AS a, LOWER(HEX(`footer_category_id`)) AS b, LOWER(HEX(`service_category_id`)) AS c FROM `sales_channel`'
        );

        $names = $this->entityNames('sales_channel', array_column($rows, 'id'));
        $usage = [];

        foreach ($rows as $row) {
            foreach (['a', 'b', 'c'] as $column) {
                $categoryId = $row[$column];

                if (is_string($categoryId) && $categoryId !== '') {
                    $usage[$categoryId][] = $names[$row['id']] ?? $row['id'];
                }
            }
        }

        return array_map(static fn(array $list) => array_values(array_unique($list)), $usage);
    }

    // The "Demodata" folder tree is shared by all sets, it goes once the last set's media is gone.
    private function removeEmptyMediaFolders(Context $context): void
    {
        $subFolderIds = array_map(DemoIds::mediaFolderId(...), DemoIds::MEDIA_FOLDER_KEYS);
        $allFolderIds = array_merge($subFolderIds, [DemoIds::mediaFolderRootId()]);

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsAnyFilter('mediaFolderId', $allFolderIds));
        $criteria->setLimit(1);

        if ($this->mediaRepository->searchIds($criteria, $context)->getTotal() > 0) {
            return;
        }

        $existing = $this->mediaFolderRepository->searchIds(new Criteria($allFolderIds), $context)->getIds();

        if ($existing !== []) {
            // sub folders cascade with the root
            $this->mediaFolderRepository->delete([['id' => DemoIds::mediaFolderRootId()]], $context);
        }

        $configIds = array_merge(
            array_map(DemoIds::mediaFolderConfigId(...), DemoIds::MEDIA_FOLDER_KEYS),
            [DemoIds::mediaFolderRootConfigId()]
        );

        $existingConfigs = $this->mediaFolderConfigurationRepository->searchIds(new Criteria($configIds), $context)->getIds();

        if ($existingConfigs !== []) {
            $this->mediaFolderConfigurationRepository->delete(
                array_map(static fn(string $id) => ['id' => $id], array_values($existingConfigs)),
                $context
            );
        }
    }
}