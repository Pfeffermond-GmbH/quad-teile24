<?php declare(strict_types=1);

namespace Swag\Security\Fixes\RecoveryAssociations;

use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionValidator;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
// @phpstan-ignore class.extendsFinalByPhpDoc (Core consumers require the concrete validator type for decoration.)
#[Package('framework')]
class RecoveryAssociationDefinitionValidator extends DefinitionValidator
{
    public function __construct(
        private readonly DefinitionValidator $inner,
        private readonly DefinitionInstanceRegistry $registry,
    ) {
    }

    /**
     * @param list<string> $toleratedNonStandardForeignKeys
     *
     * @return array<string, list<string>>
     */
    public function validate(array $toleratedNonStandardForeignKeys = []): array
    {
        $violations = $this->inner->validate($toleratedNonStandardForeignKeys);

        foreach (['user' => 'recoveryUser', 'customer' => 'recoveryCustomer'] as $entity => $association) {
            $parent = $this->registry->getByEntityName($entity)->getClass();
            $recovery = $this->registry->getByEntityName($entity . '_recovery')->getClass();

            $violations[$parent] = array_values(array_diff($violations[$parent] ?? [], [
                \sprintf('Field %s in entity struct is missing in %s', $association, $parent),
            ]));
            $violations[$recovery] = array_values(array_diff($violations[$recovery] ?? [], [
                \sprintf('Missing reverse one-to-one association for %s <-> %s (%s)', $recovery, $parent, $entity),
            ]));
        }

        return array_filter($violations);
    }
}
