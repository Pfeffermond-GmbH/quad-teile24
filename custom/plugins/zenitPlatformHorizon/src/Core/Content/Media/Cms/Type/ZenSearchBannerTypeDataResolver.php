<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Media\Cms\Type;

use zenit\PlatformHorizon\Service\Helper\ZenThemeEnvironmentHelperService;
use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenTextImageStruct;
use Shopware\Core\Content\Media\Cms\AbstractDefaultMediaResolver;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\EntityResolverContext;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Cms\SalesChannel\Struct\ImageStruct;
use Shopware\Core\Content\Media\Cms\ImageCmsElementResolver;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

class ZenSearchBannerTypeDataResolver extends ImageCmsElementResolver {
    public function __construct(
        private readonly ZenThemeEnvironmentHelperService $zenThemeEnvironmentHelperService,
        AbstractDefaultMediaResolver $defaultMediaResolver
    ) {
        parent::__construct($defaultMediaResolver);
    }

    public function getType(): string {
        return 'zen-search-banner';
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

        $content = [];

        $configTextBefore = $config->get('textBefore');
        if ($configTextBefore && $configTextBefore->isStatic()) {
            if ($resolverContext instanceof EntityResolverContext) {
                $content['before'] = (string) $this->resolveEntityValues($resolverContext, $configTextBefore->getStringValue());
            } else {
                $content['before'] = $configTextBefore->getStringValue();
            }
        }

        // convert mapped value
        if ($configTextBefore && $configTextBefore->isMapped() && $resolverContext instanceof EntityResolverContext) {
            $content['before'] = $this->resolveEntityValueToString($resolverContext->getEntity(), $configTextBefore->getStringValue(), $resolverContext);
        }

        $configTextAfter = $config->get('textAfter');
        if ($configTextAfter && $configTextAfter->isStatic()) {
            if ($resolverContext instanceof EntityResolverContext) {
                $content['after'] = (string) $this->resolveEntityValues($resolverContext, $configTextAfter->getStringValue());
            } else {
                $content['after'] = $configTextAfter->getStringValue();
            }
        }

        // convert mapped value
        if ($configTextAfter && $configTextAfter->isMapped() && $resolverContext instanceof EntityResolverContext) {
            $content['after'] = $this->resolveEntityValueToString($resolverContext->getEntity(), $configTextAfter->getStringValue(), $resolverContext);
        }

        $textImage->setTextBefore($content['before'] ?? '');
        $textImage->setTextAfter($content['after'] ?? '');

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
