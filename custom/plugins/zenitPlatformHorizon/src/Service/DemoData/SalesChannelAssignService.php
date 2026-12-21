<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

// assignes the entrypoints
class SalesChannelAssignService
{
    public function __construct(
        private readonly EntityRepository $salesChannelRepository,
        private readonly EntityRepository $categoryRepository,
    ) {}

    /**
     * @return list<array{id: string, name: string}>
     */
    public function storefrontChannels(Context $context): array
    {
        $criteria = (new Criteria())->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT));
        $salesChannels = $this->salesChannelRepository->search($criteria, $context);
        $channels = [];

        foreach ($salesChannels as $channel) {
            $channels[] = ['id' => $channel->getId(), 'name' => (string) ($channel->getTranslation('name') ?? $channel->getName())];
        }

        return $channels;
    }

    /**
     * @param array<string, mixed> $targets which of navigation, footer and service to assign
     * @return list<string> what was assigned
     */
    public function assign(string $salesChannelId, DemoSetData $set, GlobalDemoData $global, array $targets, Context $context): array
    {
        if (!in_array($salesChannelId, array_column($this->storefrontChannels($context), 'id'), true)) {
            throw new \InvalidArgumentException('Unknown sales channel.');
        }

        $categoryIds = [
            'navigation' => ['navigationCategoryId', $set->rootCategoryId()],
            'footer' => ['footerCategoryId', $global->footerRootId()],
            'service' => ['serviceCategoryId', $global->serviceRootId()],
        ];

        $requested = array_filter(
            $categoryIds,
            static fn(array $entry, string $target): bool => filter_var($targets[$target] ?? false, FILTER_VALIDATE_BOOLEAN) && $entry[1] !== null,
            ARRAY_FILTER_USE_BOTH
        );

        if ($requested === []) {
            return [];
        }

        // only a category that exists can be assigned
        $existing = array_flip($this->categoryRepository->searchIds(new Criteria(array_column($requested, 1)), $context)->getIds());

        $payload = ['id' => $salesChannelId];
        $assigned = [];

        foreach ($requested as $target => [$field, $categoryId]) {
            if (isset($existing[$categoryId])) {
                $payload[$field] = $categoryId;
                $assigned[] = $target;
            }
        }

        if ($assigned !== []) {
            $this->salesChannelRepository->update([$payload], $context);
        }

        return $assigned;
    }
}