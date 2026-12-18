<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Core\Content\Cms\SalesChannel\Struct;

use Shopware\Core\Framework\Struct\Struct;
use Shopware\Core\Content\Category\Tree\Tree;

class ZenTreeStruct extends Struct
{
    /**
     * @var Tree
     */
    protected Tree $headerNavigationTree;

    /**
     * @var Tree
     */
    protected Tree $footerNavigationTree;

    /**
     * @return Tree
     */
    public function getHeaderNavigationTree(): Tree
    {
        return $this->headerNavigationTree;
    }

    /**
     * @param Tree $headerNavigationTree
     */
    public function setHeaderNavigationTree(Tree $headerNavigationTree): void
    {
        $this->headerNavigationTree = $headerNavigationTree;
    }

    /**
     * @return Tree
     */
    public function getFooterNavigationTree(): Tree
    {
        return $this->footerNavigationTree;
    }

    /**
     * @param Tree $footerNavigationTree
     */
    public function setFooterNavigationTree(Tree $footerNavigationTree): void
    {
        $this->footerNavigationTree = $footerNavigationTree;
    }
}
