<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;

class MediaFolderService
{
    private const ROOT_NAME = 'Zenit Demodata';

    // thumbnail sizes match Shopware's default folders for the same entity
    private const SUBFOLDERS = [
        'product'      => ['name' => 'Product', 'sizes' => [[280, 280], [400, 400], [800, 800], [1920, 1920]]],
        'category'     => ['name' => 'Category', 'sizes' => [[400, 400], [800, 800], [1920, 1920]]],
        'manufacturer' => ['name' => 'Manufacturer', 'sizes' => [[200, 200], [360, 360], [1920, 1920]]],
        'cms'          => ['name' => 'Cms', 'sizes' => [[400, 400], [800, 800], [1920, 1920]]],
    ];

    private ?array $folderIds = null;

    public function __construct(
        private readonly EntityRepository $mediaFolderRepository,
        private readonly EntityRepository $mediaFolderConfigurationRepository,
        private readonly EntityRepository $mediaThumbnailSizeRepository,
    ) {}

    public function getFolderIds(Context $context): array
    {
        if ($this->folderIds !== null) {
            return $this->folderIds;
        }

        $rootConfigId = DemoIds::mediaFolderRootConfigId();
        $rootId = DemoIds::mediaFolderRootId();
        $sizeIds = $this->resolveThumbnailSizeIds($context);

        $configs = [[
            'id'                  => $rootConfigId,
            'createThumbnails'    => false,
            'thumbnailQuality'    => 80,
            'keepAspectRatio'     => true,
            'mediaThumbnailSizes' => [],
        ]];
        $ids     = [];
        $folders = [];

        foreach (self::SUBFOLDERS as $key => $subfolder) {
            $configId = DemoIds::mediaFolderConfigId($key);
            $configs[] = [
                'id'                  => $configId,
                'createThumbnails'    => true,
                'thumbnailQuality'    => 80,
                'keepAspectRatio'     => true,
                'mediaThumbnailSizes' => array_map(fn(array $size) => ['id' => $sizeIds[$size[0] . 'x' . $size[1]]], $subfolder['sizes']),
            ];

            $folderId  = DemoIds::mediaFolderId($key);
            $ids[$key] = $folderId;
            $folders[] = [
                'id'                     => $folderId,
                'parentId'               => $rootId,
                'name'                   => $subfolder['name'],
                'useParentConfiguration' => false,
                'configurationId'        => $configId,
            ];
        }

        $this->mediaFolderConfigurationRepository->upsert($configs, $context);

        $this->mediaFolderRepository->upsert([[
            'id'                     => $rootId,
            'name'                   => self::ROOT_NAME,
            'useParentConfiguration' => false,
            'configurationId'        => $rootConfigId,
        ]], $context);

        $this->mediaFolderRepository->upsert($folders, $context);

        return $this->folderIds = $ids;
    }

    /**
     * Existing sizes are reused, the missing ones are created in one write.
     *
     * @return array<string, string> "<width>x<height>" => id
     */
    private function resolveThumbnailSizeIds(Context $context): array
    {
        $sizes = [];

        foreach (self::SUBFOLDERS as $subfolder) {
            foreach ($subfolder['sizes'] as [$width, $height]) {
                $sizes[$width . 'x' . $height] = [$width, $height];
            }
        }

        $criteria = new Criteria();
        $criteria->addFilter(new MultiFilter(MultiFilter::CONNECTION_OR, array_map(
            static fn(array $size) => new MultiFilter(MultiFilter::CONNECTION_AND, [
                new EqualsFilter('width', $size[0]),
                new EqualsFilter('height', $size[1]),
            ]),
            array_values($sizes)
        )));

        $ids = [];

        foreach ($this->mediaThumbnailSizeRepository->search($criteria, $context) as $existing) {
            $ids[$existing->getWidth() . 'x' . $existing->getHeight()] ??= $existing->getId();
        }

        $missing = [];

        foreach (array_diff_key($sizes, $ids) as $key => [$width, $height]) {
            $ids[$key] = $this->generateId('demo_thumbnail_size_' . $width . 'x' . $height);
            $missing[] = ['id' => $ids[$key], 'width' => $width, 'height' => $height];
        }

        if ($missing !== []) {
            $this->mediaThumbnailSizeRepository->upsert($missing, $context);
        }

        return $ids;
    }

    private function generateId(string $seed): string
    {
        return DemoIds::generate($seed);
    }
}