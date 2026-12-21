<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Shopware\Core\Framework\Context;

class DemoDataImportService
{
    public const OPTIONS = ['categories', 'products', DemoSetData::AREA_FOOTER, DemoSetData::AREA_SERVICE, 'manufacturer', DemoSetData::ROLE_HOME, DemoSetData::ROLE_CATEGORY_PAGE, DemoSetData::ROLE_PRODUCT_PAGE];

    private const GLOBAL_STEPS = [DemoSetData::AREA_FOOTER, DemoSetData::AREA_SERVICE, 'manufacturer'];

    public function __construct(
        private readonly DemoSetProvider $provider,
        private readonly CategoryImportService $categoryImportService,
        private readonly ProductImportService $productImportService,
        private readonly CmsImportService $cmsImportService,
        private readonly DemoManufacturerService $manufacturerService,
    ) {}

    public function importStep(string $setName, Context $context, string $step, int $offset, int $limit): array
    {
        @set_time_limit(0);

        if (!in_array($step, self::OPTIONS, true)) {
            throw new \InvalidArgumentException(sprintf('Unknown import step "%s"', $step));
        }

        $this->provider->pruneStale();

        // no set needed for these
        if (in_array($step, self::GLOBAL_STEPS, true)) {
            $global = $this->provider->prepareGlobal($this->provider->globalData(), $step);

            return [
                'count' => $step === 'manufacturer' ? $this->manufacturerService->import($global, $context) : $this->importFooter($global, $step, $context),
                'total' => 1,
            ];
        }

        $data = $this->provider->get($setName);
        $prepared = $this->provider->prepare($data, $step, $offset, $limit);

        return match ($step) {
            'categories' => [
                'count' => $this->categoryImportService->import($prepared, $context),
                'total' => 1,
            ],
            'products' => [
                'count' => $this->productImportService->import($prepared, $context, $offset, $limit, $this->globalForProducts()),
                'total' => count($data->products),
            ],
            default => [
                'count' => $this->cmsImportService->import($prepared, $context, [$step]),
                'total' => 1,
            ],
        };
    }

    private function importFooter(GlobalDemoData $global, string $area, Context $context): int
    {
        $this->categoryImportService->importFooter($global, $area, $context);

        return $this->cmsImportService->importFooter($global, $area, $context);
    }

    private function globalForProducts(): ?GlobalDemoData
    {
        try {
            return $this->provider->prepareGlobal($this->provider->globalData(), 'manufacturer');
        } catch (DemoDataApiException) {
            return null;
        }
    }
}