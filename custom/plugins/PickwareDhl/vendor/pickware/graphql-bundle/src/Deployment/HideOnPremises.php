<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Deployment;

use Attribute;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Removes an entity exposure, a mutation controller or a single `#[Mutation]` method from the schema served in
 * {@see GraphQlDeployment::OnPremises} (Shopware 6 installations). A mutation that returns an entity must be hidden wherever that
 * entity is.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
#[Exclude]
final readonly class HideOnPremises {}
