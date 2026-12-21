<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct;

use Shopware\Core\Framework\Struct\Struct;

class ZenTestimonialStruct extends Struct
{
    /**
     * @var array<int, array<string, mixed>>
     */
    protected $items = [];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * @param array<string, mixed> $item
     */
    public function addItem(array $item): void
    {
        $this->items[] = $item;
    }

    public function getApiAlias(): string
    {
        return 'cms_zen_testimonial';
    }
}
