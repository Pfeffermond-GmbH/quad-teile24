<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v2wjpmgwp82;

use Shopware\Core\Framework\DataAbstractionLayer\AttributeEntityDefinition;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The attribute entity definitions are registered by a core compiler pass, so they do not exist yet when the fix
 * builds the container. This pass runs after the core pass.
 */
#[Package('framework')]
class AttributeEntityDefinitionCompilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $definition) {
            if ($definition->getClass() === AttributeEntityDefinition::class) {
                $definition->setClass(PatchedAttributeEntityDefinition::class);
            }
        }
    }
}
