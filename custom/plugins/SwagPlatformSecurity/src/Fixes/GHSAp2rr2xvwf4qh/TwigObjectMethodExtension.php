<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp2rr2xvwf4qh;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Fixes\GHSA59j58mv22fc5\TemplateContextGuardNodeVisitor;
use Twig\Extension\AbstractExtension;

/**
 * @internal
 */
#[Package('framework')]
final class TwigObjectMethodExtension extends AbstractExtension
{
    public function getNodeVisitors(): array
    {
        return [new TemplateContextGuardNodeVisitor(TwigObjectMethodGuard::class)];
    }
}
