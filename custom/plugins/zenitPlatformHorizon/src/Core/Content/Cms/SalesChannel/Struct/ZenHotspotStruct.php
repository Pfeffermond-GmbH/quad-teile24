<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct;

use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\Struct\Struct;

/**
 * A single, resolved hotspot. Only hotspots that can be shown in the storefront are created,
 * e.g. product hotspots always carry an available product.
 */
class ZenHotspotStruct extends Struct
{
    public const TYPE_PRODUCT = 'product';
    public const TYPE_LINK = 'link';
    public const TYPE_TEXT = 'text';

    /**
     * @var string
     */
    protected $id;

    /**
     * @var string
     */
    protected $type;

    /**
     * position from the top of the image in percent
     *
     * @var float
     */
    protected $top;

    /**
     * position from the left of the image in percent
     *
     * @var float
     */
    protected $left;

    /**
     * @var string|null
     */
    protected $title;

    /**
     * @var string|null
     */
    protected $content;

    /**
     * @var string|null
     */
    protected $url;

    /**
     * @var bool
     */
    protected $newTab = false;

    /**
     * @var string|null
     */
    protected $productId;

    /**
     * @var SalesChannelProductEntity|null
     */
    protected $product;

    public function getId(): string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function getTop(): float
    {
        return $this->top;
    }

    public function setTop(float $top): void
    {
        $this->top = $top;
    }

    public function getLeft(): float
    {
        return $this->left;
    }

    public function setLeft(float $left): void
    {
        $this->left = $left;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): void
    {
        $this->title = $title;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): void
    {
        $this->content = $content;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): void
    {
        $this->url = $url;
    }

    public function isNewTab(): bool
    {
        return $this->newTab;
    }

    public function setNewTab(bool $newTab): void
    {
        $this->newTab = $newTab;
    }

    public function getProductId(): ?string
    {
        return $this->productId;
    }

    public function setProductId(?string $productId): void
    {
        $this->productId = $productId;
    }

    public function getProduct(): ?SalesChannelProductEntity
    {
        return $this->product;
    }

    public function setProduct(?SalesChannelProductEntity $product): void
    {
        $this->product = $product;
    }

    public function getApiAlias(): string
    {
        return 'cms_zen_hotspot';
    }
}
