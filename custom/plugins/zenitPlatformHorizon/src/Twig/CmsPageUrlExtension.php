<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Twig;

use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\ContainsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class CmsPageUrlExtension extends AbstractExtension implements ResetInterface
{
    /** @var array<string, string|null> category id per sales channel + cms page */
    private array $cache = [];

    public function __construct(
        private readonly EntityRepository $categoryRepository,
        private readonly SeoUrlPlaceholderHandlerInterface $seoUrlReplacer,
        private readonly RouterInterface $router,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('zenCmsPageUrlById', [$this, 'zenCmsPageUrlById']),
        ];
    }

    // SEO URL of the category using the CMS layout, falls back to the core CMS route
    public function zenCmsPageUrlById(?string $cmsPageId, SalesChannelContext $context): string
    {
        if (!$cmsPageId || !Uuid::isValid($cmsPageId)) {
            return '#';
        }

        $categoryId = $this->findCategoryId($cmsPageId, $context);

        if ($categoryId !== null) {
            return $this->seoUrlReplacer->generate('frontend.navigation.page', ['navigationId' => $categoryId]);
        }

        return $this->router->generate('frontend.cms.page.full', ['id' => $cmsPageId]);
    }

    public function reset(): void
    {
        $this->cache = [];
    }

    private function findCategoryId(string $cmsPageId, SalesChannelContext $context): ?string
    {
        $salesChannel = $context->getSalesChannel();
        $cacheKey = $salesChannel->getId() . $cmsPageId;

        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey];
        }

        // service and footer only, main navigation is skipped
        // third party Access restrictions are ignored (unlikely for these pages)
        $rootIds = array_values(array_filter([
            $salesChannel->getServiceCategoryId(),
            $salesChannel->getFooterCategoryId(),
        ]));

        if (!$rootIds) {
            return $this->cache[$cacheKey] = null;
        }

        $inTree = [];
        foreach ($rootIds as $rootId) {
            $inTree[] = new ContainsFilter('path', '|' . $rootId . '|');
        }

        $criteria = (new Criteria())
            ->setLimit(1)
            ->addFilter(
                new EqualsFilter('cmsPageId', $cmsPageId),
                new EqualsFilter('active', true),
                new EqualsFilter('visible', true),
                new EqualsFilter('type', CategoryDefinition::TYPE_PAGE),
                new MultiFilter(MultiFilter::CONNECTION_OR, $inTree),
            )
            ->addSorting(new FieldSorting('level'), new FieldSorting('createdAt'));

        return $this->cache[$cacheKey] = $this->categoryRepository->searchIds($criteria, $context->getContext())->firstId();
    }
}
