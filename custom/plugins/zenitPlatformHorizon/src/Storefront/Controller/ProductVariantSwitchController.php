<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Storefront\Controller;

use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Shopware\Core\Content\Product\Events\ProductListingResultEvent;
use Shopware\Core\Content\Product\SalesChannel\Listing\ProductListingResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use zenit\PlatformHorizon\Service\ProductVariantsLoaderService;

#[Route(defaults: ['_routeScope' => ['storefront']])]
class ProductVariantSwitchController extends StorefrontController
{
    public function __construct(
        private readonly SalesChannelRepository $salesChannelProductRepository,
        private readonly ProductVariantsLoaderService $variantsLoaderService,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }

    #[Route(path: '/zenit/platform-horizon/variant-switch', name: 'widgets.zenit.platform.horizon.listing.variant.switch', methods: ['GET'], defaults: ['XmlHttpRequest' => true, '_httpCache' => true], options: ['seo' => false])]
    public function switch(Request $request, SalesChannelContext $salesChannelContext): Response
    {
        $productId = (string) $request->query->get('productId');

        if ($productId === '') {
            return new Response('', Response::HTTP_BAD_REQUEST);
        }

        $criteria = (new Criteria([$productId]))
            ->addAssociation('cover')
            ->addAssociation('media.media')
            ->addAssociation('options.group')
            ->addAssociation('configuratorSettings.option.group');

        $result = $this->salesChannelProductRepository->search($criteria, $salesChannelContext);

        $product = $result->getEntities()->get($productId);

        if ($product === null) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        $parentId = $product->getParentId() ?: $product->getId();
        $settings = $this->variantsLoaderService->getProductVariantSettings([$parentId], $salesChannelContext->getContext());

        $this->variantsLoaderService->loadVariants($product, $settings, $salesChannelContext);

        // decorators have to run for the new product box again
        $this->eventDispatcher->dispatch(
            new ProductListingResultEvent($request, ProductListingResult::createFrom($result), $salesChannelContext)
        );

        // core renders the headline level unescaped into "<h#{level}>", so restrict it to a valid 1-6 tag level
        $headlineLevel = (int) $request->query->get('zenVariantSwitchHeadlineLevel');
        $headlineLevel = ($headlineLevel >= 1 && $headlineLevel <= 6) ? $headlineLevel : null;

        return $this->renderStorefront('@Storefront/storefront/component/product/card/box.html.twig', [
            'product'     => $product,
            'layout'      => $this->sanitizeProductBoxValue($request->query->get('layout')),
            'displayMode' => $this->sanitizeProductBoxValue($request->query->get('displayMode')),
            'zenVariantSwitchHeadlineLevel' => $headlineLevel,
            'zenVariantSwitchFocusHandlerKeySuffix' => $this->sanitizeProductBoxValue($request->query->get('zenVariantSwitchFocusHandlerKeySuffix')),
        ]);
    }

    private function sanitizeProductBoxValue(mixed $value): ?string
    {
        return \is_string($value) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) === 1 ? $value : null;
    }
}
