<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct;

use Shopware\Core\Framework\Struct\Struct;

class ZenCodeStruct extends Struct
{
    /**
     * @var String|null
     */
    protected String $contentHTML;

    /**
     * @return String|null
     */
    public function getContentHTML(): ?String
    {
        return $this->contentHTML;
    }

    /**
     * @param string|null $content
     */
    public function setContentHTML(?String $content): void
    {
        $this->contentHTML = $content;
    }
}
