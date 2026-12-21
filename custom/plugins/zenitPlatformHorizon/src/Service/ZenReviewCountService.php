<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Defaults;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\Struct\ArrayEntity;
use Shopware\Core\Framework\Uuid\Uuid;

class ZenReviewCountService
{
    public const EXTENSION_KEY = 'zenReviewCount';

    public function __construct(private readonly Connection $connection) {}

    /**
     * @param array<string> $groupIds
     * @return array<string, int>
     */
    public function loadCounts(array $groupIds): array
    {
        $groupIds = array_values(array_unique(array_filter($groupIds)));

        if ($groupIds === []) {
            return [];
        }

        // JOIN with product table to resolve variant reviews to their parent:
        // COALESCE(p.parent_id, pr.product_id) maps variant reviews to the parent product.
        /** @var array<string, string> $rows */
        $rows = $this->connection->fetchAllKeyValue(
            'SELECT LOWER(HEX(COALESCE(p.parent_id, pr.product_id))) AS group_id,
                    COUNT(pr.id) AS cnt
             FROM   product_review pr
             INNER  JOIN product p ON p.id = pr.product_id AND p.version_id = pr.product_version_id
             WHERE  pr.status = 1
               AND  pr.product_version_id = :liveVersionId
               AND  COALESCE(p.parent_id, pr.product_id) IN (:groupIds)
             GROUP  BY COALESCE(p.parent_id, pr.product_id)',
            [
                'liveVersionId' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION),
                'groupIds'      => Uuid::fromHexToBytesList($groupIds),
            ],
            [
                'groupIds' => ArrayParameterType::BINARY,
            ]
        );

        return array_map(intval(...), $rows);
    }

    /**
     * @param iterable<ProductEntity>|ProductCollection $products
     */
    public function enrichProducts(iterable $products): void
    {
        $groupIds = [];
        foreach ($products as $product) {
            if ($product->getRatingAverage() === null) {
                continue;
            }
            $groupIds[] = $product->getParentId() ?? $product->getId();
        }

        if ($groupIds === []) {
            return;
        }

        $counts = $this->loadCounts(array_unique($groupIds));

        foreach ($products as $product) {
            $groupId = $product->getParentId() ?? $product->getId();

            $product->addExtension(
                self::EXTENSION_KEY,
                new ArrayEntity(['count' => $counts[$groupId] ?? 0])
            );
        }
    }
}
