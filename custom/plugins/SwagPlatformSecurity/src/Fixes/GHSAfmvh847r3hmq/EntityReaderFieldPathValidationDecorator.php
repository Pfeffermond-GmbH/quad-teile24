<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAfmvh847r3hmq;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Read\EntityReaderInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Log\Package;

/**
 * Rejects ambiguous `extensions` field paths in a read criteria, including nested association criteria,
 * before the query is built. See {@see AmbiguousFieldPathGuard} for the rejection rule.
 */
#[Package('framework')]
readonly class EntityReaderFieldPathValidationDecorator implements EntityReaderInterface
{
    public function __construct(private EntityReaderInterface $inner)
    {
    }

    /**
     * @return EntityCollection<Entity>
     */
    public function read(EntityDefinition $definition, Criteria $criteria, Context $context): EntityCollection
    {
        AmbiguousFieldPathGuard::assert($criteria);

        return $this->inner->read($definition, $criteria, $context);
    }
}
