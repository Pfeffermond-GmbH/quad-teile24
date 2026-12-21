<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Administration\Controller;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use zenit\PlatformHorizon\Service\Font\ZenFontFaceService;
use zenit\PlatformHorizon\Service\Font\ZenFontFolderService;
use zenit\PlatformHorizon\Service\Font\ZenGoogleFontImporter;
use zenit\PlatformHorizon\Service\Font\ZenGoogleFontsException;
use zenit\PlatformHorizon\Service\Font\ZenThemeFontCatalog;

#[Route(defaults: ['_routeScope' => ['api']])]
#[Package('administration')]
class ZenFontController
{
    public function __construct(
        private readonly ZenGoogleFontImporter $importer,
        private readonly ZenThemeFontCatalog $themeFontCatalog,
        private readonly ZenFontFolderService $fontFolderService,
    ) {
    }

    /**
     * Creates an empty font, the media folder "Fonts" is created with the first font
     */
    #[Route(path: '/api/zen/theme/horizon/font/create', name: 'api.zen.theme.horizon.font.create', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['media_folder:create']])]
    public function create(Request $request, Context $context): JsonResponse
    {
        $name = trim((string) $request->request->get('name', ''));

        if ($name === '') {
            throw ZenGoogleFontsException::invalidName();
        }

        if ($this->fontFolderService->findFontFolderId($name) !== null) {
            throw ZenGoogleFontsException::fontExists($name);
        }

        $customFields = [];

        // a system font is installed on the devices of the visitors and has no files
        if ($request->request->getBoolean('system')) {
            $fallback = (string) $request->request->get('fallback', '');
            $customFields = [
                ZenFontFolderService::CUSTOM_FIELD_SYSTEM => true,
                ZenFontFaceService::CUSTOM_FIELD_FALLBACK => \in_array($fallback, ZenFontFaceService::FALLBACKS, true) ? $fallback : 'sans-serif',
            ];
        }

        return new JsonResponse(['folderId' => $this->fontFolderService->createFontFolder($name, $context, $customFields)]);
    }

    #[Route(path: '/api/zen/theme/horizon/font/google-import', name: 'api.zen.theme.horizon.font.google-import', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['media:create', 'media_folder:create']])]
    public function googleImport(Request $request, Context $context): JsonResponse
    {
        $folderId = $this->importer->import((string) $request->request->get('family', ''), $context);

        return new JsonResponse(['folderId' => $folderId]);
    }

    #[Route(path: '/api/zen/theme/horizon/font/theme-fonts', name: 'api.zen.theme.horizon.font.theme-fonts', methods: ['GET'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['media:read']])]
    public function themeFonts(): JsonResponse
    {
        return new JsonResponse(['fonts' => $this->themeFontCatalog->getFonts()]);
    }

    /**
     * The file of the regular style for the preview in the administration, the theme fonts have no public URL there
     */
    #[Route(path: '/api/zen/theme/horizon/font/theme-fonts/{slug}/preview', name: 'api.zen.theme.horizon.font.theme-font-preview', methods: ['GET'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['media:read']])]
    public function themeFontPreview(string $slug): Response
    {
        $file = $this->themeFontCatalog->getPreviewFile($slug);

        if ($file === null) {
            return new Response(null, Response::HTTP_NOT_FOUND);
        }

        $response = new BinaryFileResponse($file, Response::HTTP_OK, ['Content-Type' => 'font/woff2']);
        $response->setPrivate();
        $response->setMaxAge(86400);

        return $response;
    }
}
