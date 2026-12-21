<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\BusinessDomainBundle;

use Attribute;

/**
 * Marks an entity whose rows each belong to the entity that references them, such as an address shared by suppliers
 * and warehouses. A row takes the business domain of the foreign key column that references it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
class BusinessDomainOfOwner {}
