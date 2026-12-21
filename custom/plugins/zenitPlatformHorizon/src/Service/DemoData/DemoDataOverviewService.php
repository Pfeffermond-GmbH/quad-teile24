<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * For every demo set: what it consists of and which of that currently exists in the shop.
 */
class DemoDataOverviewService
{
    public function __construct(
        private readonly DemoSetProvider $provider,
        private readonly DemoIdCollector $collector,
        private readonly EntityRepository $productRepository,
        private readonly EntityRepository $categoryRepository,
        private readonly EntityRepository $cmsPageRepository,
        private readonly EntityRepository $manufacturerRepository,
        private readonly EntityRepository $propertyGroupRepository,
        private readonly EntityRepository $mediaRepository,
    ) {}

    /**
     * @return array{sets: list<array<string, mixed>>, footer: array{present: int, expected: int}, service: array{present: int, expected: int}}
     */
    public function getOverview(Context $context, string $version = ''): array
    {
        $sets = [];
        $listing = $this->provider->list($version);

        foreach ($this->provider->getAll($version) as $data) {
            $ids = $this->collector->collect($data);

            $categories = $this->existingIds($this->categoryRepository, $ids['categories'], $context);
            $products = $this->existingIds($this->productRepository, $ids['products'], $context);
            $cmsPages = $this->existingIds($this->cmsPageRepository, $ids['cmsPages'], $context);
            $manufacturers = $this->existingIds($this->manufacturerRepository, $ids['manufacturers'], $context);
            $propertyGroups = $this->existingIds($this->propertyGroupRepository, $ids['propertyGroups'], $context);
            $rolePresent = $this->existingIds($this->cmsPageRepository, array_merge([], ...array_values($ids['cmsPageRoles'])), $context);
            $mediaCount = count($this->existingIds($this->mediaRepository, $ids['media'], $context));

            $expected = count($ids['categories']) + count($ids['products']) + count($ids['cmsPages'])
                + count($ids['manufacturers']) + count($ids['propertyGroups']);
            $present = count($categories) + count($products) + count($cmsPages) + count($manufacturers) + count($propertyGroups);

            $sets[] = [
                'name' => $data->technicalName,
                'label' => $data->displayName,
                'previewUrl' => $listing[$data->technicalName]['previewUrl'] ?? null,
                'thumbUrl' => $listing[$data->technicalName]['thumbUrl'] ?? null,
                'isDefault' => (bool) ($listing[$data->technicalName]['default'] ?? false),
                'isNew' => (bool) ($listing[$data->technicalName]['new'] ?? false),
                'badges' => $this->badges($listing[$data->technicalName]['badges'] ?? []),
                'status' => $present === 0 ? 'none' : ($present >= $expected ? 'complete' : 'partial'),
                'counts' => [
                    'categories' => ['present' => count($categories), 'expected' => count($ids['categories'])],
                    'products' => ['present' => count($products), 'expected' => count($ids['products'])],
                    'cmsPages' => ['present' => count($cmsPages), 'expected' => count($ids['cmsPages'])],
                    'pageRoles' => array_map(
                        static fn(array $pageIds) => [
                            'present' => count(array_intersect($pageIds, $rolePresent)),
                            'expected' => count($pageIds),
                        ],
                        $ids['cmsPageRoles']
                    ),
                    'manufacturers' => ['present' => count($manufacturers), 'expected' => count($ids['manufacturers'])],
                    'propertyGroups' => ['present' => count($propertyGroups), 'expected' => count($ids['propertyGroups'])],
                    'media' => ['present' => $mediaCount, 'expected' => count($ids['media'])],
                ],
            ];
        }

        $global = $this->collector->collectGlobal($this->provider->globalData());

        return [
            'sets' => $sets,
            'footer' => $this->footerCounts($global['footer'], $context),
            'service' => $this->footerCounts($global['service'], $context),
            'manufacturer' => [
                'present' => count($this->existingIds($this->manufacturerRepository, [$global['manufacturer']['id']], $context)),
                'expected' => 1,
            ],
        ];
    }

    /**
     * @param array{categories: list<string>, pages: list<string>, media: list<string>} $ids
     * @return array{present: int, expected: int}
     */
    private function footerCounts(array $ids, Context $context): array
    {
        return [
            'present' => count($this->existingIds($this->categoryRepository, $ids['categories'], $context)),
            'expected' => count($ids['categories']),
        ];
    }

    /**
     * @param list<string> $ids
     * @return list<string>
     */
    private function existingIds(EntityRepository $repository, array $ids, Context $context): array
    {
        return $ids === [] ? [] : array_values($repository->searchIds(new Criteria($ids), $context)->getIds());
    }

    /**
     * Further badges the API puts on a set: a German and an English label and a #rrggbb colour.
     * Checked again here, the list comes from API.
     *
     * @return list<array{label: array{de: string, en: string}, color: string}>
     */
    private function badges(mixed $badges): array
    {
        $result = [];

        foreach (\is_array($badges) ? $badges : [] as $badge) {
            $de = trim((string) ($badge['label']['de'] ?? ''));
            $en = trim((string) ($badge['label']['en'] ?? ''));
            $color = (string) ($badge['color'] ?? '');

            if ($de === '' || $en === '' || !preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                continue;
            }

            $result[] = ['label' => ['de' => $de, 'en' => $en], 'color' => strtolower($color)];
        }

        return \array_slice($result, 0, 3);
    }
}