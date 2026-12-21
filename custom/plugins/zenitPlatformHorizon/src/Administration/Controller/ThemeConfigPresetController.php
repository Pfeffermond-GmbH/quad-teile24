<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Administration\Controller;

use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\PlatformRequest;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

#[Route(defaults: ['_routeScope' => ['api']])]
#[Package('administration')]

class ThemeConfigPresetController
{
    private const ZENIT_API_BASE_URL = 'https://api.zenit.design/v1';
    private const ZENIT_PUBLIC_API_KEY = '7f4c9c6e2d8a4f5b1c9d7e3a6f2b8c1d9e4f6a7b3c5d1e8f9a2c4b6d8e1f3a5';
    private const DEMO_LIST_CACHE_TTL = 3600;

    /**
     * Mirrors zen-icon-set's real theme.json option values (Resources/theme.json). 'default'
     * is Shopware's own base storefront icon set, not one of zenit's curated add-on packs, so
     * it's resolved from the core Storefront bundle instead - see iconPreview().
     *
     * @var string[]
     */
    private const ICON_PREVIEW_SETS = [
        'default', 'entypo', 'feather', 'featherold', 'fluent-outline', 'fluent-solid',
        'heroicons-outline', 'heroicons-solid', 'iconic', 'iconly-broken', 'iconly-bulk',
        'iconly-light-outline', 'ionicons-outline', 'ionicons-solid', 'material', 'simple', 'tonicons',
    ];

    /** @var string[] */
    private const ICON_PREVIEW_ICONS = ['search', 'bag', 'heart', 'avatar', 'more', 'x'];

    /**
     * Per-set file name overrides for icons the core 'default' set names differently than
     * zenit's own packs do.
     *
     * @var array<string, array<string, string>>
     */
    private const ICON_PREVIEW_ALIASES = [
        'default' => ['more' => 'more-vertical'],
    ];

    private EntityRepository $mediaRepository;
    private EntityRepository $mediaFolderRepository;
    private FileSaver $fileSaver;
    private KernelInterface $kernel;
    private FilesystemOperator $publicFilesystem;
    private CacheInterface $cache;

    /**
     * ThemeConfigPreset constructor.
     *
     * @param EntityRepository $mediaRepository
     * @param EntityRepository $mediaFolderRepository
     * @param FileSaver $fileSaver
     * @param KernelInterface $kernel
     * @param FilesystemOperator $publicFilesystem
     * @param CacheInterface $cache
     *
     */
    public function __construct(EntityRepository $mediaRepository, EntityRepository $mediaFolderRepository, FileSaver $fileSaver, KernelInterface $kernel, FilesystemOperator $publicFilesystem, CacheInterface $cache)
    {
        $this->mediaRepository = $mediaRepository;
        $this->mediaFolderRepository = $mediaFolderRepository;
        $this->fileSaver = $fileSaver;
        $this->kernel = $kernel;
        $this->publicFilesystem = $publicFilesystem;
        $this->cache = $cache;
    }


    #[Route(path: '/api/zen/theme/horizon/fetch-config-preset', name: 'api.zen.theme.horizon.fetch-config-preset', methods: ['GET'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:read']])]
    public function fetchThemeConfig (Request $request): Response
    {
        $theme = strtolower((string) $request->query->get('theme', ''));
        $version = (string) $request->query->get('version', '');
        $demo = (int) $request->query->get('demo', 1);
        $tracking = $_ENV['ZENIT_API_USAGE_TRACKING'] ?? true;

        $params = [
            'theme' => $theme,
            'version' => $version,
            'demo' => $demo,
            'tracking' => $tracking,
        ];

        // usage tracking is active by default
        if ($tracking === true) {
            unset($params['tracking']);
        }

        $response = $this->requestApi('/theme-configuration', $params);

        if ($response === null) {
            return new JsonResponse([], Response::HTTP_BAD_GATEWAY);
        }

        return new Response(
            $response,
            Response::HTTP_OK,
            ['Content-Type' => 'application/json']
        );
    }

    #[Route(path: '/api/zen/theme/horizon/fetch-demo-presets', name: 'api.zen.theme.horizon.fetch-demo-presets', methods: ['GET'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:read']])]
    public function fetchDemoPresets(Request $request): Response
    {
        $version = (string) $request->query->get('version', '');

        if ($version === '') {
            return new JsonResponse(['demos' => []], Response::HTTP_BAD_REQUEST);
        }

        $cacheKey = 'zen_demo_presets.demos-' . $this->sanitizeCacheKeyPart($version);

        $response = $this->cache->get($cacheKey, function (ItemInterface $item, bool &$save) use ($version) {
            $item->expiresAfter(self::DEMO_LIST_CACHE_TTL);

            $response = $this->requestApi('/demos', ['version' => $version]);

            // don't cache failures, or an outage would stick until the TTL expires
            $save = $response !== null;

            return $response;
        });

        if ($response === null) {
            return new JsonResponse(['demos' => []], Response::HTTP_BAD_GATEWAY);
        }

        return new Response($response, Response::HTTP_OK, ['Content-Type' => 'application/json']);
    }

