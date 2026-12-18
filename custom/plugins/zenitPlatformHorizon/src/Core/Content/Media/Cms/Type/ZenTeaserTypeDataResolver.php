<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Media\Cms\Type;

use Shopware\Core\Content\Media\Cms\ImageCmsElementResolver;

class ZenTeaserTypeDataResolver extends ImageCmsElementResolver {
    public function getType(): string {
        return 'zen-teaser';
    }
}
