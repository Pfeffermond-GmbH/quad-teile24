<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Media\Cms\Type;

use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenTextImageStruct;
use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\EntityResolverContext;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Cms\SalesChannel\Struct\ImageStruct;
use Shopware\Core\Content\Media\Cms\ImageCmsElementResolver;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Content\Media\Cms\AbstractDefaultMediaResolver;

class ZenTextBannerTypeDataResolver extends ImageCmsElementResolver {
    public function __construct(
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService,
        AbstractDefaultMediaResolver $defaultMediaResolver
    ) {
        parent::__construct($defaultMediaResolver);
    }

    public function getType(): string {
        return 'zen-text-banner';
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        if (!$this->zenThemeEnvironmentHelperService->isAnyThemeAssigned()) {
            return;
        }

        parent::enrich($slot, $resolverContext, $result);

        /** @var ImageStruct $imageStruct */
        $imageStruct = $slot->getData();
        $textImage = new ZenTextImageStruct();
        $config = $slot->getFieldConfig();

        $configText = $config->get('text');
        if ($configText !== null) {
            $content = null;

            if ($configText && $configText->isStatic()) {
                if ($resolverContext instanceof EntityResolverContext) {
                    $content = (string) $this->resolveEntityValues($resolverContext, $configText->getStringValue());
                } else {
                    $content = $configText->getStringValue();
                }
            }

            // convert mapped value
            if ($configText && $configText->isMapped() && $resolverContext instanceof EntityResolverContext) {
                $content = $this->resolveEntityValueToString($resolverContext->getEntity(), $configText->getStringValue(), $resolverContext);
            }

            $textImage->setContent($content);
        }

        $textImage->setUrl($imageStruct->getUrl());
        $textImage->setNewTab($imageStruct->getNewTab());

        $media = $imageStruct->getMedia();
        if (!empty($media)) {
            $textImage->setMedia($media);
        }

        $mediaId = $imageStruct->getMediaId();
        if (!empty($mediaId)) {
            $textImage->setMediaId($mediaId);
        }

        $slot->setData($textImage);
    }

    //needed to make local twig variables work
    protected function resolveEntityValueToString(?Entity $entity, string $path, EntityResolverContext $resolverContext): string
    {
        $content = $this->resolveEntityValue($entity, $path);

        if ($content instanceof \DateTimeInterface) {
            $dateFormatter = new \IntlDateFormatter(
                $resolverContext->getRequest()->getLocale(),
                \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::MEDIUM
            );
            $content = $dateFormatter->format($content);
        } else {
            //if $content is not a string, the resolution was not successful. We return the original value by re-adding the brackets.
            $content = is_string($content) ? $content : '{{ ' . $path . ' }}';
        }

        if ($content === null || \is_scalar($content) || (\is_object($content) && \method_exists($content, '__toString'))) {
            return (string) $content;
        }

        return $path;
    }
}
