<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Code\Cms;

use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\HtmlCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\EntityResolverContext;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenCodeStruct;

class CodeCmsElementDataResolver extends AbstractCmsElementResolver {
    /** @var HtmlCmsElementResolver $elementResolver */
    private HtmlCmsElementResolver $elementResolver;

    public function __construct(HtmlCmsElementResolver $elementResolver)
    {
        $this->elementResolver = $elementResolver;
    }

    public function getType(): string {
        return 'zen-code';
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        return $this->elementResolver->collect($slot, $resolverContext);
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $this->elementResolver->enrich($slot, $resolverContext, $result);

        $config = $slot->getFieldConfig();
        $codeStruct = new ZenCodeStruct();

        $configContentHtml = $config->get('contentHTML');

        if ($configContentHtml !== null) {
            $content = null;

            if ($resolverContext instanceof EntityResolverContext) {
                $content = (string) $this->resolveEntityValues($resolverContext, $configContentHtml->getStringValue());
            } else {
                $content = $configContentHtml->getStringValue();
            }

            $codeStruct->setContentHTML($content);
        }

        $slot->setData($codeStruct);
    }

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
