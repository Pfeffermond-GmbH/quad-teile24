<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * The one demo manufacturer every set can use. It belongs to no set: the API sends it with the
 * global demo data, name, texts and logo included, so nothing about it is fixed here.
 */
class DemoManufacturerService
{
    private const SEED = 'global_manufacturer';

    public function __construct(
        private readonly EntityRepository $manufacturerRepository,
        private readonly EntityRepository $languageRepository,
        private readonly MediaImportService $mediaImportService,
    ) {}

    public static function id(): string
    {
        return DemoIds::generate(self::SEED);
    }

    public static function mediaId(): string
    {
        return DemoIds::generate(self::SEED . '_logo');
    }

    // whether the demo manufacturer is in the shop
    public function exists(Context $context): bool
    {
        return $this->manufacturerRepository->searchIds(new Criteria([self::id()]), $context)->getIds() !== [];
    }

    // adds the manufacturer when it is missing, one that exists is left as it is
    public function import(GlobalDemoData $global, Context $context): int
    {
        $data = $global->manufacturer;

        // the API sent no manufacturer, there is none to add
        if ($data === null || ($data['name'] ?? []) === []) {
            return 0;
        }

        if ($this->exists($context)) {
            return 0;
        }

        $logo = $data['logo'];
        $mediaId = $this->mediaImportService->importFile(
            $logo,
            self::SEED . '_logo',
            'general',
            'manufacturer_' . pathinfo($logo, PATHINFO_FILENAME),
            $this->mimeType($logo),
            'manufacturer',
            $context
        );

        $translations = [];

        foreach ($this->findLanguageIds($context) as $locale => $languageId) {
            if (isset($data['name'][$locale])) {
                $translations[] = [
                    'languageId' => $languageId,
                    'name' => $data['name'][$locale],
                    'description' => $data['description'][$locale] ?? null,
                    'link' => $data['link'] ?? null,
                ];
            }
        }

        $this->manufacturerRepository->upsert([[
            'id' => self::id(),
            'name' => $data['name']['en-GB'] ?? reset($data['name']),
            'description' => $data['description']['en-GB'] ?? null,
            'link' => $data['link'] ?? null,
            'mediaId' => $mediaId,
            'translations' => $translations,
        ]], $context);

        return 1;
    }

    private function mimeType(string $file): string
    {
        return match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }

    /**
     * @return array<string, string> locale code => language id
     */
    private function findLanguageIds(Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addAssociation('locale');

        $languages = $this->languageRepository->search($criteria, $context);
        $ids = [];

        foreach ($languages as $language) {
            if ($language->getLocale() !== null) {
                $ids[$language->getLocale()->getCode()] = $language->getId();
            }
        }

        return $ids;
    }
}