<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation;

use Pickware\GraphqlBundle\AccessScope\RequiresGraphQLAccessScopes;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Annotations\Mutation;

/**
 * Marker interface for services that contribute custom GraphQL mutations.
 *
 * Implementations declare mutation methods with GraphQLite's
 * {@see Mutation} and {@see Cost} attributes plus Pickware's
 * {@see RequiresGraphQLAccessScopes} attribute for authorization; the
 * {@see MutationFieldFactory} discovers each tagged method via reflection at
 * schema-build time and turns it into a webonyx field on the unified
 * `Mutation` root type. Service registration is automatic via Symfony
 * autoconfiguration on this interface, which adds the
 * {@see PickwareGraphqlBundle::MUTATION_CONTROLLER_TAG} tag.
 *
 * Mutation controllers are referenced by service id from
 * {@see EntityExposure::customMutations()} so each mutation is associated
 * with the entity it logically targets.
 */
interface MutationController {}
