<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Administration\Controller;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use zenit\PlatformHorizon\Service\DemoData\DemoDataApiException;
use zenit\PlatformHorizon\Service\DemoData\DemoDataCleanupService;
use zenit\PlatformHorizon\Service\DemoData\DemoDataImportService;
use zenit\PlatformHorizon\Service\DemoData\DemoDataOverviewService;
use zenit\PlatformHorizon\Service\DemoData\DemoSetProvider;
use zenit\PlatformHorizon\Service\DemoData\SalesChannelAssignService;

#[Route(defaults: ['_routeScope' => ['api']])]
#[Package('administration')]
class DemoDataController
{
    private const GLOBAL_AREAS = ['footer', 'service', 'manufacturer'];

    public function __construct(
        private readonly DemoSetProvider $provider,
        private readonly DemoDataImportService $importService,
        private readonly DemoDataCleanupService $cleanupService,
        private readonly DemoDataOverviewService $overviewService,
        private readonly SalesChannelAssignService $assignService,
    ) {}

    #[Route(path: '/api/zen/theme/horizon/demodata/overview', name: 'api.zen.theme.horizon.demodata.overview', methods: ['GET'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:read']])]
    public function overview(Request $request, Context $context): JsonResponse
    {
        try {
            // the theme version decides which sets the API delivers
            return new JsonResponse($this->overviewService->getOverview($context, (string) $request->query->get('version', '')));
        } catch (DemoDataApiException $exception) {
            return $this->unavailable($exception);
        }
    }

    #[Route(path: '/api/zen/theme/horizon/demodata/install-step', name: 'api.zen.theme.horizon.demodata.install-step', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:update']])]
    public function installStep(Request $request, Context $context): JsonResponse
    {
        try {
            return new JsonResponse($this->importService->importStep(
                (string) $request->get('demo'),
                $context,
                (string) $request->get('step'),
                max(0, (int) $request->get('offset', 0)),
                max(1, (int) $request->get('limit', 3)),
            ));
        } catch (DemoDataApiException $exception) {
            return $this->unavailable($exception);
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route(path: '/api/zen/theme/horizon/demodata/track-import', name: 'api.zen.theme.horizon.demodata.track-import', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:update']])]
    public function trackImport(Request $request): JsonResponse
    {
        $this->provider->reportImport((string) $request->get('demo'));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(path: '/api/zen/theme/horizon/demodata/sales-channels', name: 'api.zen.theme.horizon.demodata.sales-channels', methods: ['GET'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:read']])]
    public function salesChannels(Context $context): JsonResponse
    {
        return new JsonResponse(['salesChannels' => $this->assignService->storefrontChannels($context)]);
    }

    #[Route(path: '/api/zen/theme/horizon/demodata/assign', name: 'api.zen.theme.horizon.demodata.assign', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['sales_channel:update']])]
    public function assign(Request $request, Context $context): JsonResponse
    {
        $targets = $request->get('targets');

        try {
            $assigned = $this->assignService->assign(
                (string) $request->get('salesChannelId'),
                $this->provider->get((string) $request->get('demo')),
                $this->provider->globalData(),
                is_array($targets) ? $targets : [],
                $context
            );
        } catch (DemoDataApiException $exception) {
            return $this->unavailable($exception);
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(['assigned' => $assigned]);
    }

    #[Route(path: '/api/zen/theme/horizon/demodata/remove', name: 'api.zen.theme.horizon.demodata.remove', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:update']])]
    public function remove(Request $request, Context $context): JsonResponse
    {
        // optional which demodata to remove (for e.g. products, categories)
        $options = $request->get('options');
        $areas = is_array($options)
            ? array_keys(array_filter($options, static fn($value) => filter_var($value, FILTER_VALIDATE_BOOLEAN)))
            : [];

        // the footer, the service area and the manufacturer belong to no set
        $globalAreas = array_values(array_intersect($areas, self::GLOBAL_AREAS));
        $setAreas = array_values(array_diff($areas, $globalAreas));
        $result = [];

        try {
            // no areas at all means the whole set
            if ($areas === [] || $setAreas !== []) {
                $result = $this->cleanupService->remove($this->provider->get((string) $request->get('demo')), $context, $setAreas);
            }

            if ($globalAreas !== []) {
                $global = $this->cleanupService->removeGlobal($this->provider->globalData(), $context, $globalAreas);

                $result['media'] = ($result['media'] ?? 0) + ($global['media'] ?? 0);
                $result['skipped'] = array_merge($result['skipped'] ?? [], $global['skipped'] ?? []);
                $result += array_diff_key($global, ['media' => 1, 'skipped' => 1]);
            }
        } catch (DemoDataApiException $exception) {
            return $this->unavailable($exception);
        }

        return new JsonResponse($result);
    }

    private function unavailable(DemoDataApiException $exception): JsonResponse
    {
        return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_GATEWAY);
    }
}
