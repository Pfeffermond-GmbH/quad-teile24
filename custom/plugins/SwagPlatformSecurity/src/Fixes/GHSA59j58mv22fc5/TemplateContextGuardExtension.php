<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Shopware\Core\Framework\Log\Package;
use Twig\Extension\AbstractExtension;

/**
 * Registered for the storefront, the SEO URL and the app script environments; the mail template renderer copies
 * the storefront extensions.
 *
 * @internal
 */
#[Package('framework')]
final class TemplateContextGuardExtension extends AbstractExtension
{
    public function getNodeVisitors(): array
    {
        return [new TemplateContextGuardNodeVisitor()];
    }
}