    /**
     * Serves one storefront icon-set SVG for the administration's icon-set preview (the
     * onboarding wizard's shop mock-up) - reads the same file the storefront itself renders via
     * {% sw_icon %}, instead of keeping an admin-side copy that could drift from it.
     */
    #[Route(path: '/api/zen/theme/horizon/icon-preview/{set}/{icon}', name: 'api.zen.theme.horizon.icon-preview', methods: ['GET'])]
    public function iconPreview(string $set, string $icon): Response
    {
        if (!\in_array($set, self::ICON_PREVIEW_SETS, true) || !\in_array($icon, self::ICON_PREVIEW_ICONS, true)) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        // 'default' is Shopware's own base icon set, shipped with core rather than curated by zenit
        $bundle = $this->kernel->getBundle($set === 'default' ? 'Storefront' : 'zenitPlatformHorizon');
        $fileName = self::ICON_PREVIEW_ALIASES[$set][$icon] ?? $icon;
        $path = $bundle->getPath() . '/Resources/app/storefront/dist/assets/icon/' . $set . '/' . $fileName . '.svg';

        if (!is_file($path)) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        return new Response(file_get_contents($path), Response::HTTP_OK, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Strips characters PSR-6 forbids in cache keys ({}()/\@:) from external input.
     */
    private function sanitizeCacheKeyPart(string $value): string
    {
        return preg_replace('/[^A-Za-z0-9_.-]/', '_', $value) ?? '';
    }

    /**
     * Performs an authenticated GET against the Zenit API.
     */
    private function requestApi(string $path, array $params): ?string
    {
        // http_build_query() uses the ini arg_separator.output, which some hosts set to '&amp;'
        $url = str_replace('&amp;', '&', self::ZENIT_API_BASE_URL . $path . '?' . http_build_query($params));

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => [
                    'X-Zenit-Api-Key: ' . self::ZENIT_PUBLIC_API_KEY,
                    'Accept: application/json',
                ],
                'timeout' => 10,
                'follow_location' => 0, // no redirects, they could send the API key to another host
            ],
        ]);

        $response = @file_get_contents($url, false, $context);

