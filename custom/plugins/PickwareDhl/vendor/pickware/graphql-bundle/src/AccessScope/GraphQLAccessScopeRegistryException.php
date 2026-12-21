<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\AccessScope;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Raised when the {@see GraphQLAccessScope} registry contains a structural
 * defect detected by {@see GraphQLAccessScopeRegistryValidator}. Always a
 * developer error; never surfaced to GraphQL clients.
 */
#[Exclude]
final class GraphQLAccessScopeRegistryException extends LogicException
{
    public static function emptyTechnicalName(string $class): self
    {
        return new self(sprintf(
            'GraphQL access scope "%s" returned an empty technicalName(). '
            . 'Pick a stable identifier such as "supplier_orders".',
            $class,
        ));
    }

    /**
     * @param non-empty-list<class-string<GraphQLAccessScope>> $classes
     */
    public static function duplicateTechnicalName(string $technicalName, array $classes): self
    {
        return new self(sprintf(
            'GraphQL access scope technical name "%s" is registered by multiple classes: %s. '
            . 'Each technical name must be unique across the entire registry.',
            $technicalName,
            implode(', ', $classes),
        ));
    }

    public static function duplicateScopeClass(string $class): self
    {
        return new self(sprintf(
            'GraphQL access scope class "%s" is registered more than once. '
            . 'Each scope class may only contribute exactly one service to the registry.',
            $class,
        ));
    }

    public static function emptyReadAclList(string $class): self
    {
        return new self(sprintf(
            'GraphQL access scope "%s" must declare at least one ACL privilege in readAclPrivileges().',
            $class,
        ));
    }

    public static function emptyWriteAclList(string $class): self
    {
        return new self(sprintf(
            'GraphQL access scope "%s" must declare at least one ACL privilege in writeAclPrivileges().',
            $class,
        ));
    }

    public static function duplicateReadAcl(string $class, string $privilege): self
    {
        return new self(sprintf(
            'GraphQL access scope "%s" lists ACL privilege "%s" in readAclPrivileges() more than once.',
            $class,
            $privilege,
        ));
    }

    public static function duplicateWriteAcl(string $class, string $privilege): self
    {
        return new self(sprintf(
            'GraphQL access scope "%s" lists ACL privilege "%s" in writeAclPrivileges() more than once.',
            $class,
            $privilege,
        ));
    }

    public static function unknownReplacement(string $class, string $replacement): self
    {
        return new self(sprintf(
            'GraphQL access scope "%s" replacementTechnicalName() points to "%s" but no scope with that technical name is registered.',
            $class,
            $replacement,
        ));
    }

    public static function deprecatedReplacement(string $class, string $replacement): self
    {
        return new self(sprintf(
            'GraphQL access scope "%s" replacementTechnicalName() points to "%s" which is itself deprecated. '
            . 'Replacements must be non-deprecated scopes.',
            $class,
            $replacement,
        ));
    }
}
