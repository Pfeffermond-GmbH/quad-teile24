<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Administration\Controller;

use League\Flysystem\FilesystemOperator;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use zenit\PlatformHorizon\Service\ChildTheme\ChildThemeException;
use zenit\PlatformHorizon\Service\ChildTheme\ChildThemeGenerator;

#[Route(defaults: ['_routeScope' => ['api']])]
#[Package('administration')]
class ChildThemeController
{
    private const THEME_PREFIX = 'zenitPlatform';

    public function __construct(
        private readonly ChildThemeGenerator $generator,
        private readonly EntityRepository $themeRepository,
        private readonly EntityRepository $mediaRepository,
        private readonly FilesystemOperator $publicFilesystem,
        private readonly FilesystemOperator $privateFilesystem,
    ) {}

    #[Route(path: '/api/zen/theme/horizon/child-theme/generate', name: 'api.zen.theme.horizon.child-theme.generate', methods: ['POST'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme.creator']])]
    public function generate(Request $request, Context $context): JsonResponse
    {
        $themeId = (string) $request->get('themeId');
        $parentTheme = Uuid::isValid($themeId) ? $this->themeRepository->search(new Criteria([$themeId]), $context)->first() : null;

        // only a Zenit theme of its own can be extended, not a child theme or a copy
        if ($parentTheme === null || $parentTheme->getParentThemeId() !== null || !str_starts_with((string) $parentTheme->getTechnicalName(), self::THEME_PREFIX)) {
            return new JsonResponse(['error' => 'invalidParentTheme'], Response::HTTP_BAD_REQUEST);
        }

        $previewMediaId = (string) $request->get('previewMediaId');
        $previewImage = null;

        if ($previewMediaId !== '') {
            $previewImage = $this->readPreview($previewMediaId, $context);

            if ($previewImage === null) {
                return new JsonResponse(['error' => 'invalidPreview'], Response::HTTP_BAD_REQUEST);
            }
        }

        try {
            $plugin = $this->generator->generate(
                substr((string) $parentTheme->getTechnicalName(), \strlen(self::THEME_PREFIX)),
                (string) $request->get('childThemeName'),
                (string) $request->get('childThemeAuthor'),
                $previewImage
            );
        } catch (ChildThemeException $exception) {
            return new JsonResponse(
                ['error' => $exception->getMessage()],
                $exception->getMessage() === 'childThemeAlreadyExists' ? Response::HTTP_CONFLICT : Response::HTTP_BAD_REQUEST
            );
        }

        return new JsonResponse(['plugin' => $plugin]);
    }

    // the file of a media entity, null if it is missing
    private function readPreview(string $mediaId, Context $context): ?string
    {
        if (!Uuid::isValid($mediaId)) {
            return null;
        }

        /** @var MediaEntity|null $media */
        $media = $context->scope(Context::SYSTEM_SCOPE, fn (Context $system) => $this->mediaRepository->search(new Criteria([$mediaId]), $system)->first());

        if ($media === null || !$media->hasFile() || !$media->hasPath()) {
            return null;
        }

        $filesystem = $media->isPrivate() ? $this->privateFilesystem : $this->publicFilesystem;
        $path = (string) $media->getPath();

        return $filesystem->fileExists($path) ? $filesystem->read($path) : null;
    }
}