        return $response === false ? null : $response;
    }

    /**
     * Method to import the theme media
     *
     * @param Request $request
     * @return JsonResponse
     *
     */
    #[Route(path: '/api/zen/theme/horizon/config-preset-processor', name: 'api.zen.theme.horizon.config-preset-processor', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:update']])]
    public function themeConfigProcessor (Request $request, Context $context): JsonResponse
    {
        $configFields = json_decode($request->getContent());

        if (!is_object($configFields)) {
            return new JsonResponse(['error' => 'Invalid configuration payload.'], Response::HTTP_BAD_REQUEST);
        }

        foreach ($configFields as $mediaFieldName => $configField) {
            if (($configField->type ?? null) !== 'media' || empty($configField->value)) {
                continue;
            }

            $mediaPath = $configField->value;

            if (!str_contains($mediaPath, '.')) {
                continue;
            }

            $mediaId = $this->importThemeMedia($mediaPath, $context);

            if ($mediaId) {
                $configFields->{$mediaFieldName}->value = $mediaId;
            }
        }

        return new JsonResponse([$configFields]);
    }

    /**
     * Method to import the theme media
     *
     * @param String $mediaPath
     * @return String
     *
     */
    private function importThemeMedia(string $mediaPath, Context $context): string
    {
        $themeMediaFolderId = $this->getThemeMediaDefaultFolderId($context);
        return $this->importApiMedia($mediaPath, $themeMediaFolderId, $context);
    }

    /**
     * Exports the current theme configuration together with referenced media files as a zip archive.
     *
     * @param Request $request
     * @param Context $context
     * @return Response
     *
     */
    #[Route(path: '/api/zen/theme/horizon/config-export', name: 'api.zen.theme.horizon.config-export', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:read']])]
    public function exportThemeConfig(Request $request, Context $context): Response
    {
        $configFields = json_decode($request->getContent(), true);

        if (!is_array($configFields)) {
            return new JsonResponse(['error' => 'Invalid configuration payload.'], Response::HTTP_BAD_REQUEST);
        }

        // batch-fetch all referenced media in one query to avoid a repository call per config field below
        $mediaIds = [];

        foreach ($configFields as $configField) {
            $mediaId = $configField['value'] ?? null;

            if (($configField['type'] ?? null) === 'media' && is_string($mediaId) && Uuid::isValid($mediaId)) {
                $mediaIds[$mediaId] = $mediaId;
            }
        }

        $mediaEntities = $mediaIds === []
            ? null
            : $this->mediaRepository->search(new Criteria(array_values($mediaIds)), $context)->getEntities();

        $tmpFile = tempnam(sys_get_temp_dir(), 'zen_theme_export_');

        $zip = new \ZipArchive();

        // @phpstan-ignore shopware.forbidLocalDiskWrite (ZipArchive requires a real local path; confined to sys_get_temp_dir())
        if ($zip->open($tmpFile, \ZipArchive::OVERWRITE) !== true) {

            // @phpstan-ignore shopware.forbidLocalDiskWrite (path is created via tempnam() in sys_get_temp_dir())
            (new Filesystem())->remove($tmpFile);

            return new JsonResponse(['error' => 'Could not create zip file.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        foreach ($configFields as $fieldName => $configField) {
            $mediaId = $configField['value'] ?? null;

            if (($configField['type'] ?? null) !== 'media' || !is_string($mediaId) || !Uuid::isValid($mediaId)) {
                continue;
            }

            $media = $mediaEntities?->get($mediaId);

            if ($media === null || !$media->hasPath() || !$this->publicFilesystem->fileExists($media->getPath())) {
                continue;
            }

            $zipFileName = 'media/' . $media->getFileName() . '.' . $media->getFileExtension();

            if ($zip->locateName($zipFileName) === false) {
                $zip->addFromString($zipFileName, $this->publicFilesystem->read($media->getPath()));
            }

            $configFields[$fieldName]['value'] = $zipFileName;
        }

        $zip->addFromString('config.json', json_encode($configFields, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $zip->close();

        $content = file_get_contents($tmpFile);

        // @phpstan-ignore shopware.forbidLocalDiskWrite (path is created via tempnam() in sys_get_temp_dir())
        (new Filesystem())->remove($tmpFile);

        return new Response($content, Response::HTTP_OK, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="theme-configuration.zip"',
        ]);
    }

    /**
     * Imports a theme configuration zip archive (config.json + media files) and creates the contained media files.
     *
     * @param Request $request
     * @param Context $context
     * @return JsonResponse
     *
     */
    #[Route(path: '/api/zen/theme/horizon/config-import', name: 'api.zen.theme.horizon.config-import', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme:update']])]
    public function importThemeConfigZip(Request $request, Context $context): JsonResponse
    {
        $file = $request->files->get('file');

        if ($file === null) {
            return new JsonResponse(['error' => 'No file uploaded.'], Response::HTTP_BAD_REQUEST);
        }

        $zip = new \ZipArchive();

        if ($zip->open($file->getPathname()) !== true) {
            return new JsonResponse(['error' => 'Invalid zip file.'], Response::HTTP_BAD_REQUEST);
        }

        $configJson = $zip->getFromName('config.json');

        if ($configJson === false) {
            $zip->close();

            return new JsonResponse(['error' => 'config.json not found in zip.'], Response::HTTP_BAD_REQUEST);
        }

        $configFields = json_decode($configJson, true);

        if (!is_array($configFields)) {
            $zip->close();

            return new JsonResponse(['error' => 'Invalid config.json in zip.'], Response::HTTP_BAD_REQUEST);
        }

        $themeMediaFolderId = $this->getThemeMediaDefaultFolderId($context);

        foreach ($configFields as $fieldName => $configField) {
            $mediaPath = $configField['value'] ?? null;

            if (($configField['type'] ?? null) !== 'media' || !is_string($mediaPath) || !str_starts_with($mediaPath, 'media/')) {
                continue;
            }

            $fileContent = $zip->getFromName($mediaPath);

            if ($fileContent === false) {
                $configFields[$fieldName]['value'] = '';
                continue;
            }

            $configFields[$fieldName]['value'] = $this->importMediaFromZip($fileContent, basename($mediaPath), $themeMediaFolderId, $context);
        }

        $zip->close();

        return new JsonResponse([$configFields]);
    }

    /**
     * Downloads a logo the Zenit API delivers with the configuration and creates its media entity.
     * Only the api host and its theme-media directory are accepted, never a host the payload names.
     */
    private function importApiMedia(string $url, string $mediaFolderId, Context $context): string
    {
        $parts = parse_url($url);

        if (($parts['host'] ?? '') !== parse_url(self::ZENIT_API_BASE_URL, PHP_URL_HOST)
            || preg_match('#^/theme-media/([a-z0-9-]+)/(\d+)/([a-z0-9-]+)\.(svg|png|webp|jpe?g)$#', $parts['path'] ?? '', $match) !== 1) {
            return '';
        }

        // the theme and demo are part of the name, so demos do not share one media entity
        $fileName = sprintf('zen-demo-%s-%s-%s', $match[1], $match[2], $match[3]);

        $existingMediaId = $this->imageExists($context, $fileName, $mediaFolderId);

        if ($existingMediaId !== '') {
            return $existingMediaId;
        }

        // rebuilt from the validated parts: the api may report http behind a proxy
        $content = @file_get_contents(
            'https://' . $parts['host'] . $parts['path'],
            false,
            stream_context_create(['http' => ['timeout' => 10, 'follow_location' => 0]])
        );

        if ($content === false || $content === '' || strlen($content) > 2 * 1024 * 1024) {
            return '';
        }

        // the file must be what its name says: a script-free svg or a real raster image
        $isSvg = $match[4] === 'svg';

        if ($isSvg ? preg_match('/<script|javascript:|\son[a-z]+\s*=/i', $content) === 1 : @getimagesizefromstring($content) === false) {
            return '';
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'zen-theme-media');

        if ($tempPath === false) {
            return '';
        }

        try {
            file_put_contents($tempPath, $content);

            return $this->persistMediaFile($tempPath, $fileName, $match[4], $mediaFolderId, $context);
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * Creates a media entity from raw file content extracted from the import zip.
     *
     * @param String $fileContent
     * @param String $fileName
     * @param String $mediaFolderId
     * @param Context $context
     * @return String
     *
     */
    private function importMediaFromZip(string $fileContent, string $fileName, string $mediaFolderId, Context $context): string
    {
        $fileNameWithoutExtension = pathinfo($fileName, PATHINFO_FILENAME);

        $existingMediaId = $this->imageExists($context, $fileNameWithoutExtension, $mediaFolderId);

        if ($existingMediaId !== '') {
            return $existingMediaId;
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'zen_theme_import_');

        // @phpstan-ignore shopware.forbidLocalDiskWrite (path is created via tempnam() in sys_get_temp_dir())
        (new Filesystem())->dumpFile($tmpPath, $fileContent);

        $mediaId = $this->persistMediaFile(
            $tmpPath,
            $fileNameWithoutExtension,
            pathinfo($fileName, PATHINFO_EXTENSION),
            $mediaFolderId,
            $context
        );

        // @phpstan-ignore shopware.forbidLocalDiskWrite (path is created via tempnam() in sys_get_temp_dir())
        (new Filesystem())->remove($tmpPath);

        return $mediaId;
    }

    /**
     * Creates a media entity and persists the given file as its content.
     *
     * @param String $absolutePath
     * @param String $fileNameWithoutExtension
     * @param String $extension
     * @param String $mediaFolderId
     * @param Context $context
     * @return String
     *
     */
    private function persistMediaFile(string $absolutePath, string $fileNameWithoutExtension, string $extension, string $mediaFolderId, Context $context): string
    {
        $mediaId = Uuid::randomHex();

        $this->mediaRepository->create([
            [
                'id' => $mediaId,
                'mediaFolderId' => $mediaFolderId,
            ]
        ], $context);

        $mime = mime_content_type($absolutePath)
            ?: 'application/octet-stream';

        $this->fileSaver->persistFileToMedia(
            new MediaFile(
                $absolutePath,
                $mime,
                $extension,
                filesize($absolutePath) ?: 0
            ),
            $fileNameWithoutExtension,
            $mediaId,
            $context
        );

        return $mediaId;
    }

    /**
     * Method to check if image is existing.
     *
     * @param Context $context
     * @param String $mediaName
     * @param String $mediaFolderId
     * @return String
     *
     */
    private function imageExists(Context $context, String $mediaName, String $mediaFolderId): String {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('mediaFolderId', $mediaFolderId));

        $result = $this->mediaRepository->search($criteria, $context);

        if ($result->getTotal() !== 0) {
            foreach ($result->getEntities()->getElements() as $element) {
                if ($element->get('fileName') == $mediaName) {
                    return $element->get('id');
                }
            }
        }

        return '';
    }

    private function getThemeMediaDefaultFolderId(Context $context): string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('media_folder.defaultFolder.entity', 'theme'));
        $criteria->setLimit(1);

        $mediaFolder = $this->mediaFolderRepository->search($criteria, $context)->getEntities();

        if ($mediaFolder->count() !== 1 || $mediaFolder->first() === null) {
            throw new \RuntimeException('Default Theme folder does not exist.');
        }

        return $mediaFolder->first()->getId();
    }
}