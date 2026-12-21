<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct;

use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Struct\Struct;

class ZenBeforeAfterStruct extends Struct
{
    /**
     * @var string|null
     */
    protected $mediaBeforeId;

    /**
     * @var MediaEntity|null
     */
    protected $mediaBefore;

    /**
     * @var string|null
     */
    protected $mediaAfterId;

    /**
     * @var MediaEntity|null
     */
    protected $mediaAfter;

    public function getMediaBeforeId(): ?string
    {
        return $this->mediaBeforeId;
    }

    public function setMediaBeforeId(?string $mediaBeforeId): void
    {
        $this->mediaBeforeId = $mediaBeforeId;
    }

    public function getMediaBefore(): ?MediaEntity
    {
        return $this->mediaBefore;
    }

    public function setMediaBefore(?MediaEntity $mediaBefore): void
    {
        $this->mediaBefore = $mediaBefore;
    }

    public function getMediaAfterId(): ?string
    {
        return $this->mediaAfterId;
    }

    public function setMediaAfterId(?string $mediaAfterId): void
    {
        $this->mediaAfterId = $mediaAfterId;
    }

    public function getMediaAfter(): ?MediaEntity
    {
        return $this->mediaAfter;
    }

    public function setMediaAfter(?MediaEntity $mediaAfter): void
    {
        $this->mediaAfter = $mediaAfter;
    }

    public function getApiAlias(): string
    {
        return 'cms_zen_before_after';
    }
}
