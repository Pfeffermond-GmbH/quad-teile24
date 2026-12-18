<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAfmvh847r3hmq;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearcherInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Search\IdSearchResult;
use Shopware\Core\Framework\Log\Package;

/**
 * Rejects ambiguous `extensions` field paths in a search criteria before the query is built, so a
 * filter or sorting is resolved consistently. See {@see AmbiguousFieldPathGuard} for the rejection rule.
 */
#[Package('framework')]
readonly class EntitySearcherFieldPathValidationDecorator implements EntitySearcherInterface
{
    public function __construct(private EntitySearcherInterface $inner)
    {
    }

    public function search(EntityDefinition $definition, Criteria $criteria, Context $context): IdSearchResult
    {
        AmbiguousFieldPathGuard::assert($criteria);

        return $this->inner->search($definition, $criteria, $context);
    }
}
