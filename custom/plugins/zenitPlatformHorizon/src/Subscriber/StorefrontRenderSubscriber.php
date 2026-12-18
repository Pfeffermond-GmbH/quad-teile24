<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use zenit\PlatformHorizon\Twig\GetCategoryById;
use zenit\PlatformHorizon\Service\CategoryIconMediaService;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Struct\ArrayEntity;
use Shopware\Storefront\Theme\ThemeConfigValueAccessor;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Shopware\Storefront\Event\StorefrontRenderEvent;

class StorefrontRenderSubscriber implements EventSubscriberInterface
{

    /**
     * @var string
     */
    private $pluginName = 'zenitPlatformHorizon';
    private ThemeConfigValueAccessor $themeConfigAccessor;
    private CategoryIconMediaService $categoryIconMediaService;
    private EntityRepository $categoryRepository;
    private EntityRepository $themeRepository;
    private EntityRepository $salesChannelRepository;
    private GetCategoryById $getCategoryById;

    public function __construct(ThemeConfigValueAccessor $themeConfigAccessor, CategoryIconMediaService $categoryIconMediaService, EntityRepository $categoryRepository, EntityRepository $themeRepository, EntityRepository $salesChannelRepository, GetCategoryById $getCategoryById)
    {
        $this->themeConfigAccessor = $themeConfigAccessor;
        $this->categoryIconMediaService = $categoryIconMediaService;
        $this->categoryRepository = $categoryRepository;
        $this->themeRepository = $themeRepository;
        $this->salesChannelRepository = $salesChannelRepository;
        $this->getCategoryById = $getCategoryById;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            StorefrontRenderEvent::class => 'onStorefrontRender',
        ];
    }

    public function onStorefrontRender(StorefrontRenderEvent $event): void
    {
        if ($event->getRequest()->attributes->get('_route') === 'frontend.footer') {
            return;
        }

        $config = [];

        // add the service navigation to the header
        if ($event->getRequest()->attributes->get('_route') === 'frontend.header') {
            $config['serviceNavigation'] = $this->getServiceNavigation($event->getSalesChannelContext());
        }

        $config['system'] = 'platform';

        $context = $event->getContext();
        $salesChannelContext = $event->getSalesChannelContext();
        $themeId = $this->getThemeIdByTechnicalName($this->pluginName, $context);

        //add category icons to storefront if needed
        $categoryIconMediaConfig = [
            $this->themeConfigAccessor->get('zen-main-navigation-icon', $salesChannelContext, $themeId),
            $this->themeConfigAccessor->get('zen-main-navigation-offcanvas-icon', $salesChannelContext, $themeId),
            $this->themeConfigAccessor->get('zen-flyout-navigation-icon', $salesChannelContext, $themeId),
            $this->themeConfigAccessor->get('zen-dropdown-navigation-icon', $salesChannelContext, $themeId),
            $this->themeConfigAccessor->get('zen-sidebar-navigation-icon', $salesChannelContext, $themeId)
        ];

        if (in_array(true, $categoryIconMediaConfig, true)) {
            $navigationCategoryId = $salesChannelContext->getSalesChannel()->getNavigationCategoryId();

            $criteria = new Criteria();
            $criteria->addFilter(new EqualsFilter('id', $navigationCategoryId));

            //add associations recursive
            $navigationDepth = $event->getSalesChannelContext()->getSalesChannel()->getNavigationCategoryDepth();
            $associationPath = 'children.children';

            for ($i = 0; $i <= $navigationDepth; $i++) {
                $criteria->addAssociation($associationPath);
                $associationPath .= '.children';
            }

            $result = $this->categoryRepository->search($criteria, $context);
            $navigationTree = $result->getEntities()?->first()?->getChildren();

            $config['categoryIconMediaCollection'] = $this->categoryIconMediaService->getCategoryIconMediaCollection($context, $navigationTree);
        }

        $event->getContext()->addExtension($this->pluginName, new ArrayEntity($config));
    }

    private function getThemeIdByTechnicalName(string $technicalName, Context $context): ?string
    {
        return $this->themeRepository->searchIds(
            (new Criteria())->addFilter(new EqualsFilter('technicalName', $technicalName)),
            $context
        )->firstId();
    }

    private function getServiceNavigation(SalesChannelContext $context): ?CategoryEntity
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('id', $context->getSalesChannel()->getId()));
        $criteria->addAssociation('serviceCategory');
        $criteria->addAssociation('serviceCategory.children');

        $result = $this->salesChannelRepository->search($criteria, $context->getContext());
        $salesChannel = $result->getEntities()?->first();

        $serviceCategory = $salesChannel->getServiceCategory();

        if (!$serviceCategory) {
            $serviceCategoryId  = $salesChannel->getServiceCategoryId();

            if ($serviceCategoryId) {
                $criteria = new Criteria();
                $criteria->addFilter(new EqualsFilter('id', $serviceCategoryId));
                $criteria->addAssociation('children');

                $result = $this->categoryRepository->search($criteria, $context->getContext());

                $serviceCategory = $result->getEntities()?->first();
            }
        }

        return $serviceCategory ? $this->getCategoryById->getCategoryById($serviceCategory->getId(), $context, ['returnAsTree' => false, 'loadFirstLevelOnly' => true]) : null;
    }
}