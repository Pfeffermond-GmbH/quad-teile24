<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class MediaImportService
{
    public function __construct(
        private readonly EntityRepository $mediaRepository,
        private readonly FileSaver $fileSaver,
        private readonly MediaFolderService $mediaFolderService,
    ) {}

    // media manifest defines where the media files are used for
    public function importManifest(string $exportDir, string $setName, string $pageTechnicalName, Context $context): array
    {
        $manifest = json_decode((string) file_get_contents($exportDir . '/media-manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $map = [];

        foreach ($manifest as $key => $entry) {
            $filePath = $this->mediaPath($exportDir, $entry['file']);
            $idSeed = DemoIds::cmsMediaSeed($setName, $pageTechnicalName, (string) $key);

            $map[$key] = $this->importFile($filePath, $idSeed, $setName, $pageTechnicalName . '_' . $key, $entry['mime_type'], 'cms', $context);
        }

        return $map;
    }

    private function mediaPath(string $exportDir, string $file): string
    {
        $folder = realpath($exportDir . '/media');
        $path = $file === '' ? false : realpath($folder . '/' . $file);

        if ($folder === false || $path === false || !str_starts_with($path, $folder . DIRECTORY_SEPARATOR)) {
            return '';
        }

        return $path;
    }


    public function resolveManifestUrls(array $mediaMap, Context $context): array
    {
        $ids = array_values(array_unique(array_filter($mediaMap)));

        if (empty($ids)) {
            return [];
        }

        $mediaEntities = $this->mediaRepository->search(new Criteria($ids), $context);
        $urlsById = [];

        foreach ($mediaEntities as $media) {
            $urlsById[$media->getId()] = $media->getUrl();
        }

        $urlMap = [];

        foreach ($mediaMap as $key => $mediaId) {
            $urlMap[$key] = $mediaId !== null ? ($urlsById[$mediaId] ?? null) : null;
        }

        return $urlMap;
    }

    /**
     * File names are unique in the shop. A file of ours under another id, left behind by an older
     * import, would make the upload fail, so it is replaced by the one of this id.
     */
    private function removeStaleFile(string $fileName, string $extension, string $mediaId, Context $context): void
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('fileName', $fileName));
        $criteria->addFilter(new EqualsFilter('fileExtension', $extension));

        $staleIds = array_values(array_diff($this->mediaRepository->searchIds($criteria, $context)->getIds(), [$mediaId]));

        if ($staleIds !== []) {
            $this->mediaRepository->delete(array_map(static fn(string $id) => ['id' => $id], $staleIds), $context);
        }
    }

    public function importFile(string $filePath, string $idSeed, string $setName, string $fileNameHint, ?string $mimeType, string $folderKey, Context $context): string
    {
        if ($filePath === '' || !is_file($filePath)) {
            throw new DemoDataApiException(sprintf('The media file for "%s" is missing.', $fileNameHint));
        }

        $mediaId = DemoIds::generate($idSeed);
        $folderIds = $this->mediaFolderService->getFolderIds($context);

        $fileName = DemoIds::MEDIA_FILE_PREFIX . $fileNameHint;
        $this->removeStaleFile($fileName, pathinfo($filePath, PATHINFO_EXTENSION), $mediaId, $context);

        $this->mediaRepository->upsert([[
            'id' => $mediaId,
            'mediaFolderId' => $folderIds[$folderKey] ?? null,
        ]], $context);

        $mimeType ??= (string) mime_content_type($filePath);
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);

        $mediaFile = new MediaFile($filePath, $mimeType, $extension, (int) filesize($filePath));

        $this->fileSaver->persistFileToMedia(
            $mediaFile,
            $fileName,
            $mediaId,
            $context
        );

        return $mediaId;
    }
}