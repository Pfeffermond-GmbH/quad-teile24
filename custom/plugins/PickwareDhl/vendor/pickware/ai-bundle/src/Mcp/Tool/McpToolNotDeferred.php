<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use Attribute;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Keeps a tool visible to the model while the tool search is active, so that no tool search is needed to find it.
 *
 * Use this very conservatively: every tool marked with it is in every chat's context from the start. It is meant for
 * the few basic tools nearly every conversation needs, not for making a tool easier to find. Describe a tool well
 * instead, so that the tool search finds it.
 */
#[Exclude]
#[Attribute(Attribute::TARGET_CLASS)]
final class McpToolNotDeferred {}
