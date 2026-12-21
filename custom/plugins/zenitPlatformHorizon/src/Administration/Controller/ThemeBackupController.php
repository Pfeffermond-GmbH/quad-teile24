<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Administration\Controller;

use League\Flysystem\FilesystemOperator;
use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\MediaCollection;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Media\MediaException;
use Shopware\Core\Content\Media\MediaService;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\PrefixFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;

/**
 * The backups of a theme configuration are private media in the Theme Media folder. Shopware hides those from every search
 * of the administration, so they are listed and handed out here, in the system scope. Only what is
 * in that folder and named like a backup is ever returned.
 */
#[Route(defaults: ['_routeScope' => ['api']])]
#[Package('administration')]
class ThemeBackupController
{
    private const FILE_PREFIX = 'zen-backup_';

    /**
     * @param EntityRepository<MediaCollection> $mediaRepository
     */
    public function __construct(
        private readonly EntityRepository $mediaRepository,
        private readonly EntityRepository $mediaFolderRepository,
        private readonly FilesystemOperator $privateFilesystem,
        private readonly MediaService $mediaService,
        private readonly FileSaver $fileSaver,
    ) {}

    #[Route(path: '/api/zen/theme/horizon/backup/list', name: 'api.zen.theme.horizon.backup.list', methods: ['GET'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:update']])]
    public function list(Request $request, Context $context): JsonResponse
    {
        $themeId = (string) $request->query->get('themeId');
        $folderId = $this->folderId($context);

        if ($folderId === null || ($themeId !== '' && !Uuid::isValid($themeId))) {
            return new JsonResponse(['backups' => []]);
        }

        $criteria = new Criteria();
        $criteria->setLimit(100);
        $criteria->addFilter(new EqualsFilter('mediaFolderId', $folderId));
        // without a theme, the backups of every theme are listed
        $criteria->addFilter(new PrefixFilter('fileName', self::FILE_PREFIX . ($themeId !== '' ? $themeId . '_' : '')));
        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));

        $backups = [];

        foreach ($this->searchInSystemScope($criteria, $context) as $media) {
            $backups[] = [
                'id' => $media->getId(),
                'fileName' => $media->getFileName(),
                'themeId' => $this->themeIdOf((string) $media->getFileName()),
                'title' => $media->getTranslation('title') ?? $media->getTitle(),
                'alt' => $media->getTranslation('alt') ?? $media->getAlt(),
                'fileSize' => $media->getFileSize(),
                'createdAt' => $media->getCreatedAt()?->format(\DATE_ATOM),
            ];
        }

        return new JsonResponse(['backups' => $backups]);
    }

    #[Route(path: '/api/zen/theme/horizon/backup/{mediaId}/download', name: 'api.zen.theme.horizon.backup.download', methods: ['GET'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:update']])]
    public function download(string $mediaId, Context $context): Response
    {
        $media = $this->findBackup($mediaId, $context);

        if ($media === null || !$media->hasPath() || !$this->privateFilesystem->fileExists((string) $media->getPath())) {
            return new JsonResponse(['error' => 'notFound'], Response::HTTP_NOT_FOUND);
        }

        $stream = $this->privateFilesystem->readStream((string) $media->getPath());
        // a path separator would make the header invalid
        $fileName = str_replace(['/', '\\'], '_', (string) $media->getFileName()) . '.zip';

        return new StreamedResponse(static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, Response::HTTP_OK, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $fileName, 'backup.zip'),
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @deprecated tag:v6.8.0 - remove and upload via '/api/_action/media/{mediaId}/upload' again, added because of
     * backwards compatibility - older Shopware 6.7 versions don't find a private media there
     */
    #[Route(path: '/api/zen/theme/horizon/backup/{mediaId}/upload', name: 'api.zen.theme.horizon.backup.upload', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:update']])]
    public function upload(string $mediaId, Request $request, Context $context): Response
    {
        $fileName = preg_replace('/[\x00-\x1F\x7F-\xFF]/', '', $request->query->getString('fileName'));
        $folderId = $this->folderId($context);

        if (!\is_string($fileName) || !str_starts_with($fileName, self::FILE_PREFIX) || !Uuid::isValid($mediaId) || $folderId === null) {
            return new JsonResponse(['error' => 'invalid'], Response::HTTP_BAD_REQUEST);
        }

        // only an empty private media in the backup folder, a file is never replaced
        $media = $this->searchInSystemScope(new Criteria([$mediaId]), $context)->first();

        if (!$media instanceof MediaEntity
            || $media->getMediaFolderId() !== $folderId
            || !$media->isPrivate()
            || $media->hasFile()
        ) {
            return new JsonResponse(['error' => 'notFound'], Response::HTTP_NOT_FOUND);
        }

        $tempFile = tempnam(sys_get_temp_dir(), '');

        if (!$tempFile) {
            throw MediaException::cannotCreateTempFile();
        }

        try {
            $mediaFile = $this->mediaService->fetchFile($request, $tempFile);

            $context->scope(Context::SYSTEM_SCOPE, fn (Context $system) => $this->fileSaver->persistFileToMedia($mediaFile, $fileName, $mediaId, $system));
        } finally {
            unlink($tempFile);
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(path: '/api/zen/theme/horizon/backup/{mediaId}', name: 'api.zen.theme.horizon.backup.delete', methods: ['DELETE'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:update']])]
    public function delete(string $mediaId, Context $context): Response
    {
        $media = $this->findBackup($mediaId, $context);

        if ($media === null) {
            return new JsonResponse(['error' => 'notFound'], Response::HTTP_NOT_FOUND);
        }

        $context->scope(Context::SYSTEM_SCOPE, fn (Context $system) => $this->mediaRepository->delete([['id' => $media->getId()]], $system));

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    // the theme a backup was made for is part of its file name
    private function themeIdOf(string $fileName): ?string
    {
        return preg_match('/^' . preg_quote(self::FILE_PREFIX, '/') . '([0-9a-f]{32})_/', $fileName, $match) === 1 ? $match[1] : null;
    }

    // only what is in the backup folder and named like a backup, never any other media
    private function findBackup(string $mediaId, Context $context): ?MediaEntity
    {
        $folderId = $this->folderId($context);

        if (!Uuid::isValid($mediaId) || $folderId === null) {
            return null;
        }

        $media = $this->searchInSystemScope(new Criteria([$mediaId]), $context)->first();

        if (!$media instanceof MediaEntity
            || $media->getMediaFolderId() !== $folderId
            || !str_starts_with((string) $media->getFileName(), self::FILE_PREFIX)
        ) {
            return null;
        }

        return $media;
    }

    private function folderId(Context $context): ?string
    {
        $criteria = new Criteria();
        $criteria->setLimit(1);
        $criteria->addFilter(new EqualsFilter('defaultFolder.entity', 'theme'));

        return $context->scope(Context::SYSTEM_SCOPE, fn (Context $system) => $this->mediaFolderRepository->searchIds($criteria, $system)->firstId());
    }

    private function searchInSystemScope(Criteria $criteria, Context $context): MediaCollection
    {
        return $context->scope(Context::SYSTEM_SCOPE, fn (Context $system) => $this->mediaRepository->search($criteria, $system)->getEntities());
    }
}
