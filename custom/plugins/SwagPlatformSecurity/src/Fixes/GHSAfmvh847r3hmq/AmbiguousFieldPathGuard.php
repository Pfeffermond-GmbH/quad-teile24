<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAfmvh847r3hmq;

use Shopware\Core\Framework\DataAbstractionLayer\DataAbstractionLayerException;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Log\Package;

/**
 * A criteria field path is interpreted per `.` segment, but the DBAL query builders strip the raw text
 * `extensions.` from the whole accessor, so the two can resolve the same path differently. This rejects
 * a path whose two interpretations differ, for every field of a criteria (filters, sortings, queries,
 * groupings, aggregations), so the path is resolved consistently before the query is built.
 */
#[Package('framework')]
final class AmbiguousFieldPathGuard
{
    public static function assert(Criteria $criteria): void
    {
        foreach ($criteria->getAllFields() as $accessor) {
            $segments = array_filter(
                explode('.', $accessor),
                static fn (string $segment): bool => $segment !== 'extensions',
            );

            if (str_replace('extensions.', '', $accessor) !== implode('.', $segments)) {
                throw DataAbstractionLayerException::invalidAggregationQuery('A field path must not merge an "extensions" segment into another field.');
            }
        }

        foreach ($criteria->getAssociations() as $association) {
            self::assert($association);
        }
    }
}
