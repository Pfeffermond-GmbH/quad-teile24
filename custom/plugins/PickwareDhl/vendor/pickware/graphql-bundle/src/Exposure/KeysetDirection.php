<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Exposure;

/**
 * Sort direction for a {@see KeysetColumn}. Backed by the SQL keyword so
 * call sites can hand the value straight into Shopware's `FieldSorting`.
 */
enum KeysetDirection: string
{
    case Asc = 'ASC';
    case Desc = 'DESC';
}
