<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Media\Cms\Type;

use zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct\ZenHotspotImageStruct;

class ZenHotspotImageTypeDataResolver extends AbstractZenHotspotTypeDataResolver
{
    public function getType(): string
    {
        return 'zen-hotspot-image';
    }

    protected function createStruct(): ZenHotspotImageStruct
    {
        return new ZenHotspotImageStruct();
    }
}
