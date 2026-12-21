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

/**
 * Encodes / decodes opaque pagination cursors. Implementations decide what
 * the underlying state is (offset, keyset values, etc.) but always present
 * an opaque {@see Cursor} to the client.
 *
 * @template TState
 */
interface CursorCodec
{
    /**
     * @param TState $state
     */
    public function encode(mixed $state): Cursor;

    /**
     * @return TState
     *
     * @throws InvalidCursorException
     */
    public function decode(Cursor $cursor): mixed;
}
