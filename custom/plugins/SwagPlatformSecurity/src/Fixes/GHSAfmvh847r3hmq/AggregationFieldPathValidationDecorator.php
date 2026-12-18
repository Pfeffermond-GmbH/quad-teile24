<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAfmvh847r3hmq;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\AggregationResultCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntityAggregatorInterface;
use Shopware\Core\Framework\Log\Package;

/**
 * Rejects ambiguous `extensions` field paths in an aggregation criteria before the query is built.
 * See {@see AmbiguousFieldPathGuard} for the rejection rule.
 */
#[Package('framework')]
readonly class AggregationFieldPathValidationDecorator implements EntityAggregatorInterface
{
    public function __construct(private EntityAggregatorInterface $inner)
    {
    }

    public function aggregate(EntityDefinition $definition, Criteria $criteria, Context $context): AggregationResultCollection
    {
        AmbiguousFieldPathGuard::assert($criteria);

        return $this->inner->aggregate($definition, $criteria, $context);
    }
}
