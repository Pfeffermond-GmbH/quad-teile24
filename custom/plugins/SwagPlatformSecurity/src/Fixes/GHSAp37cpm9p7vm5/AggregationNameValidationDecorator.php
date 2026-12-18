<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp37cpm9p7vm5;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DataAbstractionLayerException;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Aggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Bucket\BucketAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\AggregationResultCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntityAggregatorInterface;
use Shopware\Core\Framework\Log\Package;

#[Package('framework')]
readonly class AggregationNameValidationDecorator implements EntityAggregatorInterface
{
    public function __construct(private EntityAggregatorInterface $inner)
    {
    }

    public function aggregate(EntityDefinition $definition, Criteria $criteria, Context $context): AggregationResultCollection
    {
        foreach ($criteria->getAggregations() as $aggregation) {
            $this->validateAggregation($aggregation);
        }

        return $this->inner->aggregate($definition, $criteria, $context);
    }

    private function validateAggregation(Aggregation $aggregation): void
    {
        // https://www.php.net/manual/en/regexp.reference.unicode.php
        if (preg_match('/\p{Cc}/u', $aggregation->getName()) === 1) {
            throw DataAbstractionLayerException::invalidAggregationName($aggregation->getName());
        }

        if ($aggregation instanceof BucketAggregation && $aggregation->getAggregation()) {
            $this->validateAggregation($aggregation->getAggregation());
        }
    }
}
