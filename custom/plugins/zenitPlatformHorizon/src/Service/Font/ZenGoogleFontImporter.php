<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Font;

use Shopware\Core\Framework\Context;

class ZenGoogleFontImporter
{
    public function __construct(
        private readonly ZenGoogleFontsClient $client,
        private readonly ZenFontFolderService $folderService,
    ) {
    }

    /**
     * Downloads all styles (latin and latin-ext) into the new media folder "Fonts/<family>" and returns its id
     */
    public function import(string $family, Context $context, ?string $fallback = null): string
    {
        $googleFamily = $this->client->getFamily($family);
        $name = $googleFamily['family'];

        if ($this->folderService->findFontFolderId($name) !== null) {
            throw ZenGoogleFontsException::fontExists($name);
        }

        $blobs = array_map(fn (array $file): string => $this->client->download($file['url']), $googleFamily['files']);
        $folderId = $this->folderService->createFontFolder(
            $name,
            $context,
            \in_array($fallback, ZenFontFaceService::FALLBACKS, true) ? [ZenFontFaceService::CUSTOM_FIELD_FALLBACK => $fallback] : []
        );

        try {
            foreach ($googleFamily['files'] as $index => $file) {
                $this->folderService->saveFile(
                    $blobs[$index],
                    'woff2',
                    $folderId,
                    ZenFontFolderService::buildFileName($name, $file['weightMin'], $file['weightMax'], $file['style'], $file['subset']),
                    $context,
                    array_filter([
                        ZenFontFolderService::CUSTOM_FIELD_SUBSET => $file['subset'],
                        ZenFontFolderService::CUSTOM_FIELD_UNICODE_RANGE => $file['unicodeRange'],
                    ])
                );
            }
        } catch (\Throwable $e) {
            $this->folderService->deleteFontFolder($folderId, $context);

            throw $e;
        }

        return $folderId;
    }
}
