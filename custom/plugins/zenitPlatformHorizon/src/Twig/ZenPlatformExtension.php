<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Twig;

use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

/**
 * Marks the storefront templates as rendered by the plugin. The templates are shared with the app, which has
 * no PHP, so `zenIsPlatform` is undefined there: check it with `zenIsPlatform|default(false)`.
 */
class ZenPlatformExtension extends AbstractExtension implements GlobalsInterface
{
    /**
     * @return array<string, bool>
     */
    public function getGlobals(): array
    {
        return ['zenIsPlatform' => true];
    }
}
