<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Execution;

/**
 * What a field needs from its caller beyond the Shopware context and the access scopes every caller has.
 */
enum GraphQLCallerRequirement: string
{
    /** The identity of the calling API token, such as a webhook subscription owned by the token. */
    case ApiTokenIdentity = 'api_token_identity';

    /** A file the caller uploaded through a staged upload before calling the field. */
    case StagedUpload = 'staged_upload';
}
