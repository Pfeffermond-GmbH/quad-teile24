<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct;

use Shopware\Core\Content\Product\Aggregate\ProductManufacturer\ProductManufacturerEntity;
use Shopware\Core\Framework\Struct\Struct;

class ZenBrandStruct extends Struct
{
    /**
     * @var ProductManufacturerEntity[]
     */
    protected $manufacturers = [];

    /**
     * @return ProductManufacturerEntity[]
     */
    public function getManufacturers(): array
    {
        return $this->manufacturers;
    }

    /**
     * @param ProductManufacturerEntity[] $manufacturers
     */
    public function setManufacturers(array $manufacturers): void
    {
        $this->manufacturers = $manufacturers;
    }

    public function getApiAlias(): string
    {
        return 'cms_zen_brand';
    }
}
