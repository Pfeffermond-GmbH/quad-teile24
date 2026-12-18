<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v2wjpmgwp82;

use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\Log\Package;

/**
 * Registry view used only by DefinitionValidator. Keep lookups intact so associations
 * and registered tables are still checked against the complete registry.
 *
 * @internal
 */
#[Package('framework')]
class ValidationDefinitionRegistry extends DefinitionInstanceRegistry
{
    public function __construct(private readonly DefinitionInstanceRegistry $inner)
    {
    }

    public function get(string $class): EntityDefinition
    {
        return $this->inner->get($class);
    }

    public function getByEntityName(string $entityName): EntityDefinition
    {
        return $this->inner->getByEntityName($entityName);
    }

    /**
     * @return array<string, EntityDefinition>
     */
    public function getDefinitions(): array
    {
        // Older cores exempt attribute definitions by exact class name. Exempt our subclass too,
        // without requiring the shouldSkipDefinition hook that early core versions do not have.
        return array_filter(
            $this->inner->getDefinitions(),
            static fn (EntityDefinition $definition): bool => !$definition instanceof PatchedAttributeEntityDefinition
        );
    }
}
