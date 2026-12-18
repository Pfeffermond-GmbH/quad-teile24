<?php declare(strict_types=1);

namespace Swag\Security\Twig;

use Shopware\Core\Framework\Adapter\Twig\NamespaceHierarchy\TemplateNamespaceHierarchyBuilderInterface;
use Shopware\Core\Framework\Parameter\AdditionalBundleParameters;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\KernelPluginLoader\KernelPluginLoader;
use Swag\Security\Components\State;
use Swag\Security\Fixes\GHSAh2x3h9qrcf82\CheckSubscriptionCustomerCSRF;
use Swag\Security\SwagPlatformSecurity;
use Symfony\Component\HttpKernel\KernelInterface;

class SecurityNamespaceHierarchyBuilder implements TemplateNamespaceHierarchyBuilderInterface
{
    private const COMMERCIAL_BUNDLE_NAME = 'SwagCommercial';

    private const COMMERCIAL_TEMPLATE_FIXES = [
        /** @see CheckSubscriptionCustomerCSRF */
        'GHSA-h2x3-h9qr-cf82' => ['Subscription'],
    ];

    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly KernelPluginLoader $pluginLoader,
        private readonly State $state
    ) {
    }

    /**
     * Active fixes declare which Commercial bundles need to be overridden by the security plugin.
     * Other Commercial bundles must keep their priority so their additions to core templates are preserved.
     */
    public function buildNamespaceHierarchy(array $namespaceHierarchy): array
    {
        $bundlesToOverride = [];
        foreach (self::COMMERCIAL_TEMPLATE_FIXES as $fix => $bundles) {
            if ($this->state->isActive($fix)) {
                $bundlesToOverride = array_merge($bundlesToOverride, $bundles);
            }
        }

        // early return if all fixes that need to overwrite commercial templates are not active
        if ($bundlesToOverride === []) {
            return $namespaceHierarchy;
        }

        $oldHierarchy = $namespaceHierarchy;

        try {
            $commercial = $this->kernel->getBundle(self::COMMERCIAL_BUNDLE_NAME);
        } catch (\InvalidArgumentException $e) {
            // commercial plugin is not installed, nothing to do
            return $namespaceHierarchy;
        }

        \assert($commercial instanceof Plugin);
        $commercialBundles = $commercial->getAdditionalBundles(
            new AdditionalBundleParameters(
                $this->pluginLoader->getClassLoader(),
                $this->pluginLoader->getPluginInstances(),
                []
            )
        );

        $commercialHierarchy = [];

        foreach ($commercialBundles as $bundle) {
            if (!\in_array($bundle->getName(), $bundlesToOverride, true)) {
                continue;
            }

            if (!\array_key_exists($bundle->getName(), $namespaceHierarchy)) {
                continue;
            }

            // Move only bundles targeted by active fixes behind the security plugin.
            $commercialHierarchy[$bundle->getName()] = -1;
            unset($namespaceHierarchy[$bundle->getName()]);
        }

        // find position of security bundle in hierarchy
        $securityIndex = array_search(SwagPlatformSecurity::PLUGIN_NAME, array_keys($namespaceHierarchy), true);
        if ($securityIndex === false) {
            return $oldHierarchy;
        }

        // split the array after security bundle
        $beforeSecurity = \array_slice($namespaceHierarchy, 0, $securityIndex + 1);
        $afterSecurity = \array_slice($namespaceHierarchy, $securityIndex + 1);

        // Insert the targeted Commercial bundles right after the security bundle.
        return array_merge($beforeSecurity, $commercialHierarchy, $afterSecurity);
    }
}
