<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Error;

use Pickware\DalBundle\EntityManagerException;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\Exception\InvalidSortingDirectionException;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\EntityNotFoundException as DalEntityNotFoundException;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\InvalidPageQueryException;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\InvalidRangeFilterParamException;
use Shopware\Core\Framework\DataAbstractionLayer\InvalidCriteriaIdsException;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\RestrictDeleteViolationException;
use Shopware\Core\Framework\Uuid\Exception\InvalidUuidException;
use Throwable;

/**
 * Gives common DAL exceptions a stable `extensions.code` instead of the `Internal server error.` mask.
 */
final class DalExceptionTranslator
{
    public function translate(Throwable $throwable): ?ClientFacingException
    {
        return match (true) {
            $throwable instanceof DalEntityNotFoundException => new EntityNotFoundException($throwable->getMessage(), previous: $throwable),
            $throwable instanceof EntityManagerException
                && $throwable->serializeToJsonApiError()->getCode() === EntityManagerException::ERROR_CODE_ENTITY_WITH_PRIMARY_KEY_NOT_FOUND
                => new EntityNotFoundException($throwable->getMessage(), previous: $throwable),
            $throwable instanceof InvalidPageQueryException,
            $throwable instanceof InvalidRangeFilterParamException,
            $throwable instanceof InvalidCriteriaIdsException,
            $throwable instanceof InvalidSortingDirectionException,
            // The DAL hex-decodes every id filter value into UUID bytes, so a
            // value the request-level validation did not catch still surfaces
            // as bad input rather than as an internal error.
            $throwable instanceof InvalidUuidException
                => new GraphQLValidationException($throwable->getMessage(), previous: $throwable),
            $throwable instanceof RestrictDeleteViolationException => new ConflictException($throwable->getMessage(), previous: $throwable),
            default => null,
        };
    }
}
