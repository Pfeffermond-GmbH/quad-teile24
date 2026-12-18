<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA2qxrvvj45934;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DataAbstractionLayerException;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Aggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Bucket\BucketAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Metric\RangeAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\AggregationResultCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntityAggregatorInterface;
use Shopware\Core\Framework\Log\Package;

/**
 * Aggregation names and range aggregation keys end up as backtick-quoted SQL aliases. Besides the
 * backtick itself, quotes, backslashes, semicolons, question marks, colons and SQL comment markers
 * (double-dash and the slash-star block comment) can desync PDO MySQL emulated-prepare placeholder
 * parsing even inside quoted identifiers on PHP < 8.4, so all of them are rejected up front.
 */
#[Package('framework')]
readonly class AggregationIdentifierValidationDecorator implements EntityAggregatorInterface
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

    public static function isValidIdentifier(string $identifier): bool
    {
        foreach (['`', '?', ':', '\'', '"', '\\', ';', '--', '/*', '*/'] as $forbidden) {
            if (str_contains($identifier, $forbidden)) {
                return false;
            }
        }

        // \p{Cc} matches control characters; === 0 (not !== 1) also rejects malformed UTF-8, on which
        // preg_match returns false.
        return preg_match('/\p{Cc}/u', $identifier) === 0;
    }

    private function validateAggregation(Aggregation $aggregation): void
    {
        if (!self::isValidIdentifier($aggregation->getName())) {
            throw DataAbstractionLayerException::invalidAggregationQuery('The aggregation name should not contain a backtick, quote, question mark, colon, semicolon, backslash, SQL comment marker, or control character.');
        }

        if ($aggregation instanceof RangeAggregation) {
            foreach ($aggregation->getRanges() as $range) {
                if (!self::isValidIdentifier((string) ($range['key'] ?? ''))) {
                    throw DataAbstractionLayerException::invalidAggregationQuery('The range aggregation key should not contain a backtick, quote, question mark, colon, semicolon, backslash, SQL comment marker, or control character.');
                }
            }
        }

        if ($aggregation instanceof BucketAggregation && $aggregation->getAggregation()) {
            $this->validateAggregation($aggregation->getAggregation());
        }
    }
}
