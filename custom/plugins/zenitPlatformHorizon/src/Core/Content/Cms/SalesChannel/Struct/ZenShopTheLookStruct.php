<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct;

use Shopware\Core\Content\Product\ProductCollection;

/**
 * The products are the ones of the hotspots in their order. The property has the same name as in the
 * product slider struct, so the product slider template of the storefront can be used as it is.
 */
class ZenShopTheLookStruct extends ZenHotspotImageStruct
{
    /**
     * @var ProductCollection
     */
    protected $products;

    public function __construct()
    {
        $this->products = new ProductCollection();
    }

    public function getProducts(): ProductCollection
    {
        return $this->products;
    }

    public function setProducts(ProductCollection $products): void
    {
        $this->products = $products;
    }

    public function getApiAlias(): string
    {
        return 'cms_zen_shop_the_look';
    }
}
