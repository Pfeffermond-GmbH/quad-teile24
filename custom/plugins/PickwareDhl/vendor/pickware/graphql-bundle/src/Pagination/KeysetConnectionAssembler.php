<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Pagination;

use Pickware\GraphqlBundle\Exposure\KeysetSpec;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

/**
 * Assembles a {@see ConnectionResult} from a slice of DAL entities loaded
 * by the keyset query path.
 *
 * Each edge cursor encodes the entity's keyset values together with the
 * GraphQL type name and the live sort spec, so a future request that
 * sends `after: <cursor>` can be revalidated against the schema.
 */
final readonly class KeysetConnectionAssembler
{
    public function __construct(
        private KeysetCursorCodec $codec,
        private KeysetCursorValueReader $valueReader,
    ) {}

    /**
     * @param list<Entity> $rows the contiguous slice of entities returned
     *     by the keyset query, already trimmed to the requested page size
     * @param bool $hasMore whether at least one more entity exists beyond
     *     `$rows[count($rows) - 1]`
     * @param bool $hasPreviousPage whether the request carried an `after`
     *     cursor, i.e. the client is past the first page
     *
     * @return ConnectionResult<Entity>
     */
    public function assemble(
        array $rows,
        KeysetSpec $spec,
        string $typeName,
        bool $hasMore,
        bool $hasPreviousPage,
    ): ConnectionResult {
        if ($rows === []) {
            return new ConnectionResult(
                edges: [],
                pageInfo: new PageInfo(
                    hasNextPage: $hasMore,
                    hasPreviousPage: $hasPreviousPage,
                    startCursor: null,
                    endCursor: null,
                ),
            );
        }

        $edges = [];
        foreach ($rows as $row) {
            $values = $this->valueReader->read($row, $spec);
            $cursor = $this->codec->encode(new KeysetCursorState($typeName, $spec->columns, $values));
            $edges[] = new Edge(node: $row, cursor: $cursor->encoded);
        }

        return new ConnectionResult(
            edges: $edges,
            pageInfo: new PageInfo(
                hasNextPage: $hasMore,
                hasPreviousPage: $hasPreviousPage,
                startCursor: $edges[0]->cursor,
                endCursor: $edges[count($edges) - 1]->cursor,
            ),
        );
    }
}
