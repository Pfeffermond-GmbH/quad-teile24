<?php declare(strict_types=1);

namespace zenit\CHILDTHEMENAMETRIMMED;

use Shopware\Core\Framework\Plugin;
use Shopware\Storefront\Framework\ThemeInterface;

class zenitCHILDTHEMENAMETRIMMED extends Plugin implements ThemeInterface
{
    public function getThemeConfigPath(): string
    {
        return 'theme.json';
    }
}
