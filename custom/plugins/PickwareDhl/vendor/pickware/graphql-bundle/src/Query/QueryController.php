<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Query;

use Pickware\GraphqlBundle\AccessScope\RequiresGraphQLAccessScopes;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Annotations\Query;

/**
 * Marker interface for services that contribute custom root fields to the GraphQL `Query` type, for reads that are
 * not a DAL entity: aggregates, key figures and other computed results.
 *
 * Implementations declare query methods with GraphQLite's {@see Query} and {@see Cost} attributes plus
 * {@see RequiresGraphQLAccessScopes}, which demands the read capability of every listed scope. The
 * {@see QueryFieldFactory} turns each such method into a root field at schema-build time. Symfony autoconfiguration
 * on this interface adds the {@see PickwareGraphqlBundle::QUERY_CONTROLLER_TAG} tag, which is all the registration a
 * controller needs.
 */
interface QueryController {}
