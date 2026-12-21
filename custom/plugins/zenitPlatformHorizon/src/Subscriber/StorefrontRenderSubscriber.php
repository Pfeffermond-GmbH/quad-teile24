<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use zenit\PlatformHorizon\Service\CategoryIconMediaService;
use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Struct\ArrayEntity;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Shopware\Storefront\Event\StorefrontRenderEvent;
use Shopware\Core\Content\Category\Service\NavigationLoader;

class StorefrontRenderSubscriber implements EventSubscriberInterface
{
    /**
     * @var string
     */
    private $pluginName = 'zenitPlatformHorizon';
    private CategoryIconMediaService $categoryIconMediaService;
    private EntityRepository $categoryRepository;
    private NavigationLoader $navigationLoader;
    private ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService;

    public function __construct(CategoryIconMediaService $categoryIconMediaService, EntityRepository $categoryRepository, NavigationLoader $navigationLoader, ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService)
    {
        $this->categoryIconMediaService = $categoryIconMediaService;
        $this->categoryRepository = $categoryRepository;
        $this->navigationLoader = $navigationLoader;
        $this->zenThemeEnvironmentHelperService = $zenThemeEnvironmentHelperService;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            StorefrontRenderEvent::class => 'onStorefrontRender',
        ];
    }

    public function onStorefrontRender(StorefrontRenderEvent $event): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isThemeAssigned()) {
            return;
        }

        $route = $event->getRequest()->attributes->get('_route');

        if ($route === 'frontend.footer') {
            return;
        }

        $config = [];

        // add the service navigation to the header
        if ($route === 'frontend.header') {
            $config['serviceNavigation'] = $this->getServiceNavigation($event->getSalesChannelContext());
        }

        $context = $event->getContext();
        $salesChannelContext = $event->getSalesChannelContext();

        // get themeId first to reduce searches to DAL
        $themeId = $this->zenThemeEnvironmentHelperService->getThemeId($salesChannelContext);

        // add category icons to storefront if needed
        $categoryIconMediaConfig = [
            $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-main-navigation-icon', $salesChannelContext, $themeId),
            $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-main-navigation-offcanvas-icon', $salesChannelContext, $themeId),
            $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-flyout-navigation-icon', $salesChannelContext, $themeId),
            $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-dropdown-navigation-icon', $salesChannelContext, $themeId),
            $this->zenThemeEnvironmentHelperService->getThemeConfigValue('zen-sidebar-navigation-icon', $salesChannelContext, $themeId)
        ];

        if (in_array(true, $categoryIconMediaConfig, true)) {
            $navigationCategoryId = $salesChannelContext->getSalesChannel()->getNavigationCategoryId();
            $navigationDepth = $salesChannelContext->getSalesChannel()->getNavigationCategoryDepth();

            $criteria = new Criteria([$navigationCategoryId]);

            $associationPath = 'children';
            for ($i = 0; $i <= $navigationDepth; $i++) {
                $criteria->addAssociation($associationPath);
                $associationPath .= '.children';
            }

            $result = $this->categoryRepository->search($criteria, $context);
            $navigationRoot = $result->getEntities()->first();

            $categoriesWithIcon = new CategoryCollection();

            if ($navigationRoot !== null) {
                $this->collectIconCategories($navigationRoot->getChildren(), $categoriesWithIcon);
            }

            $config['categoryIconMediaCollection'] = $this->categoryIconMediaService->getCategoryIconMediaCollection($context, $categoriesWithIcon);
        }

        $event->getContext()->addExtension($this->pluginName, new ArrayEntity($config));
    }

    private function getServiceNavigation(SalesChannelContext $context): ?CategoryCollection
    {
        $salesChannel = $context->getSalesChannel();
        $serviceCategoryId = $salesChannel->getServiceCategoryId();
        $serviceCategoryDepth = 1;

        if ($serviceCategoryId) {
            $serviceCategoryTree = $this->navigationLoader->load($serviceCategoryId, $context, $serviceCategoryId, $serviceCategoryDepth);

            // extract categories to build a collection from the tree
            $categoryList = [];
            foreach ($serviceCategoryTree->getTree() as $treeNode) {
                $categoryList[] = $treeNode->getCategory();
            }

            return new CategoryCollection($categoryList);
        } else {
            return null;
        }
    }

    private function collectIconCategories(?CategoryCollection $categories, CategoryCollection $result): void {
        if ($categories === null) {
            return;
        }

        foreach ($categories as $category) {
            $translated = $category->getTranslated();
            $customFields = $translated['customFields'] ?? $category->getCustomFields() ?? [];
            $iconMediaId = $customFields['zenit_horizon_navigation_icon_media'] ?? null;

            if ($iconMediaId !== null && $iconMediaId !== '') {
                $result->add($category);
            }

            $this->collectIconCategories($category->getChildren(), $result);
        }
    }
}