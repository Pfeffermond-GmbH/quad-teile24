<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct;

use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Struct\Struct;

class ZenHotspotImageStruct extends Struct
{
    /**
     * @var string|null
     */
    protected $mediaId;

    /**
     * @var MediaEntity|null
     */
    protected $media;

    /**
     * @var ZenHotspotStruct[]
     */
    protected $hotspots = [];

    public function getMediaId(): ?string
    {
        return $this->mediaId;
    }

    public function setMediaId(?string $mediaId): void
    {
        $this->mediaId = $mediaId;
    }

    public function getMedia(): ?MediaEntity
    {
        return $this->media;
    }

    public function setMedia(?MediaEntity $media): void
    {
        $this->media = $media;
    }

    /**
     * @return ZenHotspotStruct[]
     */
    public function getHotspots(): array
    {
        return $this->hotspots;
    }

    /**
     * @param ZenHotspotStruct[] $hotspots
     */
    public function setHotspots(array $hotspots): void
    {
        $this->hotspots = $hotspots;
    }

    public function getApiAlias(): string
    {
        return 'cms_zen_hotspot_image';
    }
}
