<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Helper;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Theme\ThemeConfigValueAccessor;
use Symfony\Component\HttpFoundation\RequestStack;

class ZenThemeEnvironmentHelperService {
    /**
     * @var string
     */
    private $zenThemeBaseNamePrefix = 'zenitPlatform';
    private $zenThemeBaseName = 'Horizon';
    private array $cache = [];

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly EntityRepository $themeRepository,
        private readonly ThemeConfigValueAccessor $themeConfigAccessor
    ) {}

    public function isThemeAssigned(): bool
    {
        $targetName = $this->zenThemeBaseNamePrefix . $this->zenThemeBaseName;

        return in_array($targetName, $this->getAssignedThemeAncestorNames(), true);
    }

    public function isAnyThemeAssigned(): bool
    {
        foreach ($this->getAssignedThemeAncestorNames() as $technicalName) {
            if (str_contains($technicalName, $this->zenThemeBaseNamePrefix)) {
                return true;
            }
        }

        return false;
    }

    private function getAssignedThemeAncestorNames(): array
    {
        $request = $this->requestStack->getCurrentRequest();
        $salesChannelId = $request?->attributes->get(PlatformRequest::ATTRIBUTE_SALES_CHANNEL_ID);

        if (!\is_string($salesChannelId)) {
            return [];
        }

        $cacheKey = 'ancestorNames_' . $salesChannelId;

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);

        if (!$context instanceof Context) {
            return [];
        }

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('salesChannels.id', $salesChannelId));
        $criteria->setLimit(1);

        $theme = $this->themeRepository->search($criteria, $context)->getEntities()->first();

        $names = [];
        $visited = [];

        while ($theme !== null && !isset($visited[$theme->getId()])) {
            $visited[$theme->getId()] = true;

            if ($theme->getTechnicalName() !== null) {
                $names[] = $theme->getTechnicalName();
            }

            $parentId = $theme->getParentThemeId();
            $theme = $parentId !== null
                ? $this->themeRepository->search(new Criteria([$parentId]), $context)->getEntities()->first()
                : null;
        }

        return $this->cache[$cacheKey] = $names;
    }

    public function getThemeId(SalesChannelContext $context): ?string
    {
        $cacheKey = 'zenitPlatformHorizonId_' . $context->getSalesChannelId();

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('salesChannels.id', $context->getSalesChannelId()));
        $criteria->setLimit(1);

        $theme = $this->themeRepository->search($criteria, $context->getContext())->first();
        $themeId = $theme?->getId();

        return $this->cache[$cacheKey] = $themeId;
    }

    public function getThemeConfigValue(String $themeConfigKey, SalesChannelContext $salesChannelContext, ?String $themeId = null): string|bool|array|float|int|null
    {
        $themeId = $themeId ?? $this->getThemeId($salesChannelContext);

        return $this->themeConfigAccessor->get($themeConfigKey, $salesChannelContext, $themeId);
    }
}